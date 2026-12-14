<?php

namespace Tests\Unit;

use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PelacakanLaporanUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_nomor_tiket_terformat_menggunakan_tahun_dan_empat_digit_id_laporan(): void
    {
        $laporan = Laporan::factory()->create();
        $laporan->forceFill(['created_at' => Carbon::create(2026, 12, 11, 10, 0, 0)])->saveQuietly();

        $diharapkan = sprintf('URB-2026-%04d', $laporan->id_laporan);

        $this->assertSame($diharapkan, $laporan->fresh()->nomor_tiket);
    }

    public function test_bisa_diubah_warga_hanya_true_saat_menunggu_verifikasi(): void
    {
        $menunggu = Laporan::factory()->menungguVerifikasi()->make();
        $diverifikasi = Laporan::factory()->diverifikasi()->make();
        $ditugaskan = Laporan::factory()->ditugaskan()->make();
        $diproses = Laporan::factory()->diproses()->make();
        $selesai = Laporan::factory()->selesai()->make();
        $ditolak = Laporan::factory()->ditolak()->make();

        $this->assertTrue($menunggu->bisaDiubahWarga());
        $this->assertFalse($diverifikasi->bisaDiubahWarga());
        $this->assertFalse($ditugaskan->bisaDiubahWarga());
        $this->assertFalse($diproses->bisaDiubahWarga());
        $this->assertFalse($selesai->bisaDiubahWarga());
        $this->assertFalse($ditolak->bisaDiubahWarga());
    }

    public function test_scope_milik_hanya_mengembalikan_laporan_milik_warga_yang_diminta(): void
    {
        $wargaA = User::factory()->warga()->create();
        $wargaB = User::factory()->warga()->create();

        $laporanA = Laporan::factory()->create(['id_pelapor' => $wargaA->id_user]);
        Laporan::factory()->create(['id_pelapor' => $wargaB->id_user]);

        $daftarId = Laporan::query()->milik($wargaA)->pluck('id_laporan')->all();

        $this->assertSame([$laporanA->id_laporan], $daftarId);
    }

    public function test_warna_badge_status_laporan_sesuai_untuk_enam_status_resmi(): void
    {
        $this->assertStringContainsString('gray', StatusLaporan::warna(StatusLaporan::MENUNGGU_VERIFIKASI));
        $this->assertStringContainsString('blue', StatusLaporan::warna(StatusLaporan::DIVERIFIKASI));
        $this->assertStringContainsString('purple', StatusLaporan::warna(StatusLaporan::DITUGASKAN));
        $this->assertStringContainsString('yellow', StatusLaporan::warna(StatusLaporan::DIPROSES));
        $this->assertStringContainsString('green', StatusLaporan::warna(StatusLaporan::SELESAI));
        $this->assertStringContainsString('red', StatusLaporan::warna(StatusLaporan::DITOLAK));
        $this->assertStringContainsString('gray', StatusLaporan::warna(999));
    }
}
