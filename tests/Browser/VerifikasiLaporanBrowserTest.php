<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-06 (Fie): Admin memverifikasi laporan masuk (terima / tolak).
 */
class VerifikasiLaporanBrowserTest extends DuskTestCase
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
    private function buatLaporanMenunggu(User $warga, array $master, string $judul): Laporan
    {
        return Laporan::factory()->menungguVerifikasi()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'judul' => $judul,
        ]);
    }

    public function test_admin_menerima_laporan_dengan_prioritas_dan_unit(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporanMenunggu($warga, $master, $this->penanda.' Jalan berlubang');

        $this->browse(function (Browser $browser) use ($admin, $master, $laporan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/verifikasi')
                ->assertSee('Verifikasi Laporan')
                ->assertSee($laporan->judul)
                ->click('a[href$="/admin/verifikasi/'.$laporan->id_laporan.'"]')
                ->waitForText('Periksa Laporan')
                ->assertSee($laporan->nomor_tiket)
                ->select('id_kategori', $master['kategori']->id_kategori)
                ->select('id_prioritas', $master['prioritas']->id_prioritas)
                ->select('id_unit', $master['unit']->id_unit)
                ->press('Terima Laporan')
                ->waitForText('berhasil diverifikasi')
                ->assertPathIs('/admin/verifikasi')
                ->assertDontSee($laporan->judul);
        });

        $laporan->refresh();
        $this->assertSame(StatusLaporan::DIVERIFIKASI, (int) $laporan->id_status);
        $this->assertSame((int) $master['prioritas']->id_prioritas, (int) $laporan->id_prioritas);
        $this->assertSame((int) $master['unit']->id_unit, (int) $laporan->id_unit);
    }

    public function test_admin_menolak_laporan_dengan_alasan_dan_warga_melihat_alasannya(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporanMenunggu($warga, $master, $this->penanda.' Taman kotor');
        $alasan = 'Laporan duplikat dengan laporan lain di lokasi yang sama.';

        $this->browse(function (Browser $browser) use ($admin, $warga, $laporan, $alasan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/verifikasi/'.$laporan->id_laporan)
                ->assertMissing('#form-tolak:not(.hidden)')
                ->click('#tombol-tolak')
                ->waitFor('#form-tolak:not(.hidden)')
                // Alasan terlalu pendek ditolak validasi server
                ->type('alasan_penolakan', 'Duplikat')
                ->press('Tolak Laporan')
                ->acceptDialog()
                ->waitForText('Alasan penolakan minimal 10 karakter.')
                ->assertVisible('#form-tolak')
                // Alasan valid
                ->type('alasan_penolakan', $alasan)
                ->press('Tolak Laporan')
                ->acceptDialog()
                ->waitForText('ditolak.')
                ->assertPathIs('/admin/verifikasi')
                ->assertDontSee($laporan->judul);

            $this->assertSame(StatusLaporan::DITOLAK, (int) $laporan->fresh()->id_status);

            // Warga pelapor melihat alasan penolakan di daftar laporannya
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/warga/laporan')
                ->assertSee($laporan->judul)
                ->assertSee('Ditolak')
                ->assertSee('Alasan ditolak: '.$alasan);
        });
    }

    public function test_halaman_verifikasi_tidak_bisa_diakses_warga(): void
    {
        $warga = $this->buatUser('warga');

        $this->browse(function (Browser $browser) use ($warga) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/admin/verifikasi')
                ->assertSee('403');
        });
    }
}
