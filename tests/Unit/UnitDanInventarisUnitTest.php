<?php

namespace Tests\Unit;

use App\Models\InventarisMaterial;
use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\UnitPenanganan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitDanInventarisUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_penanganan_menggunakan_tabel_dan_relasi_kategori_serta_laporan(): void
    {
        $kategori = KategoriMasalah::factory()->create(['nama_kategori' => 'Drainase']);
        $unit = UnitPenanganan::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_unit' => 'Tim Reaksi Drainase',
        ]);
        Laporan::factory()->count(2)->create([
            'id_kategori' => $kategori->id_kategori,
            'id_unit' => $unit->id_unit,
        ]);

        $unit->load(['kategori', 'laporan']);

        $this->assertSame('unit_penanganan', $unit->getTable());
        $this->assertSame('id_unit', $unit->getKeyName());
        $this->assertSame('Drainase', $unit->kategori->nama_kategori);
        $this->assertCount(2, $unit->laporan);
    }

    public function test_inventaris_material_mendeteksi_stok_habis_menipis_dan_tersedia(): void
    {
        $habis = InventarisMaterial::factory()->make(['stok' => 0]);
        $menipis = InventarisMaterial::factory()->make(['stok' => InventarisMaterial::BATAS_STOK_MENIPIS]);
        $tersedia = InventarisMaterial::factory()->make(['stok' => InventarisMaterial::BATAS_STOK_MENIPIS + 1]);

        $this->assertSame('inventaris_material', $habis->getTable());
        $this->assertSame('id_material', $habis->getKeyName());

        $this->assertTrue($habis->stokMenipis());
        $this->assertSame('habis', $habis->statusStok());

        $this->assertTrue($menipis->stokMenipis());
        $this->assertSame('menipis', $menipis->statusStok());

        $this->assertFalse($tersedia->stokMenipis());
        $this->assertSame('tersedia', $tersedia->statusStok());
    }

    public function test_inventaris_material_menyimpan_stok_sebagai_integer(): void
    {
        $material = InventarisMaterial::create([
            'nama_material' => 'Aspal Dingin',
            'satuan' => 'zak',
            'stok' => '12',
        ]);

        $this->assertSame(12, $material->fresh()->stok);
    }
}
