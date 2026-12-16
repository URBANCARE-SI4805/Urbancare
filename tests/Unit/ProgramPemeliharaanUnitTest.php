<?php

namespace Tests\Unit;

use App\Models\FasilitasKota;
use App\Models\ProgramPemeliharaan;
use App\Models\UnitPenanganan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * PBI-10 (Nisrina): logika model ProgramPemeliharaan.
 */
class ProgramPemeliharaanUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_daftar_status_berisi_empat_status_resmi_berurutan(): void
    {
        $this->assertSame(
            ['Terjadwal', 'Berjalan', 'Selesai', 'Ditunda'],
            ProgramPemeliharaan::DAFTAR_STATUS
        );
    }

    public function test_status_default_program_baru_adalah_terjadwal(): void
    {
        $program = new ProgramPemeliharaan;

        $this->assertSame(ProgramPemeliharaan::STATUS_TERJADWAL, $program->status);
    }

    public function test_warna_badge_status_sesuai_dan_status_asing_memakai_warna_netral(): void
    {
        $this->assertSame('bg-blue-100 text-blue-700', ProgramPemeliharaan::warnaStatus(ProgramPemeliharaan::STATUS_TERJADWAL));
        $this->assertSame('bg-amber-100 text-amber-800', ProgramPemeliharaan::warnaStatus(ProgramPemeliharaan::STATUS_BERJALAN));
        $this->assertSame('bg-emerald-100 text-emerald-800', ProgramPemeliharaan::warnaStatus(ProgramPemeliharaan::STATUS_SELESAI));
        $this->assertSame('bg-red-100 text-red-700', ProgramPemeliharaan::warnaStatus(ProgramPemeliharaan::STATUS_DITUNDA));
        $this->assertSame('bg-gray-100 text-gray-700', ProgramPemeliharaan::warnaStatus('Tidak Dikenal'));
    }

    public function test_tanggal_program_di_cast_menjadi_objek_tanggal(): void
    {
        $program = ProgramPemeliharaan::factory()->create([
            'tanggal_mulai' => '2026-12-15',
            'tanggal_selesai' => '2026-12-30',
        ]);

        $this->assertInstanceOf(Carbon::class, $program->fresh()->tanggal_mulai);
        $this->assertSame('15-12-2026', $program->fresh()->tanggal_mulai->format('d-m-Y'));
        $this->assertSame('30-12-2026', $program->fresh()->tanggal_selesai->format('d-m-Y'));
    }

    public function test_relasi_wilayah_fasilitas_unit_dan_admin_terhubung_dengan_benar(): void
    {
        $admin = User::factory()->admin()->create();
        $wilayah = Wilayah::factory()->kelurahan()->create();
        $fasilitas = FasilitasKota::factory()->create(['id_wilayah' => $wilayah->id_wilayah]);
        $unit = UnitPenanganan::factory()->create();

        $program = ProgramPemeliharaan::factory()->create([
            'id_admin' => $admin->id_user,
            'id_wilayah' => $wilayah->id_wilayah,
            'id_fasilitas' => $fasilitas->id_fasilitas,
            'id_unit' => $unit->id_unit,
        ]);

        $this->assertSame('id_program', $program->getKeyName());
        $this->assertTrue($program->admin->is($admin));
        $this->assertTrue($program->wilayah->is($wilayah));
        $this->assertTrue($program->fasilitas->is($fasilitas));
        $this->assertTrue($program->unit->is($unit));
    }

    public function test_wilayah_dan_fasilitas_bersifat_opsional(): void
    {
        $program = ProgramPemeliharaan::factory()->create([
            'id_wilayah' => null,
            'id_fasilitas' => null,
        ]);

        $this->assertNull($program->wilayah);
        $this->assertNull($program->fasilitas);
    }
}
