<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Prioritas;
use App\Models\UnitPenanganan;
use App\Models\User;
use App\Models\Wilayah;
use App\Services\ProgresPenangananService;
use App\Services\StatusLaporanService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\StatusLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1X1_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_tamu_diarahkan_ke_login_dan_semua_role_dapat_membuka_halaman_notifikasi(): void
    {
        $this->get(route('notifikasi.index'))->assertRedirect(route('login'));

        foreach ([User::factory()->warga()->create(), User::factory()->admin()->create(), User::factory()->petugas()->create()] as $user) {
            $this->actingAs($user)->get(route('notifikasi.index'))
                ->assertOk()
                ->assertSee('Notifikasi');
        }
    }

    public function test_warga_membuat_laporan_baru_otomatis_mengirim_notifikasi_ke_admin(): void
    {
        Storage::fake('public');
        $this->seed(StatusLaporanSeeder::class);

        $admin = User::factory()->admin()->create();
        $warga = User::factory()->warga()->create(['name' => 'Budi Pelapor']);
        $kecamatan = Wilayah::factory()->create();
        $kelurahan = Wilayah::factory()->kelurahan($kecamatan)->create();
        $kategori = KategoriMasalah::factory()->create();
        $foto = UploadedFile::fake()->createWithContent('jalan.png', base64_decode(self::PNG_1X1_BASE64));

        $this->actingAs($warga)->post(route('warga.laporan.store'), [
            'judul' => 'Jalan amblas di simpang tiga',
            'id_kategori' => $kategori->id_kategori,
            'id_kecamatan' => $kecamatan->id_wilayah,
            'id_wilayah' => $kelurahan->id_wilayah,
            'deskripsi' => 'Aspal jalan amblas cukup dalam dan berbahaya bagi pengendara motor.',
            'alamat_lokasi' => 'Jl. Simpang Tiga No. 5',
            'foto' => [$foto],
        ])->assertRedirect(route('warga.laporan.index'));

        $laporan = Laporan::firstOrFail();

        $this->assertDatabaseHas('notifikasi', [
            'id_user' => $admin->id_user,
            'id_laporan' => $laporan->id_laporan,
            'tipe' => Notifikasi::TIPE_LAPORAN_BARU,
            'is_dibaca' => false,
        ]);
    }

    public function test_transisi_status_laporan_otomatis_mengirim_notifikasi_ke_warga_dan_petugas(): void
    {
        $statusService = app(StatusLaporanService::class);
        $progresService = app(ProgresPenangananService::class);

        $admin = User::factory()->admin()->create();
        $petugas = User::factory()->petugas()->create(['name' => 'Andi Lapangan']);
        $laporan = Laporan::factory()->menungguVerifikasi()->create();
        $prioritas = Prioritas::factory()->create();
        $unit = UnitPenanganan::factory()->create(['id_kategori' => $laporan->id_kategori]);

        $statusService->verifikasi($laporan, $admin, $laporan->id_kategori, $prioritas->id_prioritas, $unit->id_unit);
        $statusService->tugaskan($laporan->refresh(), $admin, $petugas);
        $progresService->simpanProgres($laporan->refresh(), $petugas, 'Mulai perbaikan');
        $progresService->selesaikan($laporan->refresh(), $petugas, 'Selesai diperbaiki', 'Sudah mulus');

        // Warga menerima 4 notifikasi: Diverifikasi, Ditugaskan, Diproses, Selesai
        $this->assertSame(4, $laporan->pelapor->notifikasi()->count());
        $this->assertDatabaseHas('notifikasi', [
            'id_user' => $laporan->id_pelapor,
            'id_laporan' => $laporan->id_laporan,
            'tipe' => Notifikasi::TIPE_LAPORAN_SELESAI,
        ]);

        // Petugas menerima 1 notifikasi penugasan
        $this->assertDatabaseHas('notifikasi', [
            'id_user' => $petugas->id_user,
            'id_laporan' => $laporan->id_laporan,
            'tipe' => Notifikasi::TIPE_PENUGASAN,
        ]);

        // Skenario penolakan menyertakan alasan
        $laporanDitolak = Laporan::factory()->menungguVerifikasi()->create();
        $statusService->tolak($laporanDitolak, $admin, 'Foto bukti tidak jelas.');

        $notifTolak = Notifikasi::where('id_user', $laporanDitolak->id_pelapor)
            ->where('id_laporan', $laporanDitolak->id_laporan)
            ->firstOrFail();

        $this->assertSame(Notifikasi::TIPE_LAPORAN_DITOLAK, $notifTolak->tipe);
        $this->assertStringContainsString('Foto bukti tidak jelas.', $notifTolak->pesan);
    }

    public function test_pengguna_dapat_menandai_dibaca_buka_tujuan_tandai_semua_dan_hapus(): void
    {
        $warga = User::factory()->warga()->create();
        $laporan = Laporan::factory()->create(['id_pelapor' => $warga->id_user]);

        $notif1 = Notifikasi::factory()->belumDibaca()->create([
            'id_user' => $warga->id_user,
            'id_laporan' => $laporan->id_laporan,
            'url_tujuan' => '/warga/laporan/'.$laporan->id_laporan,
        ]);
        $notif2 = Notifikasi::factory()->belumDibaca()->create(['id_user' => $warga->id_user]);
        $notif3 = Notifikasi::factory()->belumDibaca()->create(['id_user' => $warga->id_user]);

        $this->actingAs($warga)
            ->patch(route('notifikasi.baca', ['notifikasi' => $notif1, 'buka' => 1]))
            ->assertRedirect('/warga/laporan/'.$laporan->id_laporan);

        $this->assertTrue($notif1->fresh()->is_dibaca);
        $this->assertSame(2, $warga->notifikasiBelumDibaca()->count());

        $this->actingAs($warga)
            ->post(route('notifikasi.baca-semua'))
            ->assertRedirect(route('notifikasi.index'));

        $this->assertSame(0, $warga->notifikasiBelumDibaca()->count());
        $this->assertTrue($notif2->fresh()->is_dibaca);
        $this->assertTrue($notif3->fresh()->is_dibaca);

        $this->actingAs($warga)
            ->delete(route('notifikasi.destroy', $notif3))
            ->assertRedirect(route('notifikasi.index'));

        $this->assertDatabaseMissing('notifikasi', ['id_notifikasi' => $notif3->id_notifikasi]);
    }

    public function test_pengguna_lain_mendapat_403_untuk_notifikasi_bukan_miliknya(): void
    {
        $wargaA = User::factory()->warga()->create();
        $wargaB = User::factory()->warga()->create();
        $notifA = Notifikasi::factory()->belumDibaca()->create(['id_user' => $wargaA->id_user]);

        $this->actingAs($wargaB)->patch(route('notifikasi.baca', $notifA))->assertForbidden();
        $this->actingAs($wargaB)->delete(route('notifikasi.destroy', $notifA))->assertForbidden();
    }

    public function test_filter_notifikasi_dan_idempotensi_seeder(): void
    {
        $warga = User::factory()->warga()->create();
        Notifikasi::factory()->belumDibaca()->create([
            'id_user' => $warga->id_user,
            'judul' => 'Notif Penting Belum Dibaca',
            'tipe' => Notifikasi::TIPE_LAPORAN_SELESAI,
        ]);
        Notifikasi::factory()->sudahDibaca()->create([
            'id_user' => $warga->id_user,
            'judul' => 'Notif Lama Sudah Dibaca',
            'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
        ]);

        $this->actingAs($warga)
            ->get(route('notifikasi.index', [
                'status_baca' => 'belum_dibaca',
                'tipe' => Notifikasi::TIPE_LAPORAN_SELESAI,
            ]))
            ->assertOk()
            ->assertSee('Notif Penting Belum Dibaca')
            ->assertDontSee('Notif Lama Sudah Dibaca');

        $this->seed(DatabaseSeeder::class);
        $jumlahNotif = Notifikasi::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Laporan::count());
        $this->assertGreaterThan(0, $jumlahNotif);
        $this->assertSame($jumlahNotif, Notifikasi::count());
    }
}
