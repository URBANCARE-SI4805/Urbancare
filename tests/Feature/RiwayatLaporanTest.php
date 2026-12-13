<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\Prioritas;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\UnitPenanganan;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StatusLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RiwayatLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_riwayat_aktivitas_hanya_bisa_diakses_admin(): void
    {
        $laporan = Laporan::factory()->create();
        $warga = User::factory()->warga()->create();
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();

        $this->get(route('admin.riwayat.index'))->assertRedirect(route('login'));
        $this->actingAs($warga)->get(route('admin.riwayat.index'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.riwayat.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.riwayat.show', $laporan))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.riwayat.index'))
            ->assertOk()
            ->assertSee('Riwayat Aktivitas Sistem');
    }

    public function test_warga_membuat_laporan_baru_otomatis_mencatat_riwayat_menunggu_verifikasi(): void
    {
        Storage::fake('public');
        $this->seed(StatusLaporanSeeder::class);

        $warga = User::factory()->warga()->create();
        $kecamatan = Wilayah::factory()->create();
        $kelurahan = Wilayah::factory()->kelurahan($kecamatan)->create();
        $kategori = KategoriMasalah::factory()->create();

        $fotoPng = UploadedFile::fake()->createWithContent(
            'drainase.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==')
        );

        $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => 'Drainase depan pasar tersumbat',
            'id_kategori' => $kategori->id_kategori,
            'id_kecamatan' => $kecamatan->id_wilayah,
            'id_wilayah' => $kelurahan->id_wilayah,
            'deskripsi' => 'Saluran air di depan pasar tersumbat sehingga meluap saat hujan deras.',
            'alamat_lokasi' => 'Jl. Pasar Baru No. 12',
            'foto' => [$fotoPng],
        ])->assertRedirect(route('warga.laporan.index'));

        $laporan = Laporan::firstOrFail();

        $this->assertDatabaseHas('riwayat_laporan', [
            'id_laporan' => $laporan->id_laporan,
            'id_user' => $warga->id_user,
            'id_status' => StatusLaporan::MENUNGGU_VERIFIKASI,
        ]);
    }

    public function test_verifikasi_penolakan_dan_penugasan_admin_otomatis_mencatat_riwayat(): void
    {
        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas()->create(['name' => 'Andi Lapangan']);
        $prioritas = Prioritas::factory()->create();
        $laporanValid = Laporan::factory()->menungguVerifikasi()->create();
        $unit = UnitPenanganan::factory()->create(['id_kategori' => $laporanValid->id_kategori]);
        $laporanDitolak = Laporan::factory()->menungguVerifikasi()->create();

        $this->actingAs($admin)->post(route('admin.verifikasi.terima', $laporanValid), [
            'id_kategori' => $laporanValid->id_kategori,
            'id_prioritas' => $prioritas->id_prioritas,
            'id_unit' => $unit->id_unit,
        ])->assertRedirect(route('admin.verifikasi.index'));

        $this->actingAs($admin)->post(route('admin.penugasan.simpan', $laporanValid), [
            'id_petugas' => $petugas->id_user,
        ])->assertRedirect(route('admin.penugasan.index'));

        $this->actingAs($admin)->post(route('admin.verifikasi.tolak', $laporanDitolak), [
            'alasan_penolakan' => 'Laporan duplikat dengan tiket sebelumnya.',
        ])->assertRedirect(route('admin.verifikasi.index'));

        $this->assertDatabaseHas('riwayat_laporan', [
            'id_laporan' => $laporanValid->id_laporan,
            'id_user' => $admin->id_user,
            'id_status' => StatusLaporan::DIVERIFIKASI,
        ]);
        $this->assertDatabaseHas('riwayat_laporan', [
            'id_laporan' => $laporanValid->id_laporan,
            'id_user' => $admin->id_user,
            'id_status' => StatusLaporan::DITUGASKAN,
        ]);
        $this->assertDatabaseHas('riwayat_laporan', [
            'id_laporan' => $laporanDitolak->id_laporan,
            'id_status' => StatusLaporan::DITOLAK,
            'catatan' => 'Laporan duplikat dengan tiket sebelumnya.',
        ]);
    }

    public function test_admin_dapat_mencari_tiket_dan_memfilter_riwayat_berdasarkan_status_peran_dan_tanggal(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Pengawas']);
        $petugas = User::factory()->petugas()->create(['name' => 'Budi Teknisi']);

        $laporanA = Laporan::factory()->diverifikasi()->create(['judul' => 'Lampu Jalan Padam Total']);
        $laporanB = Laporan::factory()->diproses()->create(['judul' => 'Trotoar Rusak Berat']);

        $riwayatA = RiwayatLaporan::factory()->create([
            'id_laporan' => $laporanA->id_laporan,
            'id_user' => $admin->id_user,
            'id_status' => StatusLaporan::DIVERIFIKASI,
            'catatan' => 'Diverifikasi pada hari pertama',
        ]);
        $riwayatA->forceFill([
            'created_at' => Carbon::create(2026, 12, 1, 9, 0, 0),
            'updated_at' => Carbon::create(2026, 12, 1, 9, 0, 0),
        ])->saveQuietly();

        $riwayatB = RiwayatLaporan::factory()->diproses()->create([
            'id_laporan' => $laporanB->id_laporan,
            'id_user' => $petugas->id_user,
            'catatan' => 'Sedang perbaikan beton trotoar',
        ]);
        $riwayatB->forceFill([
            'created_at' => Carbon::create(2026, 12, 10, 14, 0, 0),
            'updated_at' => Carbon::create(2026, 12, 10, 14, 0, 0),
        ])->saveQuietly();

        $this->actingAs($admin)
            ->get(route('admin.riwayat.index', ['cari' => $laporanA->nomor_tiket]))
            ->assertOk()
            ->assertSee('Lampu Jalan Padam Total')
            ->assertDontSee('Trotoar Rusak Berat');

        $this->actingAs($admin)
            ->get(route('admin.riwayat.index', [
                'status' => StatusLaporan::DIPROSES,
                'peran' => User::ROLE_PETUGAS,
                'tanggal_mulai' => '2026-12-09',
                'tanggal_selesai' => '2026-12-11',
            ]))
            ->assertOk()
            ->assertSee('Trotoar Rusak Berat')
            ->assertSee('Budi Teknisi')
            ->assertDontSee('Lampu Jalan Padam Total');
    }

    public function test_admin_dapat_melihat_timeline_riwayat_satu_laporan(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Verifikator']);
        $laporan = Laporan::factory()->ditugaskan()->create(['judul' => 'Halte Kota Atap Bocor']);

        RiwayatLaporan::factory()->create([
            'id_laporan' => $laporan->id_laporan,
            'id_user' => $admin->id_user,
            'id_status' => StatusLaporan::DIVERIFIKASI,
            'catatan' => 'Verifikasi awal selesai',
        ]);
        RiwayatLaporan::factory()->ditugaskan()->create([
            'id_laporan' => $laporan->id_laporan,
            'id_user' => $admin->id_user,
            'catatan' => 'Penugasan dikirim ke tim lapangan',
        ]);

        $this->actingAs($admin)->get(route('admin.riwayat.show', $laporan))
            ->assertOk()
            ->assertSee('Timeline Riwayat Laporan')
            ->assertSee('Halte Kota Atap Bocor')
            ->assertSee('Verifikasi awal selesai')
            ->assertSee('Penugasan dikirim ke tim lapangan');
    }

    public function test_database_seeder_mengisi_riwayat_tanpa_mengubah_jumlah_laporan_contoh(): void
    {
        $this->seed(DatabaseSeeder::class);
        $jumlahRiwayatAwal = RiwayatLaporan::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Laporan::count());
        $this->assertGreaterThan(0, $jumlahRiwayatAwal);
        $this->assertSame($jumlahRiwayatAwal, RiwayatLaporan::count());
    }
}
