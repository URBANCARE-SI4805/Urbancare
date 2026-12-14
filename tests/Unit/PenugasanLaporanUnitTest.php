<?php

namespace Tests\Unit;

use App\Exceptions\TransisiStatusTidakValid;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use App\Services\StatusLaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class PenugasanLaporanUnitTest extends TestCase
{
    use RefreshDatabase;

    private StatusLaporanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(StatusLaporanService::class);
    }

    public function test_aturan_transisi_mengizinkan_diverifikasi_menuju_ditugaskan(): void
    {
        $this->assertTrue($this->service->bisaBerpindah(
            StatusLaporan::DIVERIFIKASI,
            StatusLaporan::DITUGASKAN
        ));
        $this->assertFalse($this->service->bisaBerpindah(
            StatusLaporan::MENUNGGU_VERIFIKASI,
            StatusLaporan::DITUGASKAN
        ));
    }

    public function test_tugaskan_mengubah_laporan_diverifikasi_menjadi_ditugaskan(): void
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->diverifikasi()->create();

        $hasil = $this->service->tugaskan($laporan, $admin, $petugas);

        $this->assertSame(StatusLaporan::DITUGASKAN, (int) $hasil->id_status);
        $this->assertSame($petugas->id_user, (int) $hasil->id_petugas);
    }

    public function test_tugaskan_dapat_mengganti_petugas_pada_laporan_berstatus_ditugaskan(): void
    {
        $admin = User::factory()->admin()->create();
        $petugasAwal = User::factory()->petugas()->create();
        $petugasBaru = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugasAwal->id_user,
        ]);

        $hasil = $this->service->tugaskan($laporan, $admin, $petugasBaru);

        $this->assertSame(StatusLaporan::DITUGASKAN, (int) $hasil->id_status);
        $this->assertSame($petugasBaru->id_user, (int) $hasil->id_petugas);
    }

    public function test_tugaskan_melempar_exception_jika_penerima_bukan_role_petugas(): void
    {
        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create();
        $laporan = Laporan::factory()->diverifikasi()->create();

        $this->expectException(InvalidArgumentException::class);

        $this->service->tugaskan($laporan, $admin, $warga);
    }

    public function test_tugaskan_menolak_laporan_berstatus_menunggu_verifikasi(): void
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->menungguVerifikasi()->create();

        $this->expectException(TransisiStatusTidakValid::class);

        $this->service->tugaskan($laporan, $admin, $petugas);
    }
}
