<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\StatusLaporan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-13 (Farhan): Notifikasi otomatis perubahan status laporan dan penugasan lintas role.
 *
 * Notifikasi milik user uji ikut terhapus saat user dihapus (cascadeOnDelete).
 */
class NotifikasiBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    private const BADGE = 'header a[aria-label="Notifikasi"] span.rounded-full';

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    /**
     * @param  array<string, mixed>  $master
     */
    private function buatLaporan(string $status, User $warga, array $master, string $judul): Laporan
    {
        return Laporan::factory()->{$status}()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'judul' => $judul,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atribut
     */
    private function buatNotifikasi(User $user, array $atribut = []): Notifikasi
    {
        return Notifikasi::factory()->create(array_merge([
            'id_user' => $user->id_user,
        ], $atribut));
    }

    public function test_warga_menerima_notifikasi_setelah_admin_memverifikasi_laporan(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporan('menungguVerifikasi', $warga, $master, $this->penanda.' Jalan berlubang');
        $judulNotifikasi = "Laporan {$laporan->nomor_tiket} Telah Diverifikasi";

        $this->browse(function (Browser $browser) use ($admin, $warga, $master, $laporan, $judulNotifikasi) {
            // Warga belum punya notifikasi: badge tidak tampil
            $this->masukSebagai($browser, $warga, '/')
                ->assertMissing(self::BADGE);

            // Admin memverifikasi laporan lewat browser
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/verifikasi/'.$laporan->id_laporan)
                ->select('id_kategori', $master['kategori']->id_kategori)
                ->select('id_prioritas', $master['prioritas']->id_prioritas)
                ->select('id_unit', $master['unit']->id_unit)
                ->press('Terima Laporan')
                ->waitForText('berhasil diverifikasi');

            $this->assertSame(StatusLaporan::DIVERIFIKASI, (int) $laporan->fresh()->id_status);

            // Warga melihat badge 1 dan notifikasi baru
            $this->masukSebagai($browser, $warga, '/')
                ->assertSeeIn(self::BADGE, '1')
                ->click('header a[aria-label="Notifikasi"]')
                ->waitForLocation('/notifikasi')
                ->assertSeeIn('article', $judulNotifikasi)
                ->assertSeeIn('article', 'Perubahan Status')
                ->assertSeeIn('article', $laporan->nomor_tiket)
                ->assertSeeIn('article', 'Baru')
                // Buka detail menandai dibaca dan mengarah ke halaman laporan warga
                ->press('Buka Detail')
                ->waitForLocation('/warga/laporan/'.$laporan->id_laporan)
                ->assertSee($laporan->judul)
                ->assertMissing(self::BADGE);
        });

        $notifikasi = Notifikasi::where('id_user', $warga->id_user)->sole();
        $this->assertSame(Notifikasi::TIPE_STATUS_LAPORAN, $notifikasi->tipe);
        $this->assertSame((int) $laporan->id_laporan, (int) $notifikasi->id_laporan);
        $this->assertTrue($notifikasi->is_dibaca);
        $this->assertNotNull($notifikasi->dibaca_pada);
    }

    public function test_petugas_menerima_notifikasi_penugasan_dan_membuka_detail_tugas(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporan('diverifikasi', $warga, $master, $this->penanda.' Lampu jalan padam');

        $this->browse(function (Browser $browser) use ($admin, $petugas, $laporan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/penugasan/'.$laporan->id_laporan)
                ->select('id_petugas', $petugas->id_user)
                ->press('Tugaskan Petugas')
                ->waitForText("Laporan {$laporan->nomor_tiket} ditugaskan kepada {$petugas->name}.");

            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->assertSeeIn(self::BADGE, '1')
                ->visit('/notifikasi')
                ->assertSeeIn('article', "Penugasan Laporan Baru ({$laporan->nomor_tiket})")
                ->assertSeeIn('article', 'Penugasan Petugas')
                ->assertSeeIn('article', $laporan->alamat_lokasi)
                ->press('Buka Detail')
                ->waitForLocation('/petugas/tugas/'.$laporan->id_laporan)
                ->assertSee('Detail Tugas Penanganan')
                ->assertSee($laporan->judul);
        });

        // Warga pelapor juga diberi tahu bahwa petugas sudah ditugaskan
        $this->assertTrue(Notifikasi::where('id_user', $warga->id_user)
            ->where('judul', "Petugas Ditugaskan pada Laporan {$laporan->nomor_tiket}")
            ->exists());
        $this->assertTrue(Notifikasi::where('id_user', $petugas->id_user)
            ->where('tipe', Notifikasi::TIPE_PENUGASAN)
            ->where('is_dibaca', true)
            ->exists());
    }

    public function test_tandai_dibaca_tandai_semua_dan_hapus_notifikasi(): void
    {
        $warga = $this->buatUser('warga');
        $pertama = $this->buatNotifikasi($warga, ['judul' => $this->penanda.' Notifikasi Pertama']);
        $kedua = $this->buatNotifikasi($warga, ['judul' => $this->penanda.' Notifikasi Kedua']);
        $ketiga = $this->buatNotifikasi($warga, ['judul' => $this->penanda.' Notifikasi Ketiga']);

        $this->browse(function (Browser $browser) use ($warga, $pertama, $ketiga) {
            $this->masukSebagai($browser, $warga, '/')
                ->assertSeeIn(self::BADGE, '3')
                ->visit('/notifikasi')
                ->assertSee('Tandai Semua Dibaca (3)')
                // Tandai satu notifikasi
                ->within('form[action$="/notifikasi/'.$pertama->id_notifikasi.'/baca"]', function (Browser $form) {
                    $form->press('Tandai Dibaca');
                })
                ->waitForText('Notifikasi ditandai sebagai sudah dibaca.')
                ->assertSeeIn(self::BADGE, '2')
                ->assertSee('Tandai Semua Dibaca (2)')
                // Tandai semua
                ->press('Tandai Semua Dibaca (2)')
                ->waitForText('Semua notifikasi berhasil ditandai sebagai sudah dibaca.')
                ->assertMissing(self::BADGE)
                ->assertDontSee('Tandai Semua Dibaca')
                ->assertDontSee('Tandai Dibaca')
                // Hapus satu notifikasi dengan konfirmasi
                ->within('form[action$="/notifikasi/'.$ketiga->id_notifikasi.'"]', function (Browser $form) {
                    $form->press('Hapus');
                })
                ->acceptDialog()
                ->waitForText('Notifikasi berhasil dihapus.')
                ->assertDontSee($ketiga->judul)
                ->assertSee($pertama->judul);
        });

        $this->assertSame(0, $warga->notifikasiBelumDibaca()->count());
        $this->assertNull($ketiga->fresh());
        $this->assertTrue($kedua->fresh()->is_dibaca);
    }

    public function test_filter_status_baca_jenis_dan_pencarian_nomor_tiket(): void
    {
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporan('ditolak', $warga, $master, $this->penanda.' Taman kotor');

        $this->buatNotifikasi($warga, [
            'judul' => $this->penanda.' Info Ditolak',
            'tipe' => Notifikasi::TIPE_LAPORAN_DITOLAK,
            'id_laporan' => $laporan->id_laporan,
        ]);
        $this->buatNotifikasi($warga, [
            'judul' => $this->penanda.' Info Lama',
            'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
            'is_dibaca' => true,
            'dibaca_pada' => now(),
        ]);

        $this->browse(function (Browser $browser) use ($warga, $laporan) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/notifikasi')
                ->assertSee($this->penanda.' Info Ditolak')
                ->assertSee($this->penanda.' Info Lama')
                // Status baca
                ->select('status_baca', 'sudah_dibaca')
                ->press('Filter')
                ->waitUntilMissingText($this->penanda.' Info Ditolak')
                ->assertSee($this->penanda.' Info Lama')
                // Jenis notifikasi
                ->visit('/notifikasi?tipe='.Notifikasi::TIPE_LAPORAN_DITOLAK)
                ->assertSelected('tipe', Notifikasi::TIPE_LAPORAN_DITOLAK)
                ->assertSee($this->penanda.' Info Ditolak')
                ->assertDontSee($this->penanda.' Info Lama')
                // Pencarian nomor tiket
                ->visit('/notifikasi')
                ->type('cari', $laporan->nomor_tiket)
                ->press('Filter')
                ->waitUntilMissingText($this->penanda.' Info Lama')
                ->assertSee($this->penanda.' Info Ditolak')
                // Pencarian tanpa hasil
                ->visit('/notifikasi?cari='.urlencode('tidak-ada-yang-cocok-'.$this->penanda))
                ->assertSee('Tidak ada notifikasi yang cocok dengan filter atau pencarian tersebut.')
                ->clickLink('Reset')
                ->assertPathIs('/notifikasi')
                ->assertSee($this->penanda.' Info Lama');
        });
    }

    public function test_pengguna_hanya_melihat_notifikasi_miliknya_sendiri(): void
    {
        $warga = $this->buatUser('warga');
        $wargaLain = $this->buatUser('warga');
        $milikSendiri = $this->buatNotifikasi($warga, ['judul' => $this->penanda.' Milik Saya']);
        $milikOrangLain = $this->buatNotifikasi($wargaLain, ['judul' => $this->penanda.' Milik Orang Lain']);

        $this->browse(function (Browser $browser) use ($warga, $milikSendiri, $milikOrangLain) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/notifikasi')
                ->assertSee($milikSendiri->judul)
                ->assertDontSee($milikOrangLain->judul)
                ->assertMissing('form[action$="/notifikasi/'.$milikOrangLain->id_notifikasi.'"]');
        });

        $this->assertFalse($milikOrangLain->fresh()->is_dibaca);
    }

    public function test_tamu_diarahkan_ke_login_saat_membuka_notifikasi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/notifikasi')
                ->assertPathIs('/login');
        });
    }

    public function test_warga_melihat_memfilter_menandai_dibaca_dan_menghapus_notifikasi(): void
    {
        $warga = $this->buatUser('warga');

        $notifSatu = $this->catat(Notifikasi::factory()->create([
            'id_user' => $warga->id_user,
            'id_laporan' => null,
            'judul' => $this->penanda.' Laporan Diverifikasi',
            'pesan' => 'Laporan kerusakan jalan Anda telah diverifikasi oleh admin.',
            'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
            'url_tujuan' => null,
            'is_dibaca' => false,
            'dibaca_pada' => null,
        ]));

        $notifDua = $this->catat(Notifikasi::factory()->create([
            'id_user' => $warga->id_user,
            'id_laporan' => null,
            'judul' => $this->penanda.' Laporan Selesai',
            'pesan' => 'Penanganan fasilitas kota pada laporan Anda telah selesai.',
            'tipe' => Notifikasi::TIPE_LAPORAN_SELESAI,
            'url_tujuan' => null,
            'is_dibaca' => false,
            'dibaca_pada' => null,
        ]));

        $this->browse(function (Browser $browser) use ($warga, $notifSatu, $notifDua) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/notifikasi')
                ->assertPathIs('/notifikasi')
                ->assertSee('Notifikasi')
                ->assertSee($notifSatu->judul)
                ->assertSee($notifDua->judul)
                ->assertSee('Tandai Semua Dibaca (2)');

            // Filter berdasarkan kata kunci & status belum dibaca
            $browser->type('cari', 'Selesai')
                ->select('status_baca', 'belum_dibaca')
                ->press('Filter')
                ->waitForText($notifDua->judul)
                ->assertDontSee($notifSatu->judul);

            // Reset filter kembali ke daftar lengkap
            $browser->clickLink('Reset')
                ->waitForText($notifSatu->judul)
                ->assertSee($notifDua->judul);

            // Tandai satu notifikasi dibaca
            $browser->press('form[action$="/notifikasi/'.$notifSatu->id_notifikasi.'/baca"] button')
                ->waitForText('Tandai Semua Dibaca (1)');

            $this->assertTrue((bool) $notifSatu->fresh()->is_dibaca);
            $this->assertFalse((bool) $notifDua->fresh()->is_dibaca);

            // Tandai semua dibaca
            $browser->press('Tandai Semua Dibaca (1)')
                ->waitUntilMissingText('Tandai Semua Dibaca');

            $this->assertTrue((bool) $notifDua->fresh()->is_dibaca);

            // Hapus satu notifikasi dengan konfirmasi browser
            $browser->press('form[action$="/notifikasi/'.$notifSatu->id_notifikasi.'"] button')
                ->acceptDialog()
                ->waitUntilMissingText($notifSatu->judul)
                ->assertSee($notifDua->judul);

            $this->assertNull(Notifikasi::find($notifSatu->id_notifikasi));
        });
    }

    public function test_klik_buka_detail_menandai_dibaca_dan_mengarahkan_ke_halaman_laporan(): void
    {
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();

        $laporan = $this->catat(Laporan::factory()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_status' => StatusLaporan::DIVERIFIKASI,
            'judul' => $this->penanda.' Lampu Taman Padam',
        ]));

        $notifikasi = $this->catat(Notifikasi::factory()->create([
            'id_user' => $warga->id_user,
            'id_laporan' => $laporan->id_laporan,
            'judul' => $this->penanda.' Status Diperbarui',
            'pesan' => 'Laporan Anda telah diverifikasi dan siap ditugaskan.',
            'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
            'url_tujuan' => '/warga/laporan/'.$laporan->id_laporan,
            'is_dibaca' => false,
            'dibaca_pada' => null,
        ]));

        $this->browse(function (Browser $browser) use ($warga, $laporan, $notifikasi) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/notifikasi')
                ->assertSee($notifikasi->judul)
                ->press('Buka Detail')
                ->waitForLocation('/warga/laporan/'.$laporan->id_laporan)
                ->assertSee($laporan->judul);

            $this->assertTrue((bool) $notifikasi->fresh()->is_dibaca);
        });
    }
}
