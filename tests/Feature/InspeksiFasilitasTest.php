<?php

namespace Tests\Feature;

use App\Models\FasilitasKota;
use App\Models\InspeksiFasilitas;
use App\Models\User;
use Database\Seeders\InspeksiFasilitasSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InspeksiFasilitasTest extends TestCase
{
    use RefreshDatabase;

    private function petugas(): User
    {
        return User::factory()->petugas()->create();
    }

    public function test_petugas_dapat_melihat_daftar_pencarian_filter_dan_paginasi_inspeksi(): void
    {
        $petugas = $this->petugas();
        $fasilitasJalan = FasilitasKota::factory()->create(['nama_fasilitas' => 'Jalan Merdeka Utama', 'jenis' => 'Jalan']);
        $fasilitasTaman = FasilitasKota::factory()->create(['nama_fasilitas' => 'Taman Kota Citarum', 'jenis' => 'Taman']);

        InspeksiFasilitas::factory()->count(10)->baik()->create([
            'id_fasilitas' => $fasilitasTaman->id_fasilitas,
            'id_petugas' => $petugas->id_user,
            'tanggal_inspeksi' => now()->subDays(5)->toDateString(),
            'catatan' => 'Kondisi taman sangat terawat dan bersih.',
        ]);

        InspeksiFasilitas::factory()->count(2)->rusakBerat()->create([
            'id_fasilitas' => $fasilitasJalan->id_fasilitas,
            'id_petugas' => $petugas->id_user,
            'tanggal_inspeksi' => now()->toDateString(),
            'catatan' => 'Aspal retak buaya dan amblas sedalam lima belas sentimeter.',
        ]);

        // Paginasi: 12 catatan terbagi 10 di halaman pertama dan 2 di halaman kedua.
        $halamanSatu = $this->actingAs($petugas)->get(route('petugas.inspeksi.index'));
        $halamanSatu->assertOk()
            ->assertSee('Inspeksi Fasilitas Kota')
            ->assertSee('Jalan Merdeka Utama');
        $this->assertCount(10, $halamanSatu->viewData('daftarInspeksi'));

        $halamanDua = $this->actingAs($petugas)->get(route('petugas.inspeksi.index', ['page' => 2]));
        $halamanDua->assertOk();
        $this->assertCount(2, $halamanDua->viewData('daftarInspeksi'));

        // Pencarian berdasarkan nama fasilitas maupun isi catatan lapangan.
        $this->actingAs($petugas)
            ->get(route('petugas.inspeksi.index', ['cari' => 'Merdeka']))
            ->assertOk()
            ->assertSee('Jalan Merdeka Utama')
            ->assertDontSee('Kondisi taman sangat terawat');

        $this->actingAs($petugas)
            ->get(route('petugas.inspeksi.index', ['cari' => 'retak buaya']))
            ->assertOk()
            ->assertSee('Jalan Merdeka Utama')
            ->assertDontSee('Kondisi taman sangat terawat');

        // Filter berdasarkan kondisi fasilitas dan fasilitas kota.
        $this->actingAs($petugas)
            ->get(route('petugas.inspeksi.index', ['kondisi' => InspeksiFasilitas::KONDISI_RUSAK_BERAT]))
            ->assertOk()
            ->assertSee('Jalan Merdeka Utama')
            ->assertDontSee('Kondisi taman sangat terawat');

        $this->actingAs($petugas)
            ->get(route('petugas.inspeksi.index', ['fasilitas' => $fasilitasTaman->id_fasilitas]))
            ->assertOk()
            ->assertSee('Taman Kota Citarum')
            ->assertDontSee('Aspal retak buaya');
    }

    public function test_petugas_dapat_menambah_dan_melihat_detail_inspeksi_fasilitas(): void
    {
        $petugas = $this->petugas();
        $fasilitas = FasilitasKota::factory()->create(['nama_fasilitas' => 'Halte Dago Atas']);

        $this->actingAs($petugas)
            ->get(route('petugas.inspeksi.create'))
            ->assertOk()
            ->assertSee('Tambah Inspeksi Fasilitas')
            ->assertSee('Halte Dago Atas');

        $tanggal = now()->toDateString();

        $this->actingAs($petugas)
            ->post(route('petugas.inspeksi.store'), [
                'id_fasilitas' => $fasilitas->id_fasilitas,
                'tanggal_inspeksi' => $tanggal,
                'kondisi' => InspeksiFasilitas::KONDISI_RUSAK_RINGAN,
                'catatan' => 'Atap polikarbonat halte retak di sudut timur dan perlu penggantian sealant.',
            ])
            ->assertRedirect(route('petugas.inspeksi.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $inspeksi = InspeksiFasilitas::firstOrFail();

        $this->assertSame($petugas->id_user, (int) $inspeksi->id_petugas);
        $this->assertSame($fasilitas->id_fasilitas, (int) $inspeksi->id_fasilitas);
        $this->assertSame(InspeksiFasilitas::KONDISI_RUSAK_RINGAN, $inspeksi->kondisi);

        $this->actingAs($petugas)
            ->get(route('petugas.inspeksi.show', $inspeksi))
            ->assertOk()
            ->assertSee('Detail Inspeksi Fasilitas')
            ->assertSee('Halte Dago Atas')
            ->assertSee('Rusak Ringan')
            ->assertSee('Atap polikarbonat halte retak di sudut timur');
    }

    public function test_petugas_dapat_mengubah_dan_menghapus_catatan_inspeksi_miliknya(): void
    {
        $petugas = $this->petugas();
        $fasilitasAwal = FasilitasKota::factory()->create(['nama_fasilitas' => 'Drainase Awal']);
        $fasilitasBaru = FasilitasKota::factory()->create(['nama_fasilitas' => 'Drainase Baru']);

        $inspeksi = InspeksiFasilitas::factory()->rusakRingan()->create([
            'id_fasilitas' => $fasilitasAwal->id_fasilitas,
            'id_petugas' => $petugas->id_user,
            'catatan' => 'Catatan awal pemeriksaan drainase.',
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.inspeksi.edit', $inspeksi))
            ->assertOk()
            ->assertSee('Ubah Inspeksi Fasilitas')
            ->assertSee('Catatan awal pemeriksaan drainase.');

        $tanggalBaru = now()->subDay()->toDateString();

        $this->actingAs($petugas)
            ->put(route('petugas.inspeksi.update', $inspeksi), [
                'id_fasilitas' => $fasilitasBaru->id_fasilitas,
                'tanggal_inspeksi' => $tanggalBaru,
                'kondisi' => InspeksiFasilitas::KONDISI_BAIK,
                'catatan' => 'Saluran drainase sudah dibersihkan dan aliran air kembali lancar.',
            ])
            ->assertRedirect(route('petugas.inspeksi.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('inspeksi_fasilitas', [
            'id_inspeksi' => $inspeksi->id_inspeksi,
            'id_fasilitas' => $fasilitasBaru->id_fasilitas,
            'kondisi' => InspeksiFasilitas::KONDISI_BAIK,
            'catatan' => 'Saluran drainase sudah dibersihkan dan aliran air kembali lancar.',
        ]);

        $this->actingAs($petugas)
            ->delete(route('petugas.inspeksi.destroy', $inspeksi))
            ->assertRedirect(route('petugas.inspeksi.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('inspeksi_fasilitas', [
            'id_inspeksi' => $inspeksi->id_inspeksi,
        ]);
    }

    public function test_petugas_tidak_dapat_mengubah_atau_menghapus_inspeksi_milik_petugas_lain(): void
    {
        $petugasA = $this->petugas();
        $petugasB = $this->petugas();
        $inspeksiMilikA = InspeksiFasilitas::factory()->create([
            'id_petugas' => $petugasA->id_user,
            'catatan' => 'Catatan asli milik Petugas A.',
        ]);

        $this->actingAs($petugasB)
            ->get(route('petugas.inspeksi.index'))
            ->assertOk()
            ->assertDontSee('Catatan asli milik Petugas A.');

        $this->actingAs($petugasB)
            ->get(route('petugas.inspeksi.edit', $inspeksiMilikA))
            ->assertForbidden();

        $this->actingAs($petugasB)
            ->put(route('petugas.inspeksi.update', $inspeksiMilikA), [
                'id_fasilitas' => $inspeksiMilikA->id_fasilitas,
                'tanggal_inspeksi' => now()->toDateString(),
                'kondisi' => InspeksiFasilitas::KONDISI_BAIK,
                'catatan' => 'Percobaan ubah oleh Petugas B.',
            ])
            ->assertForbidden();

        $this->actingAs($petugasB)
            ->delete(route('petugas.inspeksi.destroy', $inspeksiMilikA))
            ->assertForbidden();

        $this->assertDatabaseHas('inspeksi_fasilitas', [
            'id_inspeksi' => $inspeksiMilikA->id_inspeksi,
            'catatan' => 'Catatan asli milik Petugas A.',
        ]);
    }

    public function test_validasi_form_inspeksi_menolak_input_kosong_dan_format_salah_dengan_pesan_indonesia(): void
    {
        $petugas = $this->petugas();
        $fasilitas = FasilitasKota::factory()->create();

        // Field wajib kosong.
        $this->actingAs($petugas)
            ->post(route('petugas.inspeksi.store'), [
                'id_fasilitas' => '',
                'tanggal_inspeksi' => '',
                'kondisi' => '',
                'catatan' => '',
            ])
            ->assertSessionHasErrors([
                'id_fasilitas' => 'Fasilitas kota wajib dipilih.',
                'tanggal_inspeksi' => 'Tanggal inspeksi wajib diisi.',
                'kondisi' => 'Kondisi fasilitas wajib dipilih.',
                'catatan' => 'Catatan inspeksi wajib diisi.',
            ]);

        // Format tanggal tidak valid, fasilitas tidak ditemukan, kondisi tidak terdaftar, catatan terlalu pendek.
        $this->actingAs($petugas)
            ->post(route('petugas.inspeksi.store'), [
                'id_fasilitas' => 999999,
                'tanggal_inspeksi' => 'bukan-format-tanggal',
                'kondisi' => 'Kondisi Tidak Valid',
                'catatan' => 'abc',
            ])
            ->assertSessionHasErrors([
                'id_fasilitas' => 'Fasilitas kota yang dipilih tidak ditemukan.',
                'tanggal_inspeksi' => 'Format tanggal inspeksi tidak valid.',
                'kondisi' => 'Kondisi fasilitas yang dipilih tidak valid.',
                'catatan' => 'Catatan inspeksi minimal 5 karakter.',
            ]);

        $this->assertDatabaseCount('inspeksi_fasilitas', 0);

        // Old input tetap dipertahankan ketika validasi gagal dari halaman form.
        $this->actingAs($petugas)
            ->from(route('petugas.inspeksi.create'))
            ->post(route('petugas.inspeksi.store'), [
                'id_fasilitas' => $fasilitas->id_fasilitas,
                'tanggal_inspeksi' => 'format-salah',
                'kondisi' => InspeksiFasilitas::KONDISI_RUSAK_RINGAN,
                'catatan' => 'Catatan lapangan tetap tersimpan di old input.',
            ])
            ->assertRedirect(route('petugas.inspeksi.create'))
            ->assertSessionHasInput('catatan', 'Catatan lapangan tetap tersimpan di old input.');
    }

    public function test_otorisasi_role_menolak_tamu_warga_dan_admin(): void
    {
        $inspeksi = InspeksiFasilitas::factory()->create();

        // Tamu diarahkan ke halaman login.
        $this->get(route('petugas.inspeksi.index'))->assertRedirect(route('login'));
        $this->post(route('petugas.inspeksi.store'), [])->assertRedirect(route('login'));
        $this->delete(route('petugas.inspeksi.destroy', $inspeksi))->assertRedirect(route('login'));

        // Warga dan Admin mendapat HTTP 403 Forbidden pada seluruh aksi CRUD.
        $payload = [
            'id_fasilitas' => $inspeksi->id_fasilitas,
            'tanggal_inspeksi' => now()->toDateString(),
            'kondisi' => InspeksiFasilitas::KONDISI_BAIK,
            'catatan' => 'Catatan tidak sah dari role lain.',
        ];

        foreach ([User::factory()->warga()->create(), User::factory()->admin()->create()] as $penggunaNonPetugas) {
            $this->actingAs($penggunaNonPetugas)->get(route('petugas.inspeksi.index'))->assertForbidden();
            $this->actingAs($penggunaNonPetugas)->get(route('petugas.inspeksi.create'))->assertForbidden();
            $this->actingAs($penggunaNonPetugas)->post(route('petugas.inspeksi.store'), $payload)->assertForbidden();
            $this->actingAs($penggunaNonPetugas)->get(route('petugas.inspeksi.show', $inspeksi))->assertForbidden();
            $this->actingAs($penggunaNonPetugas)->get(route('petugas.inspeksi.edit', $inspeksi))->assertForbidden();
            $this->actingAs($penggunaNonPetugas)->put(route('petugas.inspeksi.update', $inspeksi), $payload)->assertForbidden();
            $this->actingAs($penggunaNonPetugas)->delete(route('petugas.inspeksi.destroy', $inspeksi))->assertForbidden();
        }
    }

    public function test_seeder_inspeksi_fasilitas_menghasilkan_data_valid_dan_aman_diulang(): void
    {
        $this->seed(InspeksiFasilitasSeeder::class);
        $this->seed(InspeksiFasilitasSeeder::class);

        $this->assertSame(8, InspeksiFasilitas::count());
        $this->assertNotNull(InspeksiFasilitas::first()->fasilitas);
        $this->assertTrue(InspeksiFasilitas::first()->petugas->isPetugas());
    }
}
