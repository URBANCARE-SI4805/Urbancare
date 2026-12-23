<?php

namespace Tests\Feature;

use App\Models\Laporan;
use App\Models\ProgresPenanganan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LacakLaporanTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_lacak_laporan_dapat_diakses_tamu_dan_warga(): void
    {
        $warga = User::factory()->warga()->create();

        $this->get(route('warga.lacak'))
            ->assertOk()
            ->assertSee('Lacak Status Laporan');

        $this->actingAs($warga)->get(route('warga.lacak'))
            ->assertOk()
            ->assertSee('Lacak Status Laporan');
    }

    public function test_pelacakan_nomor_tiket_valid_menampilkan_status_dan_progres(): void
    {
        $laporan = Laporan::factory()->selesai()->create([
            'judul' => 'Perbaikan Lampu Jalan Diponegoro',
        ]);

        ProgresPenanganan::factory()->selesai()->create([
            'id_laporan' => $laporan->id_laporan,
            'id_petugas' => $laporan->id_petugas,
            'catatan' => 'Penggantian bohlam LED 100W selesai.',
            'hasil_penanganan' => 'Lampu PJU kembali menyala terang.',
        ]);

        // Input huruf kecil tetap ter-normalisasi dan ditemukan
        $this->get(route('warga.lacak', ['tiket' => strtolower($laporan->nomor_tiket)]))
            ->assertOk()
            ->assertSee($laporan->nomor_tiket)
            ->assertSee('Perbaikan Lampu Jalan Diponegoro')
            ->assertSee('Penggantian bohlam LED 100W selesai.')
            ->assertSee('Lampu PJU kembali menyala terang.');
    }

    public function test_pelacakan_laporan_ditolak_menampilkan_alasan_penolakan(): void
    {
        $laporan = Laporan::factory()->ditolak()->create([
            'judul' => 'Laporan Duplikat Taman',
            'alasan_penolakan' => 'Sudah dilaporkan pada tiket sebelumnya.',
        ]);

        $this->get(route('warga.lacak', ['tiket' => $laporan->nomor_tiket]))
            ->assertOk()
            ->assertSee('Laporan Ditolak')
            ->assertSee('Sudah dilaporkan pada tiket sebelumnya.');
    }

    public function test_tiket_tidak_ditemukan_atau_tahun_salah_menampilkan_pesan_tidak_ditemukan(): void
    {
        $laporan = Laporan::factory()->create();
        $tiketTahunSalah = sprintf('URB-2020-%04d', $laporan->id_laporan);

        $this->get(route('warga.lacak', ['tiket' => 'URB-2026-9999']))
            ->assertOk()
            ->assertSee('Tiket Tidak Ditemukan');

        $this->get(route('warga.lacak', ['tiket' => $tiketTahunSalah]))
            ->assertOk()
            ->assertSee('Tiket Tidak Ditemukan');
    }

    public function test_alamat_dan_nama_petugas_hanya_tampil_untuk_pihak_terkait(): void
    {
        $petugas = User::factory()->petugas()->create(['name' => 'Petugas Rahasia']);
        $laporan = Laporan::factory()->diproses()->create([
            'id_petugas' => $petugas->id_user,
            'alamat_lokasi' => 'Jl. Alamat Persis No. 77',
        ]);
        ProgresPenanganan::factory()->create([
            'id_laporan' => $laporan->id_laporan,
            'id_petugas' => $petugas->id_user,
        ]);
        $url = route('warga.lacak', ['tiket' => $laporan->nomor_tiket]);

        $this->get($url)->assertOk()
            ->assertSee('Sudah ditugaskan')
            ->assertDontSee('Petugas Rahasia')
            ->assertDontSee('Jl. Alamat Persis No. 77');

        $this->actingAs(User::factory()->warga()->create())->get($url)
            ->assertDontSee('Petugas Rahasia')
            ->assertDontSee('Jl. Alamat Persis No. 77');

        foreach ([$laporan->pelapor, $petugas, User::factory()->admin()->create()] as $pengguna) {
            $this->actingAs($pengguna)->get($url)->assertOk()
                ->assertSee('Petugas Rahasia')
                ->assertSee('Jl. Alamat Persis No. 77');
        }
    }

    public function test_format_tiket_tidak_valid_ditolak_dengan_pesan_bahasa_indonesia(): void
    {
        $this->from(route('warga.lacak'))
            ->get(route('warga.lacak', ['tiket' => 'TIKET-ASAL']))
            ->assertRedirect(route('warga.lacak'))
            ->assertSessionHasErrors([
                'tiket' => 'Format nomor tiket tidak valid. Gunakan format URB-YYYY-NNNN (contoh: URB-2026-0001).',
            ]);
    }

    public function test_warga_login_melihat_pintasan_laporan_miliknya_sendiri(): void
    {
        $wargaA = User::factory()->warga()->create();
        $wargaB = User::factory()->warga()->create();

        $laporanA = Laporan::factory()->create([
            'id_pelapor' => $wargaA->id_user,
            'judul' => 'Trotoar Milik Warga A',
        ]);
        Laporan::factory()->create([
            'id_pelapor' => $wargaB->id_user,
            'judul' => 'Drainase Milik Warga B',
        ]);

        $this->actingAs($wargaA)->get(route('warga.lacak'))
            ->assertOk()
            ->assertSee('Pintasan Laporan Terbaru Anda')
            ->assertSee($laporanA->nomor_tiket)
            ->assertSee('Trotoar Milik Warga A')
            ->assertDontSee('Drainase Milik Warga B');
    }
}
