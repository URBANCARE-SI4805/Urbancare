<?php

namespace Tests\Unit;

use App\Models\FasilitasKota;
use App\Models\InspeksiFasilitas;
use App\Models\JadwalPenanganan;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspeksiDanJadwalUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_inspeksi_fasilitas_memiliki_warna_kondisi_sesuai_konstanta(): void
    {
        $this->assertSame('bg-emerald-100 text-emerald-800', InspeksiFasilitas::warnaKondisi(InspeksiFasilitas::KONDISI_BAIK));
        $this->assertSame('bg-blue-100 text-blue-700', InspeksiFasilitas::warnaKondisi(InspeksiFasilitas::KONDISI_PERLU_PEMELIHARAAN));
        $this->assertSame('bg-amber-100 text-amber-800', InspeksiFasilitas::warnaKondisi(InspeksiFasilitas::KONDISI_RUSAK_RINGAN));
        $this->assertSame('bg-red-100 text-red-700', InspeksiFasilitas::warnaKondisi(InspeksiFasilitas::KONDISI_RUSAK_BERAT));
        $this->assertSame('bg-gray-100 text-gray-700', InspeksiFasilitas::warnaKondisi('Tidak Dikenal'));
    }

    public function test_scope_filter_inspeksi_menyaring_kata_kunci_kondisi_dan_fasilitas(): void
    {
        $fasilitasA = FasilitasKota::factory()->create(['nama_fasilitas' => 'Jembatan Cikapundung']);
        $fasilitasB = FasilitasKota::factory()->create(['nama_fasilitas' => 'Taman Lansia']);
        $petugas = User::factory()->petugas()->create();

        $cocok = InspeksiFasilitas::factory()->create([
            'id_fasilitas' => $fasilitasA->id_fasilitas,
            'id_petugas' => $petugas->id_user,
            'kondisi' => InspeksiFasilitas::KONDISI_RUSAK_RINGAN,
            'catatan' => 'Pagar jembatan retak ringan.',
        ]);
        InspeksiFasilitas::factory()->create([
            'id_fasilitas' => $fasilitasB->id_fasilitas,
            'id_petugas' => $petugas->id_user,
            'kondisi' => InspeksiFasilitas::KONDISI_BAIK,
            'catatan' => 'Kondisi taman bersih terawat.',
        ]);

        $hasil = InspeksiFasilitas::query()
            ->filter([
                'cari' => 'Cikapundung',
                'kondisi' => InspeksiFasilitas::KONDISI_RUSAK_RINGAN,
                'fasilitas' => (string) $fasilitasA->id_fasilitas,
            ])
            ->get();

        $this->assertCount(1, $hasil);
        $this->assertSame($cocok->id_inspeksi, $hasil->first()->id_inspeksi);
    }

    public function test_jadwal_penanganan_memiliki_warna_status_default_dan_relasi(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->create(['id_petugas' => $petugas->id_user]);

        $jadwal = JadwalPenanganan::create([
            'id_laporan' => $laporan->id_laporan,
            'id_petugas' => $petugas->id_user,
            'tanggal_kunjungan' => '2026-12-22',
            'rencana_tindakan' => 'Pengecekan awal kondisi lampu jalan.',
        ]);

        $jadwal->load(['laporan', 'petugas']);

        $this->assertSame('jadwal_penanganan', $jadwal->getTable());
        $this->assertSame('id_jadwal', $jadwal->getKeyName());
        $this->assertSame(JadwalPenanganan::STATUS_TERJADWAL, $jadwal->status);
        $this->assertSame($laporan->id_laporan, $jadwal->laporan->id_laporan);
        $this->assertSame($petugas->id_user, $jadwal->petugas->id_user);

        $this->assertSame('bg-blue-100 text-blue-700', JadwalPenanganan::warnaStatus(JadwalPenanganan::STATUS_TERJADWAL));
        $this->assertSame('bg-amber-100 text-amber-800', JadwalPenanganan::warnaStatus(JadwalPenanganan::STATUS_DIKERJAKAN));
        $this->assertSame('bg-emerald-100 text-emerald-800', JadwalPenanganan::warnaStatus(JadwalPenanganan::STATUS_SELESAI));
        $this->assertSame('bg-red-100 text-red-700', JadwalPenanganan::warnaStatus(JadwalPenanganan::STATUS_DITUNDA));
        $this->assertSame('bg-gray-100 text-gray-700', JadwalPenanganan::warnaStatus('Lainnya'));
    }
}
