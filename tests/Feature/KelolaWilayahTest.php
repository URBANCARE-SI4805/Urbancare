<?php

namespace Tests\Feature;

use App\Models\FasilitasKota;
use App\Models\Laporan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelolaWilayahTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_melihat_daftar_kecamatan_dengan_kelurahan_dan_pencarian(): void
    {
        $coblong = Wilayah::factory()->create(['nama_wilayah' => 'Coblong']);
        Wilayah::factory()->kelurahan($coblong)->create(['nama_wilayah' => 'Dago']);
        Wilayah::factory()->create(['nama_wilayah' => 'Sukajadi']);

        $this->actingAs($this->admin())->get(route('admin.wilayah.index'))
            ->assertOk()->assertSee('Coblong')->assertSee('Dago')->assertSee('1 kelurahan')->assertSee('Sukajadi');

        $this->actingAs($this->admin())->get(route('admin.wilayah.index', ['cari' => 'Dago']))
            ->assertOk()->assertSee('Coblong')->assertSee('Dago')->assertDontSee('Sukajadi');
    }

    public function test_form_tambah_memilih_induk_dari_query(): void
    {
        $kecamatan = Wilayah::factory()->create(['nama_wilayah' => 'Coblong']);

        $this->actingAs($this->admin())->get(route('admin.wilayah.create', ['induk' => $kecamatan->id_wilayah]))
            ->assertOk()
            ->assertSee('<option value="kelurahan" selected>', false)
            ->assertSee('<option value="'.$kecamatan->id_wilayah.'" selected>', false);
    }

    public function test_admin_bisa_menambah_kecamatan(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.wilayah.store'), ['nama_wilayah' => 'Coblong', 'tingkat' => 'kecamatan', 'id_induk' => 99])
            ->assertRedirect(route('admin.wilayah.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('wilayah', ['nama_wilayah' => 'Coblong', 'tingkat' => 'kecamatan', 'id_induk' => null]);
    }

    public function test_admin_bisa_menambah_kelurahan_di_bawah_kecamatan(): void
    {
        $kecamatan = Wilayah::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.wilayah.store'), [
                'nama_wilayah' => 'Dago', 'tingkat' => 'kelurahan', 'id_induk' => $kecamatan->id_wilayah,
            ])
            ->assertRedirect(route('admin.wilayah.index'));

        $this->assertDatabaseHas('wilayah', ['nama_wilayah' => 'Dago', 'id_induk' => $kecamatan->id_wilayah]);
    }

    public function test_admin_bisa_mengubah_wilayah(): void
    {
        $kecamatan = Wilayah::factory()->create(['nama_wilayah' => 'Lama']);

        $this->actingAs($this->admin())
            ->put(route('admin.wilayah.update', $kecamatan), ['nama_wilayah' => 'Baru', 'tingkat' => 'kecamatan'])
            ->assertRedirect(route('admin.wilayah.index'));

        $this->assertDatabaseHas('wilayah', ['id_wilayah' => $kecamatan->id_wilayah, 'nama_wilayah' => 'Baru']);
    }

    public function test_admin_bisa_menghapus_wilayah_tanpa_anak(): void
    {
        $kelurahan = Wilayah::factory()->kelurahan()->create();

        $this->actingAs($this->admin())
            ->delete(route('admin.wilayah.destroy', $kelurahan))
            ->assertRedirect(route('admin.wilayah.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('wilayah', ['id_wilayah' => $kelurahan->id_wilayah]);
    }

    public function test_kelurahan_tanpa_induk_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.wilayah.store'), ['nama_wilayah' => 'Dago', 'tingkat' => 'kelurahan'])
            ->assertSessionHasErrors(['id_induk' => 'Kecamatan induk wajib dipilih untuk kelurahan.']);
    }

    public function test_kelurahan_dengan_induk_berupa_kelurahan_ditolak(): void
    {
        $kelurahan = Wilayah::factory()->kelurahan()->create();

        $this->actingAs($this->admin())
            ->post(route('admin.wilayah.store'), [
                'nama_wilayah' => 'Baru', 'tingkat' => 'kelurahan', 'id_induk' => $kelurahan->id_wilayah,
            ])
            ->assertSessionHasErrors('id_induk');
    }

    public function test_tingkat_tidak_valid_ditolak(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.wilayah.store'), ['nama_wilayah' => 'X', 'tingkat' => 'provinsi'])
            ->assertSessionHasErrors(['tingkat' => 'Tingkat wilayah harus kecamatan atau kelurahan.']);
    }

    public function test_nama_kecamatan_duplikat_ditolak(): void
    {
        Wilayah::factory()->create(['nama_wilayah' => 'Coblong']);

        $this->actingAs($this->admin())
            ->post(route('admin.wilayah.store'), ['nama_wilayah' => 'Coblong', 'tingkat' => 'kecamatan'])
            ->assertSessionHasErrors(['nama_wilayah' => 'Nama kecamatan sudah digunakan.']);
    }

    public function test_nama_kelurahan_duplikat_dalam_induk_sama_ditolak_tetapi_beda_induk_diterima(): void
    {
        $a = Wilayah::factory()->create();
        $b = Wilayah::factory()->create();
        Wilayah::factory()->kelurahan($a)->create(['nama_wilayah' => 'Dago']);

        $this->actingAs($this->admin())
            ->post(route('admin.wilayah.store'), ['nama_wilayah' => 'Dago', 'tingkat' => 'kelurahan', 'id_induk' => $a->id_wilayah])
            ->assertSessionHasErrors(['nama_wilayah' => 'Nama kelurahan sudah digunakan di kecamatan ini.']);

        $this->actingAs($this->admin())
            ->post(route('admin.wilayah.store'), ['nama_wilayah' => 'Dago', 'tingkat' => 'kelurahan', 'id_induk' => $b->id_wilayah])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('wilayah', ['nama_wilayah' => 'Dago', 'id_induk' => $b->id_wilayah]);
    }

    public function test_kecamatan_dengan_kelurahan_tidak_bisa_dihapus(): void
    {
        $kelurahan = Wilayah::factory()->kelurahan()->create();
        $kecamatan = $kelurahan->induk;

        $this->actingAs($this->admin())
            ->delete(route('admin.wilayah.destroy', $kecamatan))
            ->assertRedirect(route('admin.wilayah.index'))
            ->assertSessionHas('gagal', 'Hapus atau pindahkan dulu 1 kelurahan di kecamatan ini.');

        $this->assertDatabaseHas('wilayah', ['id_wilayah' => $kecamatan->id_wilayah]);
    }

    public function test_kecamatan_dengan_kelurahan_tidak_bisa_diubah_menjadi_kelurahan(): void
    {
        $kelurahan = Wilayah::factory()->kelurahan()->create();
        $kecamatan = $kelurahan->induk;
        $lain = Wilayah::factory()->create();

        $this->actingAs($this->admin())
            ->put(route('admin.wilayah.update', $kecamatan), [
                'nama_wilayah' => $kecamatan->nama_wilayah, 'tingkat' => 'kelurahan', 'id_induk' => $lain->id_wilayah,
            ])
            ->assertSessionHasErrors(['tingkat' => 'Kecamatan yang masih memiliki kelurahan tidak dapat diubah menjadi kelurahan.']);

        $this->assertDatabaseHas('wilayah', ['id_wilayah' => $kecamatan->id_wilayah, 'tingkat' => 'kecamatan']);
    }

    public function test_kelurahan_yang_masih_dipakai_laporan_dan_fasilitas_tidak_bisa_dihapus(): void
    {
        $kelurahan = Wilayah::factory()->kelurahan()->create();
        Laporan::factory()->create(['id_wilayah' => $kelurahan->id_wilayah]);
        FasilitasKota::factory()->count(2)->create(['id_wilayah' => $kelurahan->id_wilayah]);

        $this->actingAs($this->admin())
            ->delete(route('admin.wilayah.destroy', $kelurahan))
            ->assertRedirect(route('admin.wilayah.index'))
            ->assertSessionHas('gagal', 'Wilayah tidak dapat dihapus karena masih digunakan oleh 1 laporan dan 2 fasilitas kota.');

        $this->assertDatabaseHas('wilayah', ['id_wilayah' => $kelurahan->id_wilayah]);
    }

    public function test_kecamatan_tanpa_kelurahan_yang_dipakai_fasilitas_tidak_bisa_dihapus(): void
    {
        $kecamatan = Wilayah::factory()->create();
        FasilitasKota::factory()->create(['id_wilayah' => $kecamatan->id_wilayah]);

        $this->actingAs($this->admin())
            ->delete(route('admin.wilayah.destroy', $kecamatan))
            ->assertSessionHas('gagal', 'Wilayah tidak dapat dihapus karena masih digunakan oleh 0 laporan dan 1 fasilitas kota.');

        $this->assertDatabaseHas('wilayah', ['id_wilayah' => $kecamatan->id_wilayah]);
    }

    public function test_pesan_gagal_hapus_wilayah_tampil_di_halaman_daftar(): void
    {
        $kelurahan = Wilayah::factory()->kelurahan()->create();
        Laporan::factory()->create(['id_wilayah' => $kelurahan->id_wilayah]);

        $this->actingAs($this->admin())
            ->followingRedirects()
            ->delete(route('admin.wilayah.destroy', $kelurahan))
            ->assertOk()
            ->assertSee('Wilayah tidak dapat dihapus karena masih digunakan oleh 1 laporan dan 0 fasilitas kota.');
    }

    public function test_non_admin_mendapat_403_dan_tamu_diarahkan_ke_login(): void
    {
        foreach ([User::factory()->warga()->create(), User::factory()->petugas()->create()] as $pengguna) {
            $this->actingAs($pengguna)->get('/admin/wilayah')->assertForbidden();
        }

        auth()->logout();
        $this->get('/admin/wilayah')->assertRedirect(route('login'));
    }
}
