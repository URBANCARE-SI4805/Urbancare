<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RekapLaporanAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_rekap_dan_ekspor_csv_hanya_dapat_diakses_admin(): void
    {
        $laporan = Laporan::factory()->create();
        $warga = User::factory()->warga()->create();
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();

        $this->get(route('admin.laporan.index'))->assertRedirect(route('login'));
        $this->get(route('admin.laporan.ekspor'))->assertRedirect(route('login'));

        $this->actingAs($warga)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.laporan.ekspor'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.laporan.index'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.laporan.ekspor'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.laporan.show', $laporan))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Rekap &amp; Semua Laporan', false);
    }

    public function test_admin_dapat_menyaring_rekap_berdasarkan_periode_status_kategori_dan_wilayah(): void
    {
        $admin = User::factory()->admin()->create();
        $kecA = Wilayah::factory()->create(['nama_wilayah' => 'Coblong']);
        $kelA = Wilayah::factory()->kelurahan($kecA)->create(['nama_wilayah' => 'Dago']);
        $kecB = Wilayah::factory()->create(['nama_wilayah' => 'Sukajadi']);
        $kelB = Wilayah::factory()->kelurahan($kecB)->create(['nama_wilayah' => 'Pasteur']);

        $katJalan = KategoriMasalah::factory()->create(['nama_kategori' => 'Jalan Rusak']);
        $katLampu = KategoriMasalah::factory()->create(['nama_kategori' => 'Lampu Mati']);

        $laporanCocok = Laporan::factory()->selesai()->create([
            'judul' => 'Aspal Berlubang Dago',
            'id_kategori' => $katJalan->id_kategori,
            'id_wilayah' => $kelA->id_wilayah,
        ]);
        $laporanCocok->forceFill([
            'created_at' => Carbon::create(2026, 12, 10, 9, 0, 0),
            'updated_at' => Carbon::create(2026, 12, 10, 9, 0, 0),
        ])->saveQuietly();

        $laporanLain = Laporan::factory()->menungguVerifikasi()->create([
            'judul' => 'Lampu Padam Pasteur',
            'id_kategori' => $katLampu->id_kategori,
            'id_wilayah' => $kelB->id_wilayah,
        ]);
        $laporanLain->forceFill([
            'created_at' => Carbon::create(2026, 11, 20, 9, 0, 0),
            'updated_at' => Carbon::create(2026, 11, 20, 9, 0, 0),
        ])->saveQuietly();

        $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'status' => StatusLaporan::SELESAI,
                'kategori' => $katJalan->id_kategori,
                'kecamatan' => $kecA->id_wilayah,
                'kelurahan' => $kelA->id_wilayah,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-15',
            ]))
            ->assertOk()
            ->assertSee('Aspal Berlubang Dago')
            ->assertDontSee('Lampu Padam Pasteur');
    }

    public function test_admin_dapat_mengekspor_rekap_csv_sesuai_filter_aktif(): void
    {
        $admin = User::factory()->admin()->create();
        $laporanSelesai = Laporan::factory()->selesai()->create(['judul' => 'Trotoar Rapi Kembali']);
        Laporan::factory()->ditolak()->create(['judul' => 'Laporan Tidak Valid']);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.ekspor', ['status' => StatusLaporan::SELESAI]));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('.csv', (string) $response->headers->get('content-disposition'));

        $isiCsv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isiCsv);
        $this->assertStringContainsString('Nomor Tiket', $isiCsv);
        $this->assertStringContainsString($laporanSelesai->nomor_tiket, $isiCsv);
        $this->assertStringContainsString('Trotoar Rapi Kembali', $isiCsv);
        $this->assertStringNotContainsString('Laporan Tidak Valid', $isiCsv);
    }

    public function test_admin_dapat_membuka_halaman_detail_laporan(): void
    {
        $admin = User::factory()->admin()->create();
        $laporan = Laporan::factory()->diverifikasi()->create([
            'judul' => 'Halte Kota Perlu Perbaikan Atap',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.laporan.show', $laporan))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket)
            ->assertSee('Halte Kota Perlu Perbaikan Atap');
    }
}
