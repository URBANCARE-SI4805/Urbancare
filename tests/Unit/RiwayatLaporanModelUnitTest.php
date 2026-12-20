<?php

namespace Tests\Unit;

use App\Models\Laporan;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\User;
use App\Services\StatusLaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-14 (Lutfi): relasi, label default, dan catatan otomatis model RiwayatLaporan.
 */
class RiwayatLaporanModelUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_tabel_dan_primary_key_sesuai_skema(): void
    {
        $riwayat = new RiwayatLaporan;

        $this->assertSame('riwayat_laporan', $riwayat->getTable());
        $this->assertSame('id_riwayat', $riwayat->getKeyName());
    }

    public function test_label_peran_default_pengguna_dan_warna_netral_jika_tanpa_pelaku(): void
    {
        $riwayat = new RiwayatLaporan;

        $this->assertSame('Pengguna', $riwayat->labelPeranPelaku());
        $this->assertSame('bg-gray-100 text-gray-700', RiwayatLaporan::warnaPeran(null));
        $this->assertSame('bg-gray-100 text-gray-700', RiwayatLaporan::warnaPeran('tamu'));
    }

    public function test_relasi_laporan_status_dan_pelaku_mengarah_ke_data_yang_benar(): void
    {
        $riwayat = RiwayatLaporan::factory()->ditugaskan()->create()->fresh();

        $this->assertSame((int) $riwayat->id_laporan, (int) $riwayat->laporan->id_laporan);
        $this->assertSame(StatusLaporan::DITUGASKAN, (int) $riwayat->status->id_status);
        $this->assertTrue($riwayat->pelaku->is($riwayat->user));
        $this->assertSame(User::ROLE_ADMIN, $riwayat->pelaku->role);
    }

    public function test_laporan_hanya_memuat_riwayat_miliknya_sendiri(): void
    {
        $laporan = Laporan::factory()->diverifikasi()->create();
        $milikLaporan = RiwayatLaporan::factory()->count(2)->create(['id_laporan' => $laporan->id_laporan]);
        RiwayatLaporan::factory()->create();

        $this->assertSame(
            $milikLaporan->pluck('id_riwayat')->sort()->values()->all(),
            $laporan->riwayatLaporan()->pluck('id_riwayat')->sort()->values()->all()
        );
    }

    public function test_verifikasi_dan_penolakan_mencatat_pelaku_admin_dan_catatan_yang_sesuai(): void
    {
        $service = app(StatusLaporanService::class);
        $admin = User::factory()->admin()->create();

        $diterima = Laporan::factory()->diverifikasi()->make();
        $laporanDiterima = Laporan::factory()->menungguVerifikasi()->create();
        $service->verifikasi(
            $laporanDiterima,
            $admin,
            $laporanDiterima->id_kategori,
            $diterima->id_prioritas,
            $diterima->id_unit,
        );

        $laporanDitolak = Laporan::factory()->menungguVerifikasi()->create();
        $service->tolak($laporanDitolak, $admin, 'Lokasi berada di luar wilayah kota.');

        $riwayatDiterima = $laporanDiterima->riwayatLaporan()->sole();
        $this->assertSame(StatusLaporan::DIVERIFIKASI, (int) $riwayatDiterima->id_status);
        $this->assertSame('Laporan diverifikasi', $riwayatDiterima->catatan);
        $this->assertSame('Admin', $riwayatDiterima->labelPeranPelaku());

        $riwayatDitolak = $laporanDitolak->riwayatLaporan()->sole();
        $this->assertSame(StatusLaporan::DITOLAK, (int) $riwayatDitolak->id_status);
        $this->assertSame('Lokasi berada di luar wilayah kota.', $riwayatDitolak->catatan);
        $this->assertSame((int) $admin->id_user, (int) $riwayatDitolak->id_user);
    }
}
