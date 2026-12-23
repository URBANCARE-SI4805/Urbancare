<?php

namespace Tests\Browser;

use App\Models\AspirasiSaran;
use App\Models\Laporan;
use App\Models\UlasanPenanganan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-11 (Fie): Ulasan penanganan serta aspirasi dan saran.
 */
class UlasanDanAspirasiBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    /**
     * @param  array<string, mixed>  $master
     */
    private function buatLaporanSelesai(User $warga, array $master, string $judul): Laporan
    {
        $petugas = $this->buatUser('petugas');

        return Laporan::factory()->selesai()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'id_petugas' => $petugas->id_user,
            'judul' => $judul,
        ]);
    }

    private function pilihRating(Browser $browser, int $nilai): Browser
    {
        // Radio rating disembunyikan (sr-only), jadi yang diklik adalah label kartunya.
        return $browser->clickAtXPath('//input[@name="rating"][@value="'.$nilai.'"]/parent::label');
    }

    public function test_warga_memberi_mengubah_dan_menghapus_ulasan(): void
    {
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporanSelesai($warga, $master, $this->penanda.' Drainase tersumbat');

        $this->browse(function (Browser $browser) use ($warga, $laporan) {
            // Beri ulasan
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/ulasan')
                ->assertSee('Laporan Selesai Siap Diulas')
                ->assertSee($laporan->judul)
                ->click('a[href$="/warga/laporan/'.$laporan->id_laporan.'/ulasan/buat"]')
                ->waitForText('Beri Ulasan Penanganan')
                ->assertSee($laporan->nomor_tiket);

            $this->pilihRating($browser, 5)
                ->type('komentar', 'Drainase sudah lancar kembali, petugas sigap.')
                ->press('Kirim Ulasan')
                ->waitForText('berhasil disimpan')
                ->assertSee('Drainase sudah lancar kembali, petugas sigap.')
                ->assertSee('(5/5');

            $ulasan = UlasanPenanganan::where('id_laporan', $laporan->id_laporan)->firstOrFail();
            $this->assertSame(5, $ulasan->rating);

            // Ubah ulasan
            $browser->click('a[href$="/warga/ulasan/'.$ulasan->id_ulasan.'/ubah"]')
                ->waitForText('Ubah Ulasan Penanganan')
                ->assertInputValue('komentar', 'Drainase sudah lancar kembali, petugas sigap.');

            $this->pilihRating($browser, 3)
                ->type('komentar', 'Sempat tersumbat lagi setelah hujan deras.')
                ->press('Simpan Perubahan')
                ->waitForText('berhasil diperbarui')
                ->assertSee('Sempat tersumbat lagi setelah hujan deras.')
                ->assertSee('(3/5');

            $ulasan->refresh();
            $this->assertSame(3, $ulasan->rating);

            // Hapus ulasan dengan modal konfirmasi, laporan kembali siap diulas
            $browser->click('button[data-hapus-url$="/warga/ulasan/'.$ulasan->id_ulasan.'"]')
                ->waitFor('#modal-hapus-ulasan-warga[open]')
                ->within('#modal-hapus-ulasan-warga', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('berhasil dihapus')
                ->assertDontSee('Sempat tersumbat lagi setelah hujan deras.')
                ->assertPresent('a[href$="/warga/laporan/'.$laporan->id_laporan.'/ulasan/buat"]');

            $this->assertNull(UlasanPenanganan::find($ulasan->id_ulasan));
        });
    }

    public function test_warga_lain_tidak_bisa_mengubah_ulasan(): void
    {
        $pemilik = $this->buatUser('warga');
        $wargaLain = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporanSelesai($pemilik, $master, $this->penanda.' Lampu taman');
        $ulasan = UlasanPenanganan::factory()->create([
            'id_laporan' => $laporan->id_laporan,
            'id_warga' => $pemilik->id_user,
        ]);

        $this->browse(function (Browser $browser) use ($wargaLain, $ulasan) {
            $this->masukSebagai($browser, $wargaLain, '/')
                ->visit('/warga/ulasan/'.$ulasan->id_ulasan.'/ubah')
                ->assertSee('403');
        });
    }

    public function test_warga_mengirim_aspirasi_dan_admin_menanggapinya(): void
    {
        $warga = $this->buatUser('warga');
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $judul = $this->penanda.' Tambah bangku taman';

        $this->browse(function (Browser $browser) use ($warga, $admin, $master, $judul) {
            // Warga mengirim aspirasi
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/aspirasi/buat')
                ->assertSee('Kirim Aspirasi & Saran')
                ->type('judul', $judul)
                ->select('jenis', AspirasiSaran::JENIS_USULAN_FASILITAS)
                ->select('id_wilayah', $master['kelurahan']->id_wilayah)
                ->type('isi', 'Mohon ditambah bangku di taman kelurahan karena sering ramai lansia.')
                ->press('Kirim Aspirasi')
                ->waitForText('berhasil dikirim')
                ->assertSee($judul);

            $aspirasi = AspirasiSaran::where('judul', $judul)->firstOrFail();
            $this->assertSame(AspirasiSaran::STATUS_BARU, $aspirasi->status);

            // Admin menanggapi
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/aspirasi/'.$aspirasi->id_aspirasi)
                ->assertSee($judul)
                ->select('status', AspirasiSaran::STATUS_DITINDAKLANJUTI)
                ->type('tanggapan_admin', 'Usulan diteruskan ke dinas pertamanan.')
                ->press('Simpan Tanggapan')
                ->waitForText('Tanggapan dan status aspirasi berhasil diperbarui.');

            $aspirasi->refresh();
            $this->assertSame(AspirasiSaran::STATUS_DITINDAKLANJUTI, $aspirasi->status);
            $this->assertSame((int) $admin->id_user, (int) $aspirasi->id_admin_penanggap);

            // Warga melihat tanggapan admin
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/aspirasi/'.$aspirasi->id_aspirasi)
                ->assertSee('Usulan diteruskan ke dinas pertamanan.')
                ->assertSee(AspirasiSaran::STATUS_DITINDAKLANJUTI);
        });
    }
}
