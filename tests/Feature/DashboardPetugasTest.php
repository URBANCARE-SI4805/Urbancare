<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\Prioritas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardPetugasTest extends TestCase
{
    use RefreshDatabase;

    public function test_angka_kartu_benar_untuk_petugas_login_dan_tidak_menghitung_petugas_lain(): void
    {
        $petugasA = User::factory()->petugas()->create(['name' => 'Petugas A']);
        $petugasB = User::factory()->petugas()->create(['name' => 'Petugas B']);

        // Petugas A: 2 ditugaskan, 1 diproses, 3 selesai
        Laporan::factory()->count(2)->ditugaskan()->create(['id_petugas' => $petugasA->id_user]);
        Laporan::factory()->diproses()->create(['id_petugas' => $petugasA->id_user]);
        Laporan::factory()->count(3)->selesai()->create(['id_petugas' => $petugasA->id_user]);

        // Status lain tidak ikut kartu ringkasan
        Laporan::factory()->diverifikasi()->create(['id_petugas' => $petugasA->id_user]);

        // Laporan milik petugas B tidak boleh ikut terhitung
        Laporan::factory()->count(4)->ditugaskan()->create(['id_petugas' => $petugasB->id_user]);
        Laporan::factory()->count(5)->diproses()->create(['id_petugas' => $petugasB->id_user]);
        Laporan::factory()->count(6)->selesai()->create(['id_petugas' => $petugasB->id_user]);

        $response = $this->actingAs($petugasA)->get(route('petugas.dashboard'));

        $response->assertOk()
            ->assertSee('Selamat datang, Petugas A');

        $kartuStatus = collect($response->viewData('kartuStatus'))->keyBy('label');
        $this->assertSame(2, $kartuStatus['Ditugaskan']['jumlah']);
        $this->assertSame(1, $kartuStatus['Diproses']['jumlah']);
        $this->assertSame(3, $kartuStatus['Selesai']['jumlah']);
    }

    public function test_daftar_tugas_aktif_hanya_milik_petugas_login_berstatus_aktif_dan_urut_prioritas(): void
    {
        $petugasA = User::factory()->petugas()->create();
        $petugasB = User::factory()->petugas()->create();

        $tinggi = Prioritas::factory()->create(['nama_prioritas' => 'Tinggi']);
        $sedang = Prioritas::factory()->create(['nama_prioritas' => 'Sedang']);
        $rendah = Prioritas::factory()->create(['nama_prioritas' => 'Rendah']);

        Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugasA->id_user,
            'id_prioritas' => $rendah->id_prioritas,
            'judul' => 'Tugas Rendah Lama',
            'created_at' => now()->subDays(5),
        ]);
        Laporan::factory()->diproses()->create([
            'id_petugas' => $petugasA->id_user,
            'id_prioritas' => $tinggi->id_prioritas,
            'judul' => 'Tugas Tinggi Baru',
            'created_at' => now()->subDay(),
        ]);
        Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugasA->id_user,
            'id_prioritas' => $tinggi->id_prioritas,
            'judul' => 'Tugas Tinggi Lama',
            'created_at' => now()->subDays(3),
        ]);
        Laporan::factory()->diproses()->create([
            'id_petugas' => $petugasA->id_user,
            'id_prioritas' => $sedang->id_prioritas,
            'judul' => 'Tugas Sedang',
            'created_at' => now()->subDays(2),
        ]);

        // Status non-aktif dan laporan petugas lain tidak boleh muncul di tabel Tugas Aktif
        Laporan::factory()->selesai()->create([
            'id_petugas' => $petugasA->id_user,
            'judul' => 'Tugas Sudah Selesai',
        ]);
        Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugasB->id_user,
            'judul' => 'Tugas Milik Petugas B',
        ]);

        $response = $this->actingAs($petugasA)->get(route('petugas.dashboard'));

        $response->assertOk()
            ->assertSee('Terakhir diperbarui')
            ->assertSeeInOrder([
                'Tugas Tinggi Lama',
                'Tugas Tinggi Baru',
                'Tugas Sedang',
                'Tugas Rendah Lama',
            ])
            ->assertDontSee('Tugas Milik Petugas B');

        // Laporan Selesai tidak masuk tabel Tugas Aktif (hanya di bagian Baru Diselesaikan)
        $judulTugasAktif = collect($response->viewData('tugasAktif'))->pluck('judul');
        $this->assertNotContains('Tugas Sudah Selesai', $judulTugasAktif);
        $this->assertContains('Tugas Sudah Selesai', collect($response->viewData('baruSelesai'))->pluck('judul'));
    }

    public function test_daftar_tugas_aktif_dibatasi_maksimal_sepuluh_baris(): void
    {
        $petugas = User::factory()->petugas()->create();
        $sedang = Prioritas::factory()->create(['nama_prioritas' => 'Sedang']);

        Laporan::factory()->count(12)->ditugaskan()->create([
            'id_petugas' => $petugas->id_user,
            'id_prioritas' => $sedang->id_prioritas,
        ]);

        $response = $this->actingAs($petugas)->get(route('petugas.dashboard'));

        $response->assertOk();
        $this->assertCount(10, $response->viewData('tugasAktif'));
    }

    public function test_petugas_tanpa_tugas_melihat_pesan_kosong(): void
    {
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada tugas aktif untuk Anda.');
    }

    public function test_judul_tugas_menjadi_tautan_hanya_jika_route_petugas_tugas_show_tersedia(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugas->id_user,
            'judul' => 'Perbaiki Drainase Jalan Melati',
        ]);

        if (! Route::has('petugas.tugas.show')) {
            // Sebelum route petugas.tugas.show ada -> teks biasa
            $this->actingAs($petugas)
                ->get(route('petugas.dashboard'))
                ->assertOk()
                ->assertSee('Perbaiki Drainase Jalan Melati')
                ->assertDontSee('/petugas/tugas/'.$laporan->id_laporan, false);

            // Setelah route petugas.tugas.show terdaftar -> menjadi tautan
            Route::middleware('web')
                ->get('/petugas/tugas/{laporan}', fn () => 'detail')
                ->name('petugas.tugas.show');
            Route::getRoutes()->refreshNameLookups();
        }

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('petugas.tugas.show', $laporan).'"', false);
    }

    public function test_halaman_tetap_ok_tanpa_model_jadwal_penanganan(): void
    {
        Schema::dropIfExists('jadwal_penanganan');

        $petugas = User::factory()->petugas()->create();

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertDontSee('Jadwal Terdekat');
    }

    public function test_admin_dan_warga_mendapat_403_dan_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('petugas.dashboard'))->assertRedirect(route('login'));

        foreach ([User::factory()->admin()->create(), User::factory()->warga()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('petugas.dashboard'))
                ->assertForbidden();
        }
    }
}
