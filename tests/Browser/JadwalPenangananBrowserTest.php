<?php

namespace Tests\Browser;

use App\Models\FasilitasKota;
use App\Models\InspeksiFasilitas;
use App\Models\JadwalPenanganan;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-08 (SCRUM-12): Pengelolaan Inspeksi Fasilitas Kota dan Jadwal Penanganan oleh Petugas.
 */
class JadwalPenangananBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    public function test_petugas_membuat_mengubah_dan_menghapus_jadwal_penanganan(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();

        $laporan = $this->catat(Laporan::factory()->create([
            'id_pelapor' => $warga->id_user,
            'id_petugas' => $petugas->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'id_status' => StatusLaporan::DITUGASKAN,
            'judul' => $this->penanda.' Perbaikan Drainase',
        ]));

        $tanggalKunjungan = now()->addDays(2)->format('Y-m-d');
        $estimasiSelesai = now()->addDays(4)->format('Y-m-d');
        $rencanaAwal = $this->penanda.' Pengerukan saluran air dan pembersihan sedimen.';
        $rencanaBaru = $this->penanda.' Pengerukan lanjutan serta pemasangan penutup grill.';

        $this->browse(function (Browser $browser) use ($petugas, $laporan, $tanggalKunjungan, $estimasiSelesai, $rencanaAwal, $rencanaBaru) {
            // 1. Buat jadwal penanganan baru
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/jadwal/create')
                ->assertSee('Buat Jadwal Penanganan')
                ->select('id_laporan', (string) $laporan->id_laporan)
                ->script([
                    "document.getElementById('tanggal_kunjungan').value = '{$tanggalKunjungan}';",
                    "document.getElementById('estimasi_selesai').value = '{$estimasiSelesai}';",
                ]);

            $browser->select('status', JadwalPenanganan::STATUS_TERJADWAL)
                ->type('rencana_tindakan', $rencanaAwal)
                ->press('Simpan Jadwal')
                ->waitForLocation('/petugas/jadwal', 15);

            $jadwal = JadwalPenanganan::where('id_laporan', $laporan->id_laporan)
                ->where('id_petugas', $petugas->id_user)
                ->firstOrFail();
            $this->catat($jadwal);

            $browser->visit('/petugas/jadwal/'.$jadwal->id_jadwal.'/edit')
                ->waitForLocation('/petugas/jadwal/'.$jadwal->id_jadwal.'/edit')
                ->select('status', JadwalPenanganan::STATUS_DIKERJAKAN)
                ->clear('rencana_tindakan')
                ->type('rencana_tindakan', $rencanaBaru)
                ->press('Simpan Jadwal')
                ->waitForLocation('/petugas/jadwal', 15);

            $jadwal->refresh();
            $this->assertSame(JadwalPenanganan::STATUS_DIKERJAKAN, $jadwal->status);
            $this->assertSame($rencanaBaru, $jadwal->rencana_tindakan);

            // 3. Hapus jadwal melalui dialog konfirmasi
            $browser->visit('/petugas/jadwal')
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($jadwal) {
                    $tabel->waitFor('button[data-hapus-url$="/petugas/jadwal/'.$jadwal->id_jadwal.'"]', 10)
                        ->click('button[data-hapus-url$="/petugas/jadwal/'.$jadwal->id_jadwal.'"]');
                })
                ->waitFor('#modal-hapus-jadwal[open]')
                ->within('#modal-hapus-jadwal', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForLocation('/petugas/jadwal')
                ->assertDontSee($laporan->nomor_tiket);

            $this->assertNull(JadwalPenanganan::find($jadwal->id_jadwal));
        });
    }

    public function test_petugas_menambah_dan_mencari_catatan_inspeksi_fasilitas(): void
    {
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();

        $fasilitas = $this->catat(FasilitasKota::factory()->create([
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'nama_fasilitas' => $this->penanda.' Halte Kota',
        ]));

        $tanggalInspeksi = now()->format('Y-m-d');
        $catatan = $this->penanda.' Atap halte perlu pengelasan ringan pada sisi kanan.';

        $this->browse(function (Browser $browser) use ($petugas, $fasilitas, $tanggalInspeksi, $catatan) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/inspeksi/create')
                ->assertSee('Tambah Inspeksi Fasilitas')
                ->select('id_fasilitas', (string) $fasilitas->id_fasilitas)
                ->script([
                    "document.getElementById('tanggal_inspeksi').value = '{$tanggalInspeksi}';",
                ]);

            $browser->select('kondisi', InspeksiFasilitas::KONDISI_RUSAK_RINGAN)
                ->type('catatan', $catatan)
                ->press('Simpan Inspeksi')
                ->waitForLocation('/petugas/inspeksi')
                ->assertSee($fasilitas->nama_fasilitas)
                ->assertSee('Rusak Ringan');

            $inspeksi = InspeksiFasilitas::where('id_fasilitas', $fasilitas->id_fasilitas)
                ->where('id_petugas', $petugas->id_user)
                ->firstOrFail();
            $this->catat($inspeksi);

            // Verifikasi pencarian di daftar inspeksi
            $browser->type('cari', $this->penanda)
                ->press('Cari')
                ->waitForText($fasilitas->nama_fasilitas)
                ->assertSee('Rusak Ringan');
        });
    }
}
