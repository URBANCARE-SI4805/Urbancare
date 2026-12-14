<?php

namespace Tests\Feature;

use App\Models\KontenEdukasi;
use App\Models\Laporan;
use App\Models\PercakapanBantuan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatBantuanTest extends TestCase
{
    use RefreshDatabase;

    public function test_warga_dapat_membuat_membalas_mengubah_status_dan_menghapus_percakapan_miliknya(): void
    {
        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)->post(route('warga.percakapan.store'), [
            'subjek' => 'Tanya status perbaikan lampu jalan',
            'isi_pesan' => 'Halo admin, kapan lampu jalan di RT 03 akan diperbaiki?',
        ])->assertRedirect();

        $percakapan = PercakapanBantuan::firstOrFail();
        $this->assertSame($warga->id_user, (int) $percakapan->id_warga);
        $this->assertSame(1, $percakapan->pesan()->count());

        $this->actingAs($warga)->post(route('warga.percakapan.balas', $percakapan), [
            'isi_pesan' => 'Lokasinya dekat simpang Dago ya admin.',
        ])->assertRedirect(route('warga.percakapan.show', $percakapan));

        $this->assertSame(2, $percakapan->pesan()->count());

        $this->actingAs($warga)->patch(route('warga.percakapan.status', $percakapan), [
            'status' => PercakapanBantuan::STATUS_DIARSIPKAN,
        ])->assertRedirect(route('warga.percakapan.show', $percakapan));

        $this->assertSame(PercakapanBantuan::STATUS_DIARSIPKAN, $percakapan->fresh()->status);

        // Tidak boleh membalas saat sudah diarsipkan
        $this->actingAs($warga)->post(route('warga.percakapan.balas', $percakapan), [
            'isi_pesan' => 'Coba balas saat arsip.',
        ])->assertRedirect(route('warga.percakapan.show', $percakapan))
            ->assertSessionHas('gagal');

        $this->assertSame(2, $percakapan->pesan()->count());

        $this->actingAs($warga)->delete(route('warga.percakapan.destroy', $percakapan))
            ->assertRedirect(route('warga.percakapan.index'));

        $this->assertDatabaseMissing('percakapan_bantuan', ['id_percakapan' => $percakapan->id_percakapan]);
    }

    public function test_warga_lain_mendapat_403_saat_mengakses_percakapan_milik_warga_lain(): void
    {
        $wargaA = User::factory()->warga()->create();
        $wargaB = User::factory()->warga()->create();
        $percakapanA = PercakapanBantuan::factory()->create(['id_warga' => $wargaA->id_user]);

        $this->actingAs($wargaB)->get(route('warga.percakapan.show', $percakapanA))->assertForbidden();
        $this->actingAs($wargaB)->post(route('warga.percakapan.balas', $percakapanA), ['isi_pesan' => 'Intip pesan'])->assertForbidden();
        $this->actingAs($wargaB)->patch(route('warga.percakapan.status', $percakapanA), ['status' => PercakapanBantuan::STATUS_SELESAI])->assertForbidden();
        $this->actingAs($wargaB)->delete(route('warga.percakapan.destroy', $percakapanA))->assertForbidden();
    }

    public function test_admin_dapat_melihat_memfilter_membalas_dan_menyelesaikan_chat_warga(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Layanan']);
        $warga = User::factory()->warga()->create(['name' => 'Budi Warga']);
        $percakapanTerbuka = PercakapanBantuan::factory()->terbuka()->create([
            'id_warga' => $warga->id_user,
            'subjek' => 'Bantuan Verifikasi Tiket',
        ]);
        PercakapanBantuan::factory()->selesai()->create([
            'subjek' => 'Pertanyaan Lama Selesai',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.percakapan.index', ['status' => PercakapanBantuan::STATUS_TERBUKA]))
            ->assertOk()
            ->assertSee('Bantuan Verifikasi Tiket')
            ->assertDontSee('Pertanyaan Lama Selesai');

        $this->actingAs($admin)->post(route('admin.percakapan.balas', $percakapanTerbuka), [
            'isi_pesan' => 'Tiket Anda sudah kami bantu teruskan ke tim verifikasi.',
        ])->assertRedirect(route('admin.percakapan.show', $percakapanTerbuka));

        $this->actingAs($admin)->patch(route('admin.percakapan.status', $percakapanTerbuka), [
            'status' => PercakapanBantuan::STATUS_SELESAI,
        ])->assertRedirect(route('admin.percakapan.show', $percakapanTerbuka));

        $this->assertSame(PercakapanBantuan::STATUS_SELESAI, $percakapanTerbuka->fresh()->status);
        $this->assertDatabaseHas('pesan_bantuan', [
            'id_percakapan' => $percakapanTerbuka->id_percakapan,
            'id_pengirim' => $admin->id_user,
        ]);
    }

    public function test_pembatasan_role_chat_bantuan_dan_idempotensi_seeder(): void
    {
        $petugas = User::factory()->petugas()->create();
        $warga = User::factory()->warga()->create();

        $this->actingAs($petugas)->get(route('warga.percakapan.index'))->assertForbidden();
        $this->actingAs($petugas)->get(route('admin.percakapan.index'))->assertForbidden();
        $this->actingAs($warga)->get(route('admin.percakapan.index'))->assertForbidden();

        $this->seed(DatabaseSeeder::class);
        $jumlahEdukasi = KontenEdukasi::count();
        $jumlahPercakapan = PercakapanBantuan::count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(8, Laporan::count());
        $this->assertGreaterThan(0, $jumlahEdukasi);
        $this->assertGreaterThan(0, $jumlahPercakapan);
        $this->assertSame($jumlahEdukasi, KontenEdukasi::count());
        $this->assertSame($jumlahPercakapan, PercakapanBantuan::count());
    }
}
