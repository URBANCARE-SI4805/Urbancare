<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_melihat_dashboard_dengan_sidebar_dan_label_segera(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Uji']);

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Selamat datang, Admin Uji')
            ->assertSee('Statistik Laporan Warga')
            ->assertSee('Dashboard')
            ->assertSee('Verifikasi Laporan')
            ->assertSee('Semua Laporan')
            ->assertSee('Kategori Masalah')
            ->assertSee('Riwayat Aktivitas')
            ->assertSee('Notifikasi');
    }

    public function test_menu_menjadi_link_otomatis_jika_route_ada(): void
    {
        // Ambil satu menu admin yang route-nya belum terdaftar, supaya test tidak
        // bergantung pada nama route tetap dan tidak pecah saat fitur baru selesai.
        $butir = collect(config('menu.admin', []))
            ->first(fn ($item) => ! Route::has($item['route']));

        if ($butir === null) {
            $this->markTestSkipped('Semua route menu admin sudah terdaftar.');
        }

        $admin = User::factory()->admin()->create();
        $urlUji = '/uji-menu/'.str_replace('.', '-', $butir['route']);

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertDontSee('href="'.url($urlUji).'"', false);

        Route::middleware('web')->get($urlUji, fn () => 'ok')->name($butir['route']);
        Route::getRoutes()->refreshNameLookups();

        $this->actingAs($admin)->get('/admin/dashboard')
            ->assertSee('href="'.url($urlUji).'"', false);
    }

    public function test_petugas_membuka_dashboard_petugas(): void
    {
        $petugas = User::factory()->petugas()->create(['name' => 'Petugas Uji']);

        $this->actingAs($petugas)->get('/petugas/dashboard')
            ->assertOk()
            ->assertSee('Selamat datang, Petugas Uji')
            ->assertSee('Tugas Saya');
    }

    public function test_warga_tidak_boleh_membuka_dashboard_admin_dan_petugas(): void
    {
        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($warga)->get('/petugas/dashboard')->assertForbidden();
    }

    public function test_admin_dan_petugas_saling_tidak_boleh_masuk(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/petugas/dashboard')->assertForbidden();
        $this->actingAs(User::factory()->petugas()->create())->get('/admin/dashboard')->assertForbidden();
    }
}
