<?php

namespace Tests\Unit;

use App\Models\InventarisMaterial;
use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\UnitPenanganan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PBI-05 (Farhan): logika model UnitPenanganan dan InventarisMaterial.
 */
class UnitPenangananDanMaterialUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_batas_stok_menipis_adalah_lima(): void
    {
        $this->assertSame(5, InventarisMaterial::BATAS_STOK_MENIPIS);
    }

    public function test_status_stok_dihitung_tepat_pada_setiap_batas(): void
    {
        $kasus = [
            0 => 'habis',
            1 => 'menipis',
            5 => 'menipis',
            6 => 'tersedia',
            250 => 'tersedia',
        ];

        foreach ($kasus as $stok => $harapan) {
            $material = new InventarisMaterial(['stok' => $stok]);

            $this->assertSame($harapan, $material->statusStok(), "Stok {$stok} seharusnya berstatus {$harapan}.");
        }
    }

    public function test_stok_menipis_benar_untuk_stok_lima_atau_kurang_termasuk_habis(): void
    {
        $this->assertTrue((new InventarisMaterial(['stok' => 0]))->stokMenipis());
        $this->assertTrue((new InventarisMaterial(['stok' => 5]))->stokMenipis());
        $this->assertFalse((new InventarisMaterial(['stok' => 6]))->stokMenipis());
    }

    public function test_stok_material_dicast_ke_integer(): void
    {
        $material = InventarisMaterial::factory()->create(['stok' => '12']);

        $this->assertSame(12, $material->fresh()->stok);
    }

    public function test_tabel_primary_key_dan_fillable_material_sesuai_skema(): void
    {
        $material = new InventarisMaterial;

        $this->assertSame('inventaris_material', $material->getTable());
        $this->assertSame('id_material', $material->getKeyName());
        $this->assertSame(['nama_material', 'satuan', 'stok', 'keterangan'], $material->getFillable());
    }

    public function test_tabel_primary_key_dan_fillable_unit_sesuai_skema(): void
    {
        $unit = new UnitPenanganan;

        $this->assertSame('unit_penanganan', $unit->getTable());
        $this->assertSame('id_unit', $unit->getKeyName());
        $this->assertSame(['id_kategori', 'nama_unit', 'kontak', 'keterangan'], $unit->getFillable());
    }

    public function test_unit_terhubung_ke_kategori_dan_boleh_tanpa_kategori(): void
    {
        $kategori = KategoriMasalah::factory()->create();
        $unit = UnitPenanganan::factory()->create(['id_kategori' => $kategori->id_kategori]);
        $unitBebas = UnitPenanganan::factory()->create(['id_kategori' => null]);

        $this->assertTrue($unit->kategori->is($kategori));
        $this->assertNull($unitBebas->kategori);
    }

    public function test_unit_memiliki_banyak_laporan_yang_ditangani(): void
    {
        $unit = UnitPenanganan::factory()->create();
        $laporanUnit = Laporan::factory()->diverifikasi()->count(2)->create(['id_unit' => $unit->id_unit]);
        Laporan::factory()->diverifikasi()->create();

        $this->assertSame(
            $laporanUnit->pluck('id_laporan')->sort()->values()->all(),
            $unit->laporan()->pluck('id_laporan')->sort()->values()->all()
        );
        $this->assertTrue($unit->laporan()->exists());
    }
}
