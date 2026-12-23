<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\StatusLaporan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-04 (Fie): Warga membuat dan mengelola laporan kerusakan.
 */
class LaporanWargaBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    public function test_warga_membuat_mengubah_dan_menghapus_laporan(): void
    {
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $foto = $this->buatFotoSementara();
        $judul = $this->penanda.' Lampu jalan mati';

        $this->browse(function (Browser $browser) use ($warga, $master, $foto, $judul) {
            // Buat laporan baru lewat form
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/laporan/create')
                ->assertSee('Kirim Laporan')
                ->type('judul', $judul)
                ->select('id_kategori', $master['kategori']->id_kategori)
                ->select('id_kecamatan', $master['kecamatan']->id_wilayah)
                ->waitFor('#id_wilayah option[value="'.$master['kelurahan']->id_wilayah.'"]')
                ->select('id_wilayah', $master['kelurahan']->id_wilayah)
                ->type('deskripsi', 'Lampu penerangan jalan mati total sejak tiga hari yang lalu.')
                ->type('alamat_lokasi', 'Jl. Uji Dusk No. 1')
                ->attach('#foto', $foto)
                ->waitFor('#pratinjau-foto img')
                ->press('Kirim Laporan')
                ->waitForText('berhasil dikirim dan menunggu verifikasi admin')
                ->assertPathIs('/warga/laporan')
                ->assertSee($judul)
                ->assertSee('Menunggu Verifikasi');

            $laporan = Laporan::where('judul', $judul)->firstOrFail();
            $this->assertSame((int) $warga->id_user, (int) $laporan->id_pelapor);
            $this->assertSame(StatusLaporan::MENUNGGU_VERIFIKASI, (int) $laporan->id_status);
            $this->assertSame(1, $laporan->fotoKerusakan()->count());

            // Ubah judul laporan
            $judulBaru = $judul.' (diperbarui)';
            $browser->within('.hidden.md\\:block', function (Browser $tabel) use ($laporan) {
                    $tabel->click('a[href$="/warga/laporan/'.$laporan->id_laporan.'/edit"]');
                })
                ->waitForText('Simpan Perubahan')
                ->assertInputValue('judul', $judul)
                ->type('judul', $judulBaru)
                ->press('Simpan Perubahan')
                ->waitForText('berhasil diperbarui')
                ->assertSee($judulBaru);

            $this->assertSame($judulBaru, $laporan->fresh()->judul);

            // Hapus laporan dengan modal konfirmasi
            $browser->within('.hidden.md\\:block', function (Browser $tabel) use ($laporan) {
                    $tabel->click('button[data-hapus-url$="/warga/laporan/'.$laporan->id_laporan.'"]');
                })
                ->waitFor('#modal-hapus-laporan-warga[open]')
                ->within('#modal-hapus-laporan-warga', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('berhasil dihapus')
                ->assertDontSee($judulBaru);

            $this->assertNull(Laporan::find($laporan->id_laporan));
        });
    }

    public function test_laporan_tanpa_foto_ditolak_dengan_pesan_bahasa_indonesia(): void
    {
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $judul = $this->penanda.' Trotoar rusak';

        $this->browse(function (Browser $browser) use ($warga, $master, $judul) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/laporan/create')
                ->type('judul', $judul)
                ->select('id_kategori', $master['kategori']->id_kategori)
                ->select('id_kecamatan', $master['kecamatan']->id_wilayah)
                ->waitFor('#id_wilayah option[value="'.$master['kelurahan']->id_wilayah.'"]')
                ->select('id_wilayah', $master['kelurahan']->id_wilayah)
                ->type('deskripsi', 'Trotoar berlubang cukup dalam dan membahayakan pejalan kaki.')
                ->type('alamat_lokasi', 'Jl. Uji Dusk No. 2')
                ->press('Kirim Laporan')
                ->waitForText('Minimal satu foto kerusakan wajib diunggah.')
                ->assertPathIs('/warga/laporan/create')
                ->assertInputValue('judul', $judul);
        });

        $this->assertFalse(Laporan::where('judul', $judul)->exists());
    }

    public function test_halaman_laporan_warga_tidak_bisa_diakses_admin(): void
    {
        $admin = $this->buatUser('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/warga/laporan')
                ->assertSee('403');
        });
    }
}
