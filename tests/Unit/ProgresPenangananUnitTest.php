<?php

namespace Tests\Unit;

use App\Exceptions\TransisiStatusTidakValid;
use App\Models\Lampiran;
use App\Models\Laporan;
use App\Models\ProgresPenanganan;
use App\Models\StatusLaporan;
use App\Models\User;
use App\Services\ProgresPenangananService;
use App\Services\StatusLaporanService;
use Database\Seeders\StatusLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class ProgresPenangananUnitTest extends TestCase
{
    use RefreshDatabase;

    private ProgresPenangananService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(StatusLaporanSeeder::class);
        $this->service = new ProgresPenangananService(new StatusLaporanService);
    }

    private function buatFotoBukti(string $nama = 'bukti.png'): UploadedFile
    {
        $png1x1 = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        return UploadedFile::fake()->createWithContent($nama, $png1x1);
    }

    public function test_simpan_progres_mengubah_ditugaskan_menjadi_diproses_dan_menyimpan_foto_bukti(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugas->id_user,
        ]);

        $progres = $this->service->simpanProgres(
            $laporan,
            $petugas,
            'Tim sudah tiba di lokasi dan mulai pembongkaran.',
            [$this->buatFotoBukti('progres-1.png')]
        );

        $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->fresh()->id_status);
        $this->assertSame(StatusLaporan::DIPROSES, (int) $progres->id_status);
        $this->assertNull($progres->hasil_penanganan);
        $this->assertCount(1, $progres->fotoBukti);
        $this->assertSame(Lampiran::JENIS_BUKTI, $progres->fotoBukti->first()->jenis);
        Storage::disk('public')->assertExists($progres->fotoBukti->first()->file_path);
    }

    public function test_selesaikan_mengubah_diproses_menjadi_selesai_dan_menyimpan_hasil_penanganan(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->diproses()->create([
            'id_petugas' => $petugas->id_user,
        ]);

        $progres = $this->service->selesaikan(
            $laporan,
            $petugas,
            'Perbaikan lampu jalan tuntas.',
            'Lampu LED 60W diganti dan menyala normal.',
            [$this->buatFotoBukti('selesai.png')]
        );

        $this->assertSame(StatusLaporan::SELESAI, (int) $laporan->fresh()->id_status);
        $this->assertSame(StatusLaporan::SELESAI, (int) $progres->id_status);
        $this->assertSame('Lampu LED 60W diganti dan menyala normal.', $progres->hasil_penanganan);
        $this->assertCount(1, $progres->fotoBukti);
    }

    public function test_simpan_progres_menolak_pengguna_bukan_petugas_atau_bukan_pemilik_tugas(): void
    {
        $petugasA = User::factory()->petugas()->create();
        $petugasB = User::factory()->petugas()->create();
        $warga = User::factory()->warga()->create();

        $laporan = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugasA->id_user,
        ]);

        try {
            $this->service->simpanProgres($laporan, $warga, 'Coba update.');
            $this->fail('Seharusnya menolak pengguna bukan petugas.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('bukan petugas', $e->getMessage());
        }

        $this->expectException(InvalidArgumentException::class);
        $this->service->simpanProgres($laporan, $petugasB, 'Coba update tugas orang lain.');
    }

    public function test_simpan_progres_menolak_status_selain_ditugaskan_atau_diproses(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporanSelesai = Laporan::factory()->selesai()->create([
            'id_petugas' => $petugas->id_user,
        ]);

        $this->expectException(TransisiStatusTidakValid::class);
        $this->service->simpanProgres($laporanSelesai, $petugas, 'Progres setelah selesai.');
    }

    public function test_relasi_foto_bukti_hanya_mengembalikan_lampiran_jenis_bukti(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->diproses()->create([
            'id_petugas' => $petugas->id_user,
        ]);

        $progres = ProgresPenanganan::create([
            'id_laporan' => $laporan->id_laporan,
            'id_petugas' => $petugas->id_user,
            'id_status' => StatusLaporan::DIPROSES,
            'catatan' => 'Pengecekan saluran air.',
        ]);

        $progres->lampiran()->create([
            'id_laporan' => $laporan->id_laporan,
            'jenis' => Lampiran::JENIS_BUKTI,
            'file_path' => 'penanganan/bukti.png',
            'uploaded_at' => now(),
        ]);

        $progres->lampiran()->create([
            'id_laporan' => $laporan->id_laporan,
            'jenis' => Lampiran::JENIS_KERUSAKAN,
            'file_path' => 'laporan/rusak.png',
            'uploaded_at' => now(),
        ]);

        $this->assertCount(2, $progres->lampiran);
        $this->assertCount(1, $progres->fotoBukti);
        $this->assertSame('penanganan/bukti.png', $progres->fotoBukti->first()->file_path);
    }
}
