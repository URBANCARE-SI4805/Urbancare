<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Database\Seeders\StatusLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DaftarTugasPetugasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(StatusLaporanSeeder::class);
    }

    public function test_petugas_melihat_tugas_miliknya_dan_menu_sidebar_aktif_tanpa_label_segera(): void
    {
        $petugasA = User::factory()->petugas()->create();
        $petugasB = User::factory()->petugas()->create();

        $tugasA = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugasA->id_user,
            'judul' => 'Lampu Jalan Padam di Dago',
        ]);
        $tugasB = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugasB->id_user,
            'judul' => 'Saluran Air Tersumbat di Antapani',
        ]);

        $response = $this->actingAs($petugasA)->get(route('petugas.tugas.index'));

        $response->assertOk()
            ->assertSee('Tugas Saya')
            ->assertSee('href="'.route('petugas.tugas.index').'"', false)
            ->assertDontSee('Segera')
            ->assertSee($tugasA->judul)
            ->assertDontSee($tugasB->judul);
    }

    public function test_petugas_dapat_menyaring_berdasarkan_status_dan_pencarian_nomor_tiket(): void
    {
        $petugas = User::factory()->petugas()->create();

        $ditugaskan = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugas->id_user,
            'judul' => 'Trotoar Amblas Jalan Merdeka',
        ]);
        $selesai = Laporan::factory()->selesai()->create([
            'id_petugas' => $petugas->id_user,
            'judul' => 'Pohon Tumbang Taman Maluku',
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.index', ['status' => StatusLaporan::SELESAI]))
            ->assertOk()
            ->assertSee($selesai->judul)
            ->assertDontSee($ditugaskan->judul);

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.index', ['cari' => $ditugaskan->nomor_tiket]))
            ->assertOk()
            ->assertSee($ditugaskan->judul)
            ->assertDontSee($selesai->judul);
    }

    public function test_halaman_tugas_saya_hanya_dapat_diakses_petugas(): void
    {
        $this->get(route('petugas.tugas.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->warga()->create())
            ->get(route('petugas.tugas.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('petugas.tugas.index'))
            ->assertForbidden();
    }
}
