<?php

namespace Tests\Feature;

use App\Models\Lampiran;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KelolaLaporanWargaTest extends TestCase
{
    use RefreshDatabase;

    private User $warga;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->warga = User::factory()->warga()->create();
    }

    /**
     * Buat laporan dengan $jumlahFoto foto sungguhan di disk palsu.
     */
    private function buatLaporan(int $jumlahFoto = 2, string $keadaan = 'menungguVerifikasi', ?User $pelapor = null): Laporan
    {
        $laporan = Laporan::factory()->{$keadaan}()->create([
            'id_pelapor' => ($pelapor ?? $this->warga)->id_user,
        ]);

        for ($i = 1; $i <= $jumlahFoto; $i++) {
            $path = 'laporan/'.$laporan->id_laporan.'/lama'.$i.'.jpg';
            Storage::disk('public')->put($path, 'isi-foto-'.$i);
            Lampiran::factory()->create(['id_laporan' => $laporan->id_laporan, 'file_path' => $path]);
        }

        return $laporan->fresh();
    }

    private function foto(string $nama = 'baru.jpg', int $kb = 100)
    {
        if (extension_loaded('gd')) {
            return UploadedFile::fake()->image($nama)->size($kb);
        }

        return UploadedFile::fake()->create($nama, $kb, 'image/jpeg');
    }

    private function data(Laporan $laporan, array $override = []): array
    {
        return array_merge([
            'judul' => $laporan->judul,
            'id_kategori' => $laporan->id_kategori,
            'id_kecamatan' => $laporan->wilayah->id_induk,
            'id_wilayah' => $laporan->id_wilayah,
            'deskripsi' => 'Deskripsi laporan yang cukup panjang untuk lolos validasi.',
            'alamat_lokasi' => $laporan->alamat_lokasi,
        ], $override);
    }

    public function test_warga_membuka_form_ubah_dengan_foto_lama(): void
    {
        $laporan = $this->buatLaporan(2);

        $this->actingAs($this->warga)
            ->get(route('warga.laporan.edit', $laporan))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket)
            ->assertSee('Hapus foto ini')
            ->assertSee('Simpan Perubahan');
    }

    public function test_warga_mengubah_judul_dan_mengganti_satu_foto(): void
    {
        $laporan = $this->buatLaporan(2);
        $fotoLama = $laporan->lampiran()->orderBy('id_lampiran')->get();
        $dihapus = $fotoLama[0];
        $dipertahankan = $fotoLama[1];

        $this->actingAs($this->warga)
            ->put(route('warga.laporan.update', $laporan), $this->data($laporan, [
                'judul' => 'Judul sudah diperbarui',
                'hapus_foto' => [$dihapus->id_lampiran],
                'foto' => [$this->foto()],
            ]))
            ->assertRedirect(route('warga.laporan.index'))
            ->assertSessionHas('sukses', 'Laporan '.$laporan->nomor_tiket.' berhasil diperbarui.');

        $this->assertSame('Judul sudah diperbarui', $laporan->fresh()->judul);
        $this->assertSame(2, $laporan->lampiran()->count());
        $this->assertDatabaseMissing('lampiran', ['id_lampiran' => $dihapus->id_lampiran]);
        Storage::disk('public')->assertMissing($dihapus->file_path);
        Storage::disk('public')->assertExists($dipertahankan->file_path);

        $baru = $laporan->lampiran()->where('id_lampiran', '!=', $dipertahankan->id_lampiran)->firstOrFail();
        $this->assertStringStartsWith('laporan/'.$laporan->id_laporan.'/', $baru->file_path);
        Storage::disk('public')->assertExists($baru->file_path);
    }

    public function test_hanya_menambah_foto_selama_total_tidak_lebih_dari_tiga(): void
    {
        $laporan = $this->buatLaporan(2);

        $this->actingAs($this->warga)
            ->put(route('warga.laporan.update', $laporan), $this->data($laporan, ['foto' => [$this->foto()]]))
            ->assertRedirect(route('warga.laporan.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(3, $laporan->lampiran()->count());
    }

    public function test_menghapus_semua_foto_tanpa_menambah_ditolak(): void
    {
        $laporan = $this->buatLaporan(2);
        $fotoLama = $laporan->lampiran;

        $this->actingAs($this->warga)
            ->put(route('warga.laporan.update', $laporan), $this->data($laporan, [
                'hapus_foto' => $fotoLama->pluck('id_lampiran')->all(),
            ]))
            ->assertSessionHasErrors('foto');

        $this->assertSame(2, $laporan->lampiran()->count());
        foreach ($fotoLama as $lampiran) {
            Storage::disk('public')->assertExists($lampiran->file_path);
        }
    }

    public function test_total_foto_lebih_dari_tiga_ditolak(): void
    {
        $laporan = $this->buatLaporan(2);

        $this->actingAs($this->warga)
            ->put(route('warga.laporan.update', $laporan), $this->data($laporan, [
                'foto' => [$this->foto('a.jpg'), $this->foto('b.jpg')],
            ]))
            ->assertSessionHasErrors('foto');

        $this->assertSame(2, $laporan->lampiran()->count());
    }

    public function test_menghapus_foto_milik_laporan_lain_ditolak(): void
    {
        $laporan = $this->buatLaporan(1);
        $laporanLain = $this->buatLaporan(1);
        $fotoLain = $laporanLain->lampiran()->firstOrFail();

        $this->actingAs($this->warga)
            ->put(route('warga.laporan.update', $laporan), $this->data($laporan, [
                'hapus_foto' => [$fotoLain->id_lampiran],
                'foto' => [$this->foto()],
            ]))
            ->assertSessionHasErrors('hapus_foto.0');

        $this->assertDatabaseHas('lampiran', ['id_lampiran' => $fotoLain->id_lampiran]);
        Storage::disk('public')->assertExists($fotoLain->file_path);
    }

    public function test_kolom_admin_dari_request_diabaikan_saat_ubah(): void
    {
        $laporan = $this->buatLaporan(1);
        $petugas = User::factory()->petugas()->create();

        $this->actingAs($this->warga)
            ->put(route('warga.laporan.update', $laporan), $this->data($laporan, [
                'id_status' => StatusLaporan::SELESAI,
                'id_petugas' => $petugas->id_user,
                'alasan_penolakan' => 'diisi paksa',
            ]))
            ->assertRedirect(route('warga.laporan.index'));

        $laporan->refresh();
        $this->assertSame(StatusLaporan::MENUNGGU_VERIFIKASI, (int) $laporan->id_status);
        $this->assertNull($laporan->id_petugas);
        $this->assertNull($laporan->alasan_penolakan);
    }

    public function test_laporan_diverifikasi_dan_ditolak_tidak_bisa_diubah(): void
    {
        foreach (['diverifikasi', 'ditolak'] as $keadaan) {
            $laporan = $this->buatLaporan(1, $keadaan);

            $this->actingAs($this->warga)
                ->get(route('warga.laporan.edit', $laporan))
                ->assertRedirect(route('warga.laporan.index'))
                ->assertSessionHas('gagal', 'Laporan yang sudah diproses admin tidak dapat diubah atau dihapus.');

            // Data tidak valid sekalipun, pesan yang muncul tetap pesan status, bukan error validasi.
            $this->actingAs($this->warga)
                ->put(route('warga.laporan.update', $laporan), ['judul' => ''])
                ->assertRedirect(route('warga.laporan.index'))
                ->assertSessionHas('gagal', 'Laporan yang sudah diproses admin tidak dapat diubah atau dihapus.')
                ->assertSessionHasNoErrors();

            $this->actingAs($this->warga)
                ->put(route('warga.laporan.update', $laporan), $this->data($laporan, ['judul' => 'Dicoba ubah']))
                ->assertSessionHas('gagal');

            $this->assertNotSame('Dicoba ubah', $laporan->fresh()->judul);
        }
    }

    public function test_laporan_diverifikasi_dan_ditolak_tidak_bisa_dihapus(): void
    {
        foreach (['diverifikasi', 'ditolak'] as $keadaan) {
            $laporan = $this->buatLaporan(1, $keadaan);
            $path = $laporan->lampiran()->firstOrFail()->file_path;

            $this->actingAs($this->warga)
                ->delete(route('warga.laporan.destroy', $laporan))
                ->assertRedirect(route('warga.laporan.index'))
                ->assertSessionHas('gagal', 'Laporan yang sudah diproses admin tidak dapat diubah atau dihapus.');

            $this->assertDatabaseHas('laporan', ['id_laporan' => $laporan->id_laporan]);
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_laporan_milik_warga_lain_menghasilkan_403(): void
    {
        $lain = User::factory()->warga()->create();
        $laporan = $this->buatLaporan(1, 'menungguVerifikasi', $lain);
        $path = $laporan->lampiran()->firstOrFail()->file_path;

        $this->actingAs($this->warga)->get(route('warga.laporan.edit', $laporan))->assertForbidden();
        $this->actingAs($this->warga)
            ->put(route('warga.laporan.update', $laporan), $this->data($laporan, ['judul' => 'Diubah orang lain']))
            ->assertForbidden();
        $this->actingAs($this->warga)->delete(route('warga.laporan.destroy', $laporan))->assertForbidden();

        $this->assertNotSame('Diubah orang lain', $laporan->fresh()->judul);
        $this->assertDatabaseHas('laporan', ['id_laporan' => $laporan->id_laporan]);
        Storage::disk('public')->assertExists($path);
    }

    public function test_hapus_laporan_menghapus_data_dan_file(): void
    {
        $laporan = $this->buatLaporan(2);
        $paths = $laporan->lampiran->pluck('file_path');
        $nomor = $laporan->nomor_tiket;

        $this->actingAs($this->warga)
            ->delete(route('warga.laporan.destroy', $laporan))
            ->assertRedirect(route('warga.laporan.index'))
            ->assertSessionHas('sukses', 'Laporan '.$nomor.' berhasil dihapus.');

        $this->assertDatabaseMissing('laporan', ['id_laporan' => $laporan->id_laporan]);
        $this->assertSame(0, Lampiran::where('id_laporan', $laporan->id_laporan)->count());
        foreach ($paths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
        $this->assertEmpty(Storage::disk('public')->allFiles('laporan/'.$laporan->id_laporan));
    }

    public function test_daftar_menampilkan_tombol_ubah_hapus_hanya_untuk_laporan_menunggu(): void
    {
        $menunggu = $this->buatLaporan(1);
        $diverifikasi = $this->buatLaporan(1, 'diverifikasi');

        $this->actingAs($this->warga)
            ->get(route('warga.laporan.index'))
            ->assertOk()
            ->assertSee(route('warga.laporan.edit', $menunggu), false)
            ->assertSee('data-hapus-url="'.route('warga.laporan.destroy', $menunggu).'"', false)
            ->assertDontSee(route('warga.laporan.edit', $diverifikasi), false)
            ->assertDontSee('data-hapus-url="'.route('warga.laporan.destroy', $diverifikasi).'"', false);
    }

    public function test_admin_petugas_dan_tamu_tidak_bisa_mengakses(): void
    {
        $laporan = $this->buatLaporan(1);

        foreach ([User::factory()->admin()->create(), User::factory()->petugas()->create()] as $pengguna) {
            $this->actingAs($pengguna)->get(route('warga.laporan.edit', $laporan))->assertForbidden();
            $this->actingAs($pengguna)->delete(route('warga.laporan.destroy', $laporan))->assertForbidden();
        }

        auth()->logout();

        $this->get(route('warga.laporan.edit', $laporan))->assertRedirect(route('login'));
        $this->delete(route('warga.laporan.destroy', $laporan))->assertRedirect(route('login'));
        $this->assertDatabaseHas('laporan', ['id_laporan' => $laporan->id_laporan]);
    }
}
