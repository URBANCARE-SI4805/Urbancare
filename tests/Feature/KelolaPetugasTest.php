<?php

namespace Tests\Feature;

use App\Models\InspeksiFasilitas;
use App\Models\JadwalPenanganan;
use App\Models\Laporan;
use App\Models\ProgresPenanganan;
use App\Models\RiwayatLaporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KelolaPetugasTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
    }

    private function dataPetugas(array $ubah = []): array
    {
        return [
            'name' => 'Dewi Lestari',
            'email' => 'dewi@urbancare.test',
            'no_hp' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            ...$ubah,
        ];
    }

    public function test_admin_melihat_dan_mencari_petugas_saja(): void
    {
        User::factory()->petugas()->create(['name' => 'Petugas Dicari']);
        User::factory()->petugas()->create(['name' => 'Petugas Lain']);
        User::factory()->warga()->create(['name' => 'Warga Dicari']);

        $this->actingAs($this->admin)->get(route('admin.petugas.index', ['cari' => 'Dicari']))
            ->assertOk()
            ->assertSee('Petugas Dicari')
            ->assertDontSee('Petugas Lain')
            ->assertDontSee('Warga Dicari');
    }

    public function test_admin_menambah_petugas_dan_role_dari_request_diabaikan(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.petugas.store'), $this->dataPetugas(['role' => 'admin']))
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHas('sukses');

        $petugas = User::where('email', 'dewi@urbancare.test')->firstOrFail();
        $this->assertTrue($petugas->isPetugas());
        $this->assertTrue(Hash::check('rahasia123', $petugas->password));
    }

    public function test_admin_mengubah_petugas_tanpa_mengganti_kata_sandi(): void
    {
        $petugas = User::factory()->petugas()->create();
        $sandiLama = $petugas->password;

        $this->actingAs($this->admin)
            ->put(route('admin.petugas.update', $petugas), $this->dataPetugas([
                'email' => $petugas->email,
                'password' => '',
                'password_confirmation' => '',
            ]))
            ->assertRedirect(route('admin.petugas.index'))
            ->assertSessionHasNoErrors();

        $petugas->refresh();
        $this->assertSame('Dewi Lestari', $petugas->name);
        $this->assertSame($sandiLama, $petugas->password);
    }

    public function test_validasi_mengikuti_batas_kolom_dengan_pesan_indonesia(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.petugas.store'), $this->dataPetugas([
                'name' => str_repeat('a', 101),
                'email' => $this->admin->email,
                'no_hp' => str_repeat('1', 21),
                'password_confirmation' => 'berbeda',
            ]))
            ->assertSessionHasErrors([
                'name' => 'Nama petugas maksimal 100 karakter.',
                'email' => 'Email sudah digunakan.',
                'no_hp' => 'Nomor HP harus terdiri dari 10 sampai 15 digit.',
                'password' => 'Konfirmasi kata sandi tidak cocok.',
            ]);
    }

    public function test_petugas_tanpa_data_terkait_bisa_dihapus(): void
    {
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($this->admin)->delete(route('admin.petugas.destroy', $petugas))
            ->assertSessionHas('sukses');

        $this->assertModelMissing($petugas);
    }

    public function test_petugas_dengan_data_terkait_tidak_bisa_dihapus(): void
    {
        $pembuatData = [
            fn (int $id) => Laporan::factory()->ditugaskan()->create(['id_petugas' => $id]),
            fn (int $id) => InspeksiFasilitas::factory()->create(['id_petugas' => $id]),
            fn (int $id) => JadwalPenanganan::factory()->create(['id_petugas' => $id]),
            fn (int $id) => ProgresPenanganan::factory()->create(['id_petugas' => $id]),
            fn (int $id) => RiwayatLaporan::factory()->create(['id_user' => $id]),
        ];

        foreach ($pembuatData as $buat) {
            $petugas = User::factory()->petugas()->create();
            $buat($petugas->id_user);

            $this->actingAs($this->admin)->delete(route('admin.petugas.destroy', $petugas))
                ->assertRedirect(route('admin.petugas.index'))
                ->assertSessionHas('gagal');

            $this->assertModelExists($petugas);
        }
    }

    public function test_akun_bukan_petugas_menghasilkan_404(): void
    {
        $warga = User::factory()->warga()->create();

        $this->actingAs($this->admin)->get(route('admin.petugas.edit', $warga))->assertNotFound();
        $this->actingAs($this->admin)->delete(route('admin.petugas.destroy', $warga))->assertNotFound();
        $this->assertModelExists($warga);
    }

    public function test_selain_admin_ditolak(): void
    {
        $this->get(route('admin.petugas.index'))->assertRedirect(route('login'));

        foreach ([User::factory()->warga()->create(), User::factory()->petugas()->create()] as $pengguna) {
            $this->actingAs($pengguna)->get(route('admin.petugas.index'))->assertForbidden();
            $this->actingAs($pengguna)->post(route('admin.petugas.store'), $this->dataPetugas())->assertForbidden();
        }
    }
}
