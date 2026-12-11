<?php

namespace Tests\Unit;

use App\Models\KategoriMasalah;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WilayahDanKategoriUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_wilayah_tingkat_kecamatan_terdeteksi_dengan_benar(): void
    {
        $kecamatan = Wilayah::factory()->create([
            'nama_wilayah' => 'Coblong',
        ]);

        $this->assertTrue($kecamatan->isKecamatan());
        $this->assertFalse($kecamatan->isKelurahan());
        $this->assertNull($kecamatan->id_induk);
    }

    public function test_wilayah_tingkat_kelurahan_terhubung_ke_kecamatan_induk(): void
    {
        $kecamatan = Wilayah::factory()->create(['nama_wilayah' => 'Coblong']);
        $kelurahan = Wilayah::factory()->kelurahan($kecamatan)->create(['nama_wilayah' => 'Dago']);

        $this->assertTrue($kelurahan->isKelurahan());
        $this->assertFalse($kelurahan->isKecamatan());
        $this->assertSame($kecamatan->id_wilayah, $kelurahan->induk->id_wilayah);
        $this->assertTrue($kecamatan->kelurahan->contains('id_wilayah', $kelurahan->id_wilayah));
    }

    public function test_scope_kecamatan_dan_kelurahan_menyaring_data_sesuai_tingkat(): void
    {
        $kecamatan = Wilayah::factory()->create(['nama_wilayah' => 'Sukajadi']);
        $kelurahan1 = Wilayah::factory()->kelurahan($kecamatan)->create(['nama_wilayah' => 'Pasteur']);
        $kelurahan2 = Wilayah::factory()->kelurahan($kecamatan)->create(['nama_wilayah' => 'Sukagalih']);

        $hasilKecamatan = Wilayah::query()->kecamatan()->pluck('id_wilayah')->all();
        $hasilKelurahan = Wilayah::query()->kelurahan()->pluck('id_wilayah')->all();

        $this->assertSame([$kecamatan->id_wilayah], $hasilKecamatan);
        $this->assertEqualsCanonicalizing(
            [$kelurahan1->id_wilayah, $kelurahan2->id_wilayah],
            $hasilKelurahan
        );
    }

    public function test_kategori_masalah_menyimpan_nama_dan_deskripsi_dengan_primary_key_kustom(): void
    {
        $kategori = KategoriMasalah::factory()->create([
            'nama_kategori' => 'Drainase Tersumbat',
            'deskripsi' => 'Permasalahan saluran air dan gorong-gorong meluap.',
        ]);

        $this->assertSame('id_kategori', $kategori->getKeyName());
        $this->assertSame('kategori_masalah', $kategori->getTable());
        $this->assertSame('Drainase Tersumbat', $kategori->nama_kategori);
        $this->assertSame('Permasalahan saluran air dan gorong-gorong meluap.', $kategori->deskripsi);
    }
}
