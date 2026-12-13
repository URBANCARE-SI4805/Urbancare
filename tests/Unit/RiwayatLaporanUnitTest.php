<?php

namespace Tests\Unit;

use App\Models\Laporan;
use App\Models\Prioritas;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\UnitPenanganan;
use App\Models\User;
use App\Services\ProgresPenangananService;
use App\Services\StatusLaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatLaporanUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_label_dan_warna_peran_pelaku_sesuai_role_pengguna(): void
    {
        $riwayatAdmin = RiwayatLaporan::factory()->create(['id_user' => User::factory()->admin()]);
        $riwayatPetugas = RiwayatLaporan::factory()->diproses()->create();
        $riwayatWarga = RiwayatLaporan::factory()->dibuatWarga()->create();

        $this->assertSame('Admin', $riwayatAdmin->labelPeranPelaku());
        $this->assertSame('Petugas', $riwayatPetugas->labelPeranPelaku());
        $this->assertSame('Warga', $riwayatWarga->labelPeranPelaku());

        $this->assertStringContainsString('indigo', RiwayatLaporan::warnaPeran(User::ROLE_ADMIN));
        $this->assertStringContainsString('amber', RiwayatLaporan::warnaPeran(User::ROLE_PETUGAS));
        $this->assertStringContainsString('teal', RiwayatLaporan::warnaPeran(User::ROLE_WARGA));
    }

    public function test_status_laporan_service_mencatat_riwayat_otomatis_pada_setiap_transisi(): void
    {
        $service = app(StatusLaporanService::class);
        $admin = User::factory()->admin()->create();
        $petugas1 = User::factory()->petugas()->create(['name' => 'Petugas Satu']);
        $petugas2 = User::factory()->petugas()->create(['name' => 'Petugas Dua']);
        $laporan = Laporan::factory()->menungguVerifikasi()->create();
        $prioritas = Prioritas::factory()->create();
        $unit = UnitPenanganan::factory()->create(['id_kategori' => $laporan->id_kategori]);

        $service->catatPembuatan($laporan, $laporan->pelapor);
        $service->verifikasi($laporan, $admin, $laporan->id_kategori, $prioritas->id_prioritas, $unit->id_unit);
        $service->tugaskan($laporan->refresh(), $admin, $petugas1);
        $service->tugaskan($laporan->refresh(), $admin, $petugas2);

        $daftarRiwayat = $laporan->riwayatLaporan()->orderBy('id_riwayat')->get();

        $this->assertCount(4, $daftarRiwayat);
        $this->assertSame(StatusLaporan::MENUNGGU_VERIFIKASI, (int) $daftarRiwayat[0]->id_status);
        $this->assertSame(StatusLaporan::DIVERIFIKASI, (int) $daftarRiwayat[1]->id_status);
        $this->assertSame(StatusLaporan::DITUGASKAN, (int) $daftarRiwayat[2]->id_status);
        $this->assertStringContainsString('Petugas diganti menjadi Petugas Dua', (string) $daftarRiwayat[3]->catatan);
    }

    public function test_progres_penanganan_service_mencatat_riwayat_progres_lanjutan_dan_penyelesaian(): void
    {
        $progresService = app(ProgresPenangananService::class);
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugas->id_user,
        ]);

        $progresService->simpanProgres($laporan, $petugas, 'Pemeriksaan awal di lokasi.');
        $progresService->simpanProgres($laporan->refresh(), $petugas, 'Pemasangan komponen pengganti.');
        $progresService->selesaikan($laporan->refresh(), $petugas, 'Pekerjaan selesai tuntas.', 'Fasilitas kembali normal.');

        $daftarRiwayat = $laporan->riwayatLaporan()->orderBy('id_riwayat')->get();

        $this->assertCount(3, $daftarRiwayat);
        $this->assertSame(StatusLaporan::DIPROSES, (int) $daftarRiwayat[0]->id_status);
        $this->assertSame('Pemasangan komponen pengganti.', $daftarRiwayat[1]->catatan);
        $this->assertSame(StatusLaporan::SELESAI, (int) $daftarRiwayat[2]->id_status);
    }
}
