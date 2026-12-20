<?php

namespace Tests\Feature;

use App\Models\FasilitasKota;
use App\Models\InspeksiFasilitas;
use App\Models\JadwalPenanganan;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\UlasanPenanganan;
use App\Models\User;
use Database\Seeders\StatusLaporanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SelesaikanPenangananDanUlasanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(StatusLaporanSeeder::class);
    }

    private function foto(string $nama = 'bukti.jpg'): UploadedFile
    {
        if (function_exists('imagecreatetruecolor')) {
            return UploadedFile::fake()->image($nama)->size(100);
        }

        return UploadedFile::fake()->create($nama, 100, 'image/jpeg');
    }

    public function test_alur_petugas_menyelesaikan_lalu_warga_memberi_ulasan_dan_tampil_di_dashboard_petugas(): void
    {
        $warga = User::factory()->warga()->create();
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->diproses()->create([
            'id_pelapor' => $warga->id_user,
            'id_petugas' => $petugas->id_user,
            'judul' => 'Lampu Jalan Padam Jl. Dago',
        ]);

        // Dashboard petugas: tugas Diproses punya tombol Selesaikan menuju form penyelesaian
        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee(route('petugas.tugas.show', $laporan).'#selesaikan', false);

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $laporan))
            ->assertOk()
            ->assertSee('id="selesaikan"', false);

        // Sebelum selesai, warga belum bisa memberi ulasan
        $this->actingAs($warga)
            ->get(route('warga.laporan.show', $laporan))
            ->assertOk()
            ->assertDontSee(route('warga.ulasan.create', $laporan), false);

        // Petugas menyelesaikan penanganan
        $this->actingAs($petugas)
            ->post(route('petugas.tugas.selesai', $laporan), [
                'catatan' => 'Penggantian lampu dan kabel selesai dikerjakan.',
                'hasil_penanganan' => 'Lampu jalan kembali menyala normal pada malam hari.',
                'foto' => [$this->foto()],
            ])
            ->assertRedirect(route('petugas.tugas.show', $laporan));

        $this->assertSame(StatusLaporan::SELESAI, (int) $laporan->fresh()->id_status);

        // Laporan pindah ke bagian Baru Diselesaikan dan menunggu ulasan
        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Baru Diselesaikan')
            ->assertSee('Menunggu ulasan');

        // Warga melihat tombol Beri Ulasan di detail dan daftar laporan
        $this->actingAs($warga)
            ->get(route('warga.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Beri Ulasan')
            ->assertSee(route('warga.ulasan.create', $laporan), false);

        $this->actingAs($warga)
            ->get(route('warga.laporan.index'))
            ->assertOk()
            ->assertSee(route('warga.ulasan.create', $laporan), false);

        // Warga mengirim ulasan
        $this->actingAs($warga)
            ->post(route('warga.ulasan.store', $laporan), [
                'rating' => 4,
                'komentar' => 'Petugas cepat tanggap, terima kasih.',
            ])
            ->assertRedirect(route('warga.ulasan.index'));

        $ulasan = UlasanPenanganan::where('id_laporan', $laporan->id_laporan)->firstOrFail();

        // Detail laporan warga menampilkan ulasan dan tautan ubah, bukan tombol beri ulasan lagi
        $this->actingAs($warga)
            ->get(route('warga.laporan.show', $laporan))
            ->assertOk()
            ->assertSee('Ulasan Anda')
            ->assertSee('Petugas cepat tanggap, terima kasih.')
            ->assertSee(route('warga.ulasan.edit', $ulasan), false)
            ->assertDontSee(route('warga.ulasan.create', $laporan), false);

        // Petugas melihat rating dari warga di dashboard dan detail tugas
        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee(UlasanPenanganan::labelRating(4))
            ->assertDontSee('Menunggu ulasan');

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $laporan))
            ->assertOk()
            ->assertSee('Ulasan Warga')
            ->assertSee('Petugas cepat tanggap, terima kasih.');
    }

    public function test_menu_warga_memuat_tautan_ulasan_penanganan(): void
    {
        $warga = User::factory()->warga()->create();

        $this->actingAs($warga)
            ->get(route('warga.laporan.index'))
            ->assertOk()
            ->assertSee('Ulasan Penanganan')
            ->assertSee(route('warga.ulasan.index'), false);
    }

    public function test_tombol_selesaikan_penanganan_tampil_di_dashboard_tugas_saya_jadwal_dan_inspeksi(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugas->id_user,
            'id_fasilitas' => FasilitasKota::factory()->create()->id_fasilitas,
        ]);

        $tautanSelesaikan = route('petugas.tugas.show', $laporan).'#selesaikan';

        $this->actingAs($petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Mulai Kerjakan')
            ->assertSee($tautanSelesaikan, false);

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.index'))
            ->assertOk()
            ->assertSee($tautanSelesaikan, false);

        $jadwal = JadwalPenanganan::factory()->terjadwal()->create([
            'id_laporan' => $laporan->id_laporan,
            'id_petugas' => $petugas->id_user,
        ]);

        $this->actingAs($petugas)->get(route('petugas.jadwal.index'))->assertOk()->assertSee($tautanSelesaikan, false);
        $this->actingAs($petugas)->get(route('petugas.jadwal.show', $jadwal))->assertOk()->assertSee($tautanSelesaikan, false);

        $inspeksi = InspeksiFasilitas::factory()->create([
            'id_fasilitas' => $laporan->id_fasilitas,
            'id_petugas' => $petugas->id_user,
        ]);

        $this->actingAs($petugas)->get(route('petugas.inspeksi.index'))->assertOk()->assertSee($tautanSelesaikan, false);
        $this->actingAs($petugas)
            ->get(route('petugas.inspeksi.show', $inspeksi))
            ->assertOk()
            ->assertSee('Tugas Aktif Anda di Fasilitas Ini')
            ->assertSee($tautanSelesaikan, false);

        // Petugas lain tidak melihat tombol selesaikan untuk tugas yang bukan miliknya
        $petugasLain = User::factory()->petugas()->create();
        $this->actingAs($petugasLain)
            ->get(route('petugas.jadwal.show', $jadwal))
            ->assertDontSee($tautanSelesaikan, false);
    }
}
