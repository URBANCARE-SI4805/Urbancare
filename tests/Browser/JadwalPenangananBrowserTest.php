<?php

namespace Tests\Browser;

use App\Models\FasilitasKota;
use App\Models\InspeksiFasilitas;
use App\Models\JadwalPenanganan;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-08 (Farhan): Petugas menyusun jadwal penanganan untuk laporan yang ditugaskan.
 */
class JadwalPenangananBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    protected function tearDown(): void
    {
        // Jadwal ikut terhapus bersama laporan (cascade), tapi id_petugas memakai
        // restrictOnDelete, jadi dihapus eksplisit lebih dulu sebelum user petugas.
        $idUser = collect($this->dataUji)
            ->filter(fn ($model) => $model instanceof User)
            ->map(fn (User $user) => $user->id_user)
            ->all();
        JadwalPenanganan::whereIn('id_petugas', $idUser)->delete();

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $master
     */
    private function buatLaporanTugas(string $status, User $warga, User $petugas, array $master, string $judul): Laporan
    {
        return Laporan::factory()->{$status}()->create([
            'id_pelapor' => $warga->id_user,
            'id_petugas' => $petugas->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'judul' => $judul,
        ]);
    }

    private function isiNilai(Browser $browser, string $field, string $nilai): Browser
    {
        $browser->script("document.getElementById('{$field}').value = '{$nilai}';");

        return $browser;
    }

    public function test_petugas_membuat_melihat_mengubah_dan_menghapus_jadwal(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporanTugas('ditugaskan', $warga, $petugas, $master, $this->penanda.' Saluran tersumbat');
        $rencana = 'Pengerukan sedimen dengan dua pekerja dan satu pompa air.';

        $this->browse(function (Browser $browser) use ($petugas, $laporan, $rencana) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/jadwal')
                ->assertSee('Jadwal Penanganan')
                ->clickLink('Buat Jadwal')
                ->waitForLocation('/petugas/jadwal/create')
                ->assertSelected('status', JadwalPenanganan::STATUS_TERJADWAL)
                ->assertSeeIn('#id_laporan', $laporan->nomor_tiket)
                ->select('id_laporan', (string) $laporan->id_laporan)
                ->type('rencana_tindakan', $rencana);

            $this->isiNilai($browser, 'tanggal_kunjungan', '2026-12-22');
            $this->isiNilai($browser, 'waktu_mulai', '08:30');
            $this->isiNilai($browser, 'estimasi_selesai', '2026-12-23');

            $browser->press('Simpan Jadwal')
                ->waitForText('Jadwal penanganan berhasil ditambahkan.')
                ->assertPathIs('/petugas/jadwal');

            $jadwal = JadwalPenanganan::where('id_laporan', $laporan->id_laporan)->firstOrFail();
            $this->assertSame((int) $petugas->id_user, (int) $jadwal->id_petugas);
            $this->assertSame('2026-12-22', $jadwal->tanggal_kunjungan->toDateString());
            $this->assertSame('08:30', substr((string) $jadwal->waktu_mulai, 0, 5));
            $this->assertSame(JadwalPenanganan::STATUS_TERJADWAL, $jadwal->status);

            // Tampil di daftar dan detail
            $browser->assertSeeIn('tbody', $laporan->nomor_tiket)
                ->assertSeeIn('tbody', $laporan->judul)
                ->assertSeeIn('tbody', 'Pukul 08:30 WIB')
                ->assertSeeIn('tbody', JadwalPenanganan::STATUS_TERJADWAL)
                ->click('a[href$="/petugas/jadwal/'.$jadwal->id_jadwal.'"]')
                ->waitForText('Detail Jadwal Penanganan')
                ->assertSee($rencana)
                ->assertSee($laporan->nomor_tiket)
                ->assertSee($laporan->judul)
                ->assertSee($petugas->name)
                // Ubah status menjadi Dikerjakan
                ->clickLink('Ubah')
                ->waitForLocation('/petugas/jadwal/'.$jadwal->id_jadwal.'/edit')
                ->assertSelected('id_laporan', (string) $laporan->id_laporan)
                ->assertInputValue('tanggal_kunjungan', '2026-12-22')
                ->assertInputValue('waktu_mulai', '08:30')
                ->select('status', JadwalPenanganan::STATUS_DIKERJAKAN)
                ->press('Simpan Jadwal')
                ->waitForText('Jadwal penanganan berhasil diperbarui.');

            $this->assertSame(JadwalPenanganan::STATUS_DIKERJAKAN, $jadwal->fresh()->status);

            // Hapus dari daftar lewat modal konfirmasi
            $browser->click('button[data-hapus-url$="/petugas/jadwal/'.$jadwal->id_jadwal.'"]')
                ->waitFor('#modal-hapus-jadwal[open]')
                ->assertSeeIn('#modal-hapus-jadwal', $laporan->nomor_tiket)
                ->within('#modal-hapus-jadwal', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('Jadwal penanganan berhasil dihapus.')
                ->assertDontSee($laporan->judul);

            $this->assertNull($jadwal->fresh());
        });
    }

    public function test_estimasi_selesai_sebelum_tanggal_kunjungan_ditolak(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporanTugas('diproses', $warga, $petugas, $master, $this->penanda.' Lampu taman mati');

        $this->browse(function (Browser $browser) use ($petugas, $laporan) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/jadwal/create?laporan='.$laporan->id_laporan)
                // Laporan terpilih otomatis dari query string
                ->assertSelected('id_laporan', (string) $laporan->id_laporan)
                ->type('rencana_tindakan', 'Ganti bola lampu dan periksa kabel.');

            $this->isiNilai($browser, 'tanggal_kunjungan', '2026-12-20');
            $this->isiNilai($browser, 'estimasi_selesai', '2026-12-18');

            $browser->press('Simpan Jadwal')
                ->waitForText('Estimasi selesai tidak boleh sebelum tanggal kunjungan.')
                ->assertPathIs('/petugas/jadwal/create')
                ->assertSelected('id_laporan', (string) $laporan->id_laporan);
        });

        $this->assertFalse(JadwalPenanganan::where('id_laporan', $laporan->id_laporan)->exists());
    }

    public function test_form_jadwal_kosong_ditolak_dengan_pesan_indonesia(): void
    {
        $petugas = $this->buatUser('petugas');

        $this->browse(function (Browser $browser) use ($petugas) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/jadwal/create')
                // Petugas tanpa tugas aktif mendapat pemberitahuan
                ->assertSee('Saat ini belum ada laporan aktif berstatus Ditugaskan atau Diproses pada akun Anda.')
                ->select('status', '')
                ->press('Simpan Jadwal')
                ->waitForText('Laporan penugasan wajib dipilih.')
                ->assertSee('Rencana tindakan wajib diisi.')
                ->assertSee('Status jadwal wajib dipilih.');
        });
    }

    public function test_pilihan_laporan_hanya_tugas_aktif_milik_petugas_sendiri(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $petugasLain = $this->buatUser('petugas');
        $master = $this->buatDataMaster();

        $tugasAktif = $this->buatLaporanTugas('ditugaskan', $warga, $petugas, $master, $this->penanda.' Tugas aktif saya');
        $tugasSelesai = $this->buatLaporanTugas('selesai', $warga, $petugas, $master, $this->penanda.' Tugas sudah selesai');
        $tugasOrangLain = $this->buatLaporanTugas('ditugaskan', $warga, $petugasLain, $master, $this->penanda.' Tugas petugas lain');

        $jadwalOrangLain = JadwalPenanganan::factory()->create([
            'id_petugas' => $petugasLain->id_user,
            'id_laporan' => $tugasOrangLain->id_laporan,
        ]);

        $this->browse(function (Browser $browser) use ($petugas, $tugasAktif, $tugasSelesai, $tugasOrangLain, $jadwalOrangLain) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/jadwal/create')
                ->assertSeeIn('#id_laporan', $tugasAktif->judul)
                ->assertDontSeeIn('#id_laporan', $tugasSelesai->judul)
                ->assertDontSeeIn('#id_laporan', $tugasOrangLain->judul)
                // Jadwal petugas lain tidak muncul di daftar dan tidak bisa dibuka
                ->visit('/petugas/jadwal')
                ->assertDontSee($tugasOrangLain->judul)
                ->visit('/petugas/jadwal/'.$jadwalOrangLain->id_jadwal)
                ->assertSee('403')
                ->visit('/petugas/jadwal/'.$jadwalOrangLain->id_jadwal.'/edit')
                ->assertSee('403');
        });
    }

    public function test_pencarian_nomor_tiket_dan_filter_status_jadwal(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporanA = $this->buatLaporanTugas('ditugaskan', $warga, $petugas, $master, $this->penanda.' Pohon tumbang');
        $laporanB = $this->buatLaporanTugas('diproses', $warga, $petugas, $master, $this->penanda.' Marka jalan pudar');

        JadwalPenanganan::factory()->terjadwal()->create([
            'id_petugas' => $petugas->id_user,
            'id_laporan' => $laporanA->id_laporan,
        ]);
        JadwalPenanganan::factory()->ditunda()->create([
            'id_petugas' => $petugas->id_user,
            'id_laporan' => $laporanB->id_laporan,
        ]);

        $this->browse(function (Browser $browser) use ($petugas, $laporanA, $laporanB) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/jadwal')
                ->assertSee($laporanA->judul)
                ->assertSee($laporanB->judul)
                // Cari berdasarkan nomor tiket
                ->type('cari', $laporanA->nomor_tiket)
                ->press('Cari')
                ->waitUntilMissingText($laporanB->judul)
                ->assertSee($laporanA->judul)
                // Filter status Ditunda
                ->visit('/petugas/jadwal?status='.JadwalPenanganan::STATUS_DITUNDA)
                ->assertSelected('status', JadwalPenanganan::STATUS_DITUNDA)
                ->assertSee($laporanB->judul)
                ->assertDontSee($laporanA->judul)
                ->clickLink('Reset')
                ->assertPathIs('/petugas/jadwal')
                ->assertSee($laporanA->judul)
                ->assertSee($laporanB->judul);
        });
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
                ->waitForLocation('/petugas/jadwal')
                ->assertSee($laporan->nomor_tiket)
                ->assertSee('Terjadwal');

            $jadwal = JadwalPenanganan::where('id_laporan', $laporan->id_laporan)
                ->where('id_petugas', $petugas->id_user)
                ->firstOrFail();
            $this->catat($jadwal);

            // 2. Ubah status dan rencana tindakan jadwal
            $browser->click('a[href$="/petugas/jadwal/'.$jadwal->id_jadwal.'/edit"]')
                ->waitForLocation('/petugas/jadwal/'.$jadwal->id_jadwal.'/edit')
                ->select('status', JadwalPenanganan::STATUS_DIKERJAKAN)
                ->clear('rencana_tindakan')
                ->type('rencana_tindakan', $rencanaBaru)
                ->press('Simpan Jadwal')
                ->waitForLocation('/petugas/jadwal')
                ->assertSee('Dikerjakan');

            $jadwal->refresh();
            $this->assertSame(JadwalPenanganan::STATUS_DIKERJAKAN, $jadwal->status);
            $this->assertSame($rencanaBaru, $jadwal->rencana_tindakan);

            // 3. Hapus jadwal melalui dialog konfirmasi
            $browser->click('button[data-hapus-url$="/petugas/jadwal/'.$jadwal->id_jadwal.'"]')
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
