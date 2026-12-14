<?php

namespace Tests\Feature;

use App\Models\KontenEdukasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KontenEdukasiTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1X1_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    public function test_halaman_kelola_edukasi_hanya_bisa_diakses_admin(): void
    {
        $warga = User::factory()->warga()->create();
        $petugas = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();

        $this->get(route('admin.edukasi.index'))->assertRedirect(route('login'));
        $this->actingAs($warga)->get(route('admin.edukasi.index'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.edukasi.index'))->assertForbidden();

        $this->actingAs($admin)->get(route('admin.edukasi.index'))
            ->assertOk()
            ->assertSee('Konten Edukasi Kota');
    }

    public function test_admin_dapat_menambah_mengubah_dan_menghapus_konten_edukasi_dengan_gambar(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $gambar = UploadedFile::fake()->createWithContent('ilustrasi.png', base64_decode(self::PNG_1X1_BASE64));

        $this->actingAs($admin)->post(route('admin.edukasi.store'), [
            'judul' => 'Cara Merawat Trotoar Lingkungan',
            'kategori' => KontenEdukasi::KATEGORI_JALAN,
            'ringkasan' => 'Ringkasan panduan menjaga kebersihan trotoar.',
            'isi' => 'Jangan memarkir kendaraan di atas trotoar agar ubin tidak pecah dan pejalan kaki tetap aman.',
            'gambar' => $gambar,
            'is_terbit' => '1',
        ])->assertRedirect(route('admin.edukasi.index'));

        $edukasi = KontenEdukasi::firstOrFail();
        $this->assertNotNull($edukasi->gambar_path);
        Storage::disk('public')->assertExists($edukasi->gambar_path);

        // Update dengan judul yang sama tidak boleh gagal validasi unique
        $pathLama = $edukasi->gambar_path;
        $this->actingAs($admin)->put(route('admin.edukasi.update', $edukasi), [
            'judul' => 'Cara Merawat Trotoar Lingkungan',
            'kategori' => KontenEdukasi::KATEGORI_JALAN,
            'ringkasan' => 'Ringkasan diperbarui.',
            'isi' => 'Isi panduan diperbarui agar lebih lengkap dan mudah dipahami oleh warga kota.',
            'hapus_gambar' => '1',
            'is_terbit' => '1',
        ])->assertRedirect(route('admin.edukasi.index'));

        $edukasi->refresh();
        $this->assertNull($edukasi->gambar_path);
        Storage::disk('public')->assertMissing($pathLama);

        $this->actingAs($admin)->delete(route('admin.edukasi.destroy', $edukasi))
            ->assertRedirect(route('admin.edukasi.index'));

        $this->assertDatabaseMissing('konten_edukasi', ['id_edukasi' => $edukasi->id_edukasi]);
    }

    public function test_warga_dan_publik_hanya_dapat_membaca_konten_edukasi_yang_tayang(): void
    {
        $tayang = KontenEdukasi::factory()->terbit()->create([
            'judul' => 'Panduan Hemat Listrik PJU',
            'kategori' => KontenEdukasi::KATEGORI_PENERANGAN,
        ]);
        $draf = KontenEdukasi::factory()->draf()->create([
            'judul' => 'Artikel Draf Rahasia Internal',
        ]);

        $this->get(route('edukasi.index'))
            ->assertOk()
            ->assertSee('Panduan Hemat Listrik PJU')
            ->assertDontSee('Artikel Draf Rahasia Internal');

        $this->get(route('edukasi.show', $tayang))
            ->assertOk()
            ->assertSee('Panduan Hemat Listrik PJU');

        $this->get(route('edukasi.show', $draf))->assertNotFound();
    }
}
