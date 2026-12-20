<?php

namespace Tests\Feature;

use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\UnitPenanganan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaKategoriTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_bisa_melihat_daftar_dan_mencari(): void
    {
        KategoriMasalah::factory()->create(['nama_kategori' => 'Jalan Rusak']);
        KategoriMasalah::factory()->create(['nama_kategori' => 'Taman Kotor']);

        $this->actingAs($this->admin())->get(route('admin.kategori.index'))
            ->assertOk()->assertSee('Jalan Rusak')->assertSee('Taman Kotor');

        $this->actingAs($this->admin())->get(route('admin.kategori.index', ['cari' => 'Taman']))
            ->assertOk()->assertSee('Taman Kotor')->assertDontSee('Jalan Rusak');
    }

    public function test_admin_bisa_menambah_kategori(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.kategori.store'), ['nama_kategori' => 'Banjir', 'deskripsi' => 'Genangan air'])
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('kategori_masalah', ['nama_kategori' => 'Banjir']);
    }

    public function test_admin_bisa_mengubah_kategori_dengan_nama_sendiri(): void
    {
        $kategori = KategoriMasalah::factory()->create(['nama_kategori' => 'Lama']);

        $this->actingAs($this->admin())
            ->put(route('admin.kategori.update', $kategori), ['nama_kategori' => 'Lama', 'deskripsi' => 'Baru'])
            ->assertRedirect(route('admin.kategori.index'));

        $this->actingAs($this->admin())
            ->put(route('admin.kategori.update', $kategori), ['nama_kategori' => 'Baru', 'deskripsi' => null])
            ->assertRedirect(route('admin.kategori.index'));

        $this->assertDatabaseHas('kategori_masalah', ['id_kategori' => $kategori->id_kategori, 'nama_kategori' => 'Baru']);
    }

    public function test_admin_bisa_menghapus_kategori(): void
    {
        $kategori = KategoriMasalah::factory()->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.kategori.destroy', $kategori))
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('kategori_masalah', ['id_kategori' => $kategori->id_kategori]);
    }

    public function test_nama_kosong_ditolak_dengan_pesan_indonesia(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.kategori.store'), ['nama_kategori' => ''])
            ->assertSessionHasErrors(['nama_kategori' => 'Nama kategori wajib diisi.']);
    }

    public function test_nama_duplikat_ditolak_dengan_pesan_indonesia(): void
    {
        KategoriMasalah::factory()->create(['nama_kategori' => 'Jalan Rusak']);

        $this->actingAs($this->admin())
            ->post(route('admin.kategori.store'), ['nama_kategori' => 'Jalan Rusak'])
            ->assertSessionHasErrors(['nama_kategori' => 'Nama kategori sudah digunakan.']);
    }

    public function test_deskripsi_terlalu_panjang_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.kategori.store'), ['nama_kategori' => 'X', 'deskripsi' => str_repeat('a', 501)])
            ->assertSessionHasErrors(['deskripsi' => 'Deskripsi maksimal 500 karakter.']);
    }

    public function test_kategori_yang_masih_dipakai_laporan_dan_unit_tidak_bisa_dihapus(): void
    {
        $kategori = KategoriMasalah::factory()->create();
        Laporan::factory()->count(2)->create(['id_kategori' => $kategori->id_kategori]);
        UnitPenanganan::factory()->create(['id_kategori' => $kategori->id_kategori]);

        $this->actingAs($this->admin())
            ->delete(route('admin.kategori.destroy', $kategori))
            ->assertRedirect(route('admin.kategori.index'))
            ->assertSessionHas('gagal', 'Kategori tidak dapat dihapus karena masih digunakan oleh 2 laporan dan 1 unit penanganan.');

        $this->assertDatabaseHas('kategori_masalah', ['id_kategori' => $kategori->id_kategori]);
        $this->assertSame(1, UnitPenanganan::where('id_kategori', $kategori->id_kategori)->count());
    }

    public function test_kategori_yang_hanya_dipakai_unit_penanganan_juga_tidak_bisa_dihapus(): void
    {
        $kategori = KategoriMasalah::factory()->create();
        UnitPenanganan::factory()->create(['id_kategori' => $kategori->id_kategori]);

        $this->actingAs($this->admin())
            ->delete(route('admin.kategori.destroy', $kategori))
            ->assertSessionHas('gagal', 'Kategori tidak dapat dihapus karena masih digunakan oleh 0 laporan dan 1 unit penanganan.');

        $this->assertDatabaseHas('kategori_masalah', ['id_kategori' => $kategori->id_kategori]);
    }

    public function test_pesan_gagal_hapus_kategori_tampil_di_halaman_daftar(): void
    {
        $kategori = KategoriMasalah::factory()->create();
        Laporan::factory()->create(['id_kategori' => $kategori->id_kategori]);

        $this->actingAs($this->admin())
            ->followingRedirects()
            ->delete(route('admin.kategori.destroy', $kategori))
            ->assertOk()
            ->assertSee('Kategori tidak dapat dihapus karena masih digunakan oleh 1 laporan dan 0 unit penanganan.');
    }

    public function test_warga_dan_petugas_mendapat_403(): void
    {
        foreach ([User::factory()->warga()->create(), User::factory()->petugas()->create()] as $pengguna) {
            $this->actingAs($pengguna)->get('/admin/kategori')->assertForbidden();
        }
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/admin/kategori')->assertRedirect(route('login'));
    }
}
