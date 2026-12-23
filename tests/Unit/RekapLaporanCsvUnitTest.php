<?php

namespace Tests\Unit;

use App\Http\Controllers\Admin\LaporanController;
use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapLaporanCsvUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_csv_memuat_kolom_rekap_laporan_lengkap(): void
    {
        $this->assertCount(13, LaporanController::HEADER_CSV);
        $this->assertSame('Nomor Tiket', LaporanController::HEADER_CSV[0]);
        $this->assertSame('Status', LaporanController::HEADER_CSV[11]);
    }

    public function test_format_baris_csv_memetakan_relasi_dan_fallback_nilai_kosong(): void
    {
        $kecamatan = Wilayah::factory()->create(['nama_wilayah' => 'Coblong']);
        $kelurahan = Wilayah::factory()->kelurahan($kecamatan)->create(['nama_wilayah' => 'Dago']);
        $kategori = KategoriMasalah::factory()->create(['nama_kategori' => 'Jalan Rusak']);
        $pelapor = User::factory()->warga()->create(['name' => 'Budi Santoso']);

        $laporan = Laporan::factory()->menungguVerifikasi()->create([
            'id_pelapor' => $pelapor->id_user,
            'id_kategori' => $kategori->id_kategori,
            'id_wilayah' => $kelurahan->id_wilayah,
            'judul' => 'Lubang di Jl. Dago',
            'alamat_lokasi' => 'Jl. Ir. H. Juanda No. 10',
        ]);

        $laporan->load(['pelapor', 'petugas', 'kategori', 'wilayah.induk', 'status', 'prioritas', 'unit']);

        $baris = LaporanController::formatBarisCsv($laporan);

        $this->assertCount(13, $baris);
        $this->assertSame($laporan->nomor_tiket, $baris[0]);
        $this->assertSame('Lubang di Jl. Dago', $baris[2]);
        $this->assertSame('Jalan Rusak', $baris[3]);
        $this->assertSame('Coblong', $baris[4]);
        $this->assertSame('Dago', $baris[5]);
        $this->assertSame('Budi Santoso', $baris[7]);
        $this->assertSame('-', $baris[8]); // Prioritas belum ditetapkan
        $this->assertSame('-', $baris[10]); // Petugas belum ditugaskan
        $this->assertSame('Menunggu Verifikasi', $baris[11]);
    }

    public function test_isian_yang_menyerupai_rumus_dinetralkan(): void
    {
        $laporan = Laporan::factory()->create([
            'judul' => '=HYPERLINK("http://contoh.test")',
            'alamat_lokasi' => '+62 Jalan Uji',
        ]);

        $baris = LaporanController::formatBarisCsv($laporan);

        $this->assertSame('\'=HYPERLINK("http://contoh.test")', $baris[2]);
        $this->assertSame("'+62 Jalan Uji", $baris[6]);
        $this->assertSame('-', $baris[8]);
    }
}
