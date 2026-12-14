<?php

namespace Tests\Unit;

use App\Models\FasilitasKota;
use App\Models\InspeksiFasilitas;
use App\Models\Prioritas;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrioritasDanFasilitasUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_prioritas_menyimpan_nama_dan_kriteria_dengan_primary_key_kustom(): void
    {
        $prioritas = Prioritas::create([
            'nama_prioritas' => 'Darurat',
            'kriteria' => 'Membahayakan keselamatan warga dan perlu ditangani segera.',
        ]);

        $this->assertSame('prioritas', $prioritas->getTable());
        $this->assertSame('id_prioritas', $prioritas->getKeyName());
        $this->assertNotNull($prioritas->id_prioritas);
        $this->assertSame('Darurat', $prioritas->nama_prioritas);
    }

    public function test_daftar_jenis_fasilitas_kota_memuat_tujuh_jenis_resmi(): void
    {
        $this->assertCount(7, FasilitasKota::DAFTAR_JENIS);
        $this->assertContains('Jalan', FasilitasKota::DAFTAR_JENIS);
        $this->assertContains('Penerangan Jalan', FasilitasKota::DAFTAR_JENIS);
        $this->assertContains('Drainase', FasilitasKota::DAFTAR_JENIS);
        $this->assertContains('Fasilitas Umum Lainnya', FasilitasKota::DAFTAR_JENIS);
    }

    public function test_fasilitas_kota_terhubung_ke_wilayah_kelurahan_dan_kecamatan_induk(): void
    {
        $kecamatan = Wilayah::factory()->create(['nama_wilayah' => 'Coblong']);
        $kelurahan = Wilayah::factory()->kelurahan($kecamatan)->create(['nama_wilayah' => 'Dago']);

        $fasilitas = FasilitasKota::factory()->create([
            'id_wilayah' => $kelurahan->id_wilayah,
            'jenis' => 'Halte',
            'nama_fasilitas' => 'Halte Simpang Dago',
        ]);

        $fasilitas->load('wilayah.induk');

        $this->assertSame('fasilitas_kota', $fasilitas->getTable());
        $this->assertSame('id_fasilitas', $fasilitas->getKeyName());
        $this->assertSame($kelurahan->id_wilayah, $fasilitas->wilayah->id_wilayah);
        $this->assertSame('Coblong', $fasilitas->wilayah->induk->nama_wilayah);
    }

    public function test_relasi_inspeksi_fasilitas_mengembalikan_catatan_inspeksi_terkait(): void
    {
        $fasilitas = FasilitasKota::factory()->create();

        InspeksiFasilitas::factory()->count(2)->create([
            'id_fasilitas' => $fasilitas->id_fasilitas,
        ]);

        $this->assertCount(2, $fasilitas->fresh('inspeksiFasilitas')->inspeksiFasilitas);
    }
}
