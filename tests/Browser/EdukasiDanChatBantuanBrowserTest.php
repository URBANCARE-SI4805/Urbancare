<?php

namespace Tests\Browser;

use App\Models\KontenEdukasi;
use App\Models\PercakapanBantuan;
use App\Models\PesanBantuan;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-15 (Nisrina): Admin mengelola konten edukasi kota, dan warga berkonsultasi lewat chat bantuan admin.
 */
class EdukasiDanChatBantuanBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    protected function tearDown(): void
    {
        $idUser = collect($this->dataUji)
            ->filter(fn ($model) => $model instanceof User)
            ->map(fn (User $user) => $user->id_user)
            ->all();

        // pesan_bantuan.id_pengirim dan konten_edukasi.id_penulis memakai restrictOnDelete,
        // jadi data yang dibuat lewat browser dihapus sebelum penggunanya.
        PesanBantuan::whereIn('id_pengirim', $idUser)->delete();
        PercakapanBantuan::whereIn('id_warga', $idUser)->delete();
        KontenEdukasi::whereIn('id_penulis', $idUser)->get()->each(function (KontenEdukasi $konten) {
            if ($konten->gambar_path) {
                Storage::disk('public')->delete($konten->gambar_path);
            }
            $konten->delete();
        });

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    private function buatPercakapan(User $warga, string $subjek, string $isi): PercakapanBantuan
    {
        $percakapan = PercakapanBantuan::factory()->create([
            'id_warga' => $warga->id_user,
            'subjek' => $subjek,
        ]);
        PesanBantuan::factory()->create([
            'id_percakapan' => $percakapan->id_percakapan,
            'id_pengirim' => $warga->id_user,
            'isi_pesan' => $isi,
        ]);

        return $percakapan;
    }

    public function test_admin_menerbitkan_konten_edukasi_lalu_tamu_dapat_membacanya(): void
    {
        $admin = $this->buatUser('admin');
        $judul = $this->penanda.' Cara Melaporkan Lampu Jalan Padam';
        $isi = 'Catat lokasi tiang lampu, ambil foto dari jarak dekat, lalu kirim laporan melalui menu Buat Laporan.';

        $this->browse(function (Browser $browser) use ($admin, $judul, $isi) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/edukasi')
                ->assertSee('Konten Edukasi Kota')
                ->visit('/admin/edukasi/create')
                ->type('judul', $judul)
                ->select('kategori', KontenEdukasi::KATEGORI_PENERANGAN)
                ->select('is_terbit', '1')
                ->type('ringkasan', 'Langkah singkat melaporkan penerangan jalan umum yang mati.')
                ->type('isi', $isi)
                ->press('Simpan Konten')
                ->waitForText('Konten edukasi berhasil ditambahkan.')
                ->assertPathIs('/admin/edukasi');

            $konten = KontenEdukasi::where('judul', $judul)->firstOrFail();
            $this->assertTrue((bool) $konten->is_terbit);
            $this->assertNotNull($konten->diterbitkan_pada);
            $this->assertSame((int) $admin->id_user, (int) $konten->id_penulis);

            // Tamu membaca konten di halaman publik
            $browser->logout()
                ->visit('/edukasi')
                ->assertSee('Edukasi Fasilitas Kota')
                ->type('cari', $this->penanda)
                ->waitForReload(fn (Browser $b) => $b->press('Cari'))
                ->assertSee($judul)
                ->assertSee('Langkah singkat melaporkan penerangan jalan umum yang mati.')
                ->clickLink($judul)
                ->waitForLocation('/edukasi/'.$konten->slug)
                ->assertSee($isi)
                ->assertSee(KontenEdukasi::KATEGORI_PENERANGAN)
                ->assertSeeLink('Kembali ke Daftar Edukasi');
        });
    }

    public function test_konten_draf_tersembunyi_dari_publik_sampai_ditayangkan(): void
    {
        $admin = $this->buatUser('admin');
        $konten = KontenEdukasi::factory()->draf()->create([
            'id_penulis' => $admin->id_user,
            'judul' => $this->penanda.' Merawat Taman Lingkungan',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $konten) {
            $browser->logout()
                ->visit('/edukasi?cari='.urlencode($this->penanda))
                ->assertDontSee($konten->judul)
                ->visit('/edukasi/'.$konten->slug)
                ->assertSee('404');

            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/edukasi/'.$konten->id_edukasi.'/edit')
                ->assertSelected('is_terbit', '0')
                ->select('is_terbit', '1')
                ->press('Simpan Perubahan')
                ->waitForText('Konten edukasi berhasil diperbarui.');

            $konten->refresh();
            $this->assertTrue((bool) $konten->is_terbit);

            $browser->logout()
                ->visit('/edukasi/'.$konten->slug)
                ->assertSee($konten->judul)
                ->assertDontSee('404');
        });
    }

    public function test_judul_konten_edukasi_duplikat_ditolak(): void
    {
        $admin = $this->buatUser('admin');
        $konten = KontenEdukasi::factory()->create([
            'id_penulis' => $admin->id_user,
            'judul' => $this->penanda.' Panduan Drainase',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $konten) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/edukasi/create')
                ->type('judul', $konten->judul)
                ->select('kategori', KontenEdukasi::KATEGORI_DRAINASE)
                ->type('isi', 'Isi konten yang cukup panjang untuk lolos validasi minimal.')
                ->press('Simpan Konten')
                ->waitForText('Judul konten edukasi sudah digunakan.')
                ->assertPathIs('/admin/edukasi/create');
        });

        $this->assertSame(1, KontenEdukasi::where('judul', $konten->judul)->count());
    }

    public function test_warga_memulai_chat_admin_membalas_dan_warga_melihat_balasan(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $subjek = $this->penanda.' Cara mengubah laporan';
        $balasan = 'Laporan hanya bisa diubah selama statusnya masih Menunggu Verifikasi.';

        $this->browse(function (Browser $browser) use ($admin, $warga, $subjek, $balasan) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/percakapan')
                ->assertSee('Chat Bantuan Admin')
                ->clickLink('+ Mulai Percakapan')
                ->waitForText('Mulai Percakapan Bantuan')
                ->type('subjek', $subjek)
                ->type('isi_pesan', 'Bagaimana cara mengubah foto pada laporan saya?')
                ->press('Kirim Pesan')
                ->waitForText('Percakapan bantuan berhasil dimulai.')
                ->assertSee($subjek)
                ->assertSee('Bagaimana cara mengubah foto pada laporan saya?');

            $percakapan = PercakapanBantuan::where('subjek', $subjek)->firstOrFail();
            $this->assertSame((int) $warga->id_user, (int) $percakapan->id_warga);
            $this->assertSame(PercakapanBantuan::STATUS_TERBUKA, $percakapan->status);

            // Admin membalas dari panel admin
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/percakapan')
                ->assertSee('Chat Bantuan Warga')
                ->assertSee($subjek)
                ->visit('/admin/percakapan/'.$percakapan->id_percakapan)
                ->assertSee('Warga: '.$warga->name)
                ->type('isi_pesan', $balasan)
                ->press('Kirim Balasan')
                ->waitForText('Balasan bantuan berhasil dikirim ke warga.')
                ->assertSee($balasan);

            // Warga melihat balasan admin
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/percakapan/'.$percakapan->id_percakapan)
                ->assertSee($balasan)
                ->assertSee($admin->name)
                ->assertSee('ADMIN');
        });

        $this->assertSame(2, PesanBantuan::where('id_percakapan', PercakapanBantuan::where('subjek', $subjek)->value('id_percakapan'))->count());
    }

    public function test_percakapan_selesai_tidak_bisa_dibalas_sampai_dibuka_kembali(): void
    {
        $warga = $this->buatUser('warga');
        $percakapan = $this->buatPercakapan($warga, $this->penanda.' Lampu taman', 'Lampu taman dekat rumah mati.');

        $this->browse(function (Browser $browser) use ($warga, $percakapan) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/percakapan/'.$percakapan->id_percakapan)
                ->assertPresent('textarea[name="isi_pesan"]')
                ->select('status', PercakapanBantuan::STATUS_SELESAI)
                ->press('Perbarui Status')
                ->waitForText('Status percakapan diperbarui menjadi Selesai.')
                ->assertSee('Percakapan ini berstatus Selesai')
                ->assertMissing('textarea[name="isi_pesan"]')
                ->select('status', PercakapanBantuan::STATUS_TERBUKA)
                ->press('Perbarui Status')
                ->waitForText('Status percakapan diperbarui menjadi Terbuka.')
                ->type('isi_pesan', 'Terima kasih, masih ada pertanyaan lanjutan.')
                ->press('Kirim Balasan')
                ->waitForText('Pesan balasan berhasil dikirim.')
                ->assertSee('Terima kasih, masih ada pertanyaan lanjutan.');
        });

        $this->assertSame(PercakapanBantuan::STATUS_TERBUKA, $percakapan->fresh()->status);
    }

    public function test_warga_menghapus_percakapan_miliknya(): void
    {
        $warga = $this->buatUser('warga');
        $percakapan = $this->buatPercakapan($warga, $this->penanda.' Salah kirim', 'Pesan ini terkirim tidak sengaja.');

        $this->browse(function (Browser $browser) use ($warga, $percakapan) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/percakapan/'.$percakapan->id_percakapan)
                ->press('Hapus')
                ->acceptDialog()
                ->waitForText('Percakapan bantuan berhasil dihapus.')
                ->assertPathIs('/warga/percakapan')
                ->assertDontSee($percakapan->subjek);
        });

        $this->assertNull($percakapan->fresh());
    }

    public function test_warga_tidak_dapat_membuka_percakapan_warga_lain(): void
    {
        $pemilik = $this->buatUser('warga');
        $wargaLain = $this->catat(User::factory()->warga()->create([
            'name' => $this->penanda.' Warga Lain',
        ]));
        $percakapan = $this->buatPercakapan($pemilik, $this->penanda.' Rahasia', 'Pesan pribadi pemilik.');

        $this->browse(function (Browser $browser) use ($wargaLain, $percakapan) {
            $this->masukSebagai($browser, $wargaLain, '/')
                ->visit('/warga/percakapan')
                ->assertDontSee($percakapan->subjek)
                ->visit('/warga/percakapan/'.$percakapan->id_percakapan)
                ->assertSee('403')
                ->assertDontSee('Pesan pribadi pemilik.');
        });
    }
}
