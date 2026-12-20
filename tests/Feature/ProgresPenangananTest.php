<?php

namespace Tests\Feature;

use App\Exceptions\TransisiStatusTidakValid;
use App\Models\JadwalPenanganan;
use App\Models\Lampiran;
use App\Models\Laporan;
use App\Models\ProgresPenanganan;
use App\Models\StatusLaporan;
use App\Models\User;
use App\Services\StatusLaporanService;
use Database\Seeders\KategoriMasalahSeeder;
use Database\Seeders\PrioritasSeeder;
use Database\Seeders\ProgresPenangananSeeder;
use Database\Seeders\StatusLaporanSeeder;
use Database\Seeders\UnitPenangananSeeder;
use Database\Seeders\UserSeeder;
use Database\Seeders\WilayahSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class ProgresPenangananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(StatusLaporanSeeder::class);
    }

    private function foto(string $nama = 'bukti.jpg', int $kb = 100): UploadedFile
    {
        if (extension_loaded('gd')) {
            return UploadedFile::fake()->image($nama)->size($kb);
        }

        return UploadedFile::fake()->create($nama, $kb, 'image/jpeg');
    }

    private function buatServiceMata(): object
    {
        return new class extends StatusLaporanService
        {
            public array $riwayat = [];

            public array $notifikasi = [];

            protected function catatRiwayat(Laporan $laporan, User $oleh, int $idStatus, ?string $catatan): void
            {
                $this->riwayat[] = [
                    'id_laporan' => $laporan->id_laporan,
                    'id_oleh' => $oleh->id_user,
                    'id_status' => $idStatus,
                    'catatan' => $catatan,
                ];
            }

            protected function kirimNotifikasi(Laporan $laporan, int $idStatus): void
            {
                $this->notifikasi[] = [
                    'id_laporan' => $laporan->id_laporan,
                    'id_status' => $idStatus,
                ];
            }
        };
    }

    // ---- Detail & Riwayat ----

    public function test_petugas_melihat_detail_tugas_riwayat_progres_dan_form_sesuai_status(): void
    {
        $petugas = User::factory()->petugas()->create(['name' => 'Andi Petugas']);
        $laporanDitugaskan = Laporan::factory()->ditugaskan()->create([
            'id_petugas' => $petugas->id_user,
            'judul' => 'Trotoar Rusak Jl. Merdeka',
        ]);

        Lampiran::factory()->create([
            'id_laporan' => $laporanDitugaskan->id_laporan,
            'file_path' => 'laporan/rusak.jpg',
        ]);

        // Status Ditugaskan: form Perbarui Progres dan Selesaikan sama-sama tampil
        $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $laporanDitugaskan))
            ->assertOk()
            ->assertSee($laporanDitugaskan->nomor_tiket)
            ->assertSee('Trotoar Rusak Jl. Merdeka')
            ->assertSee('laporan/rusak.jpg', false)
            ->assertSee('Perbarui Progres')
            ->assertSee('Selesaikan Penanganan')
            ->assertSee('sistem akan mencatat tahap');

        // Status Diproses dengan riwayat progres + bukti: kedua form tampil
        $laporanDiproses = Laporan::factory()->diproses()->create([
            'id_petugas' => $petugas->id_user,
            'judul' => 'Drainase Tersumbat Jl. Riau',
        ]);
        $progres = ProgresPenanganan::factory()->diproses()->create([
            'id_laporan' => $laporanDiproses->id_laporan,
            'id_petugas' => $petugas->id_user,
            'catatan' => 'Pembersihan saluran air sedang berlangsung.',
        ]);
        Lampiran::factory()->buktiPenanganan()->create([
            'id_laporan' => $laporanDiproses->id_laporan,
            'id_progres' => $progres->id_progres,
            'file_path' => 'penanganan/progres-1.jpg',
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $laporanDiproses))
            ->assertOk()
            ->assertSee('Pembersihan saluran air sedang berlangsung.')
            ->assertSee('penanganan/progres-1.jpg', false)
            ->assertSee('Perbarui Progres')
            ->assertSee('Selesaikan Penanganan');

        // Status Selesai: riwayat hasil tampil, kedua form disembunyikan
        $laporanSelesai = Laporan::factory()->selesai()->create([
            'id_petugas' => $petugas->id_user,
        ]);
        ProgresPenanganan::factory()->selesai()->create([
            'id_laporan' => $laporanSelesai->id_laporan,
            'id_petugas' => $petugas->id_user,
            'catatan' => 'Perbaikan selesai dilakukan.',
            'hasil_penanganan' => 'Saluran air kembali lancar tanpa genangan.',
        ]);

        $this->actingAs($petugas)
            ->get(route('petugas.tugas.show', $laporanSelesai))
            ->assertOk()
            ->assertSee('Saluran air kembali lancar tanpa genangan.')
            ->assertSee('sehingga progres dan penyelesaian tidak dapat diubah lagi.')
            ->assertDontSee('Simpan Progres')
            ->assertDontSee('Selesaikan Penanganan');
    }

    // ---- Pembaruan Progres ----

    public function test_simpan_progres_pertama_mengubah_status_ditugaskan_ke_diproses_dan_menyimpan_foto(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->ditugaskan()->create(['id_petugas' => $petugas->id_user]);

        $serviceMata = $this->buatServiceMata();
        $this->app->instance(StatusLaporanService::class, $serviceMata);

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.progres', $laporan), [
                'catatan' => 'Tim tiba di lokasi dan mulai membongkar aspal yang rusak.',
                'foto' => [$this->foto('progres1.jpg'), $this->foto('progres2.png')],
            ])
            ->assertRedirect(route('petugas.tugas.show', $laporan))
            ->assertSessionHas('sukses', "Progres penanganan laporan {$laporan->nomor_tiket} berhasil disimpan.");

        $laporan->refresh();
        $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->id_status);

        $progres = ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->firstOrFail();
        $this->assertSame($petugas->id_user, (int) $progres->id_petugas);
        $this->assertSame(StatusLaporan::DIPROSES, (int) $progres->id_status);
        $this->assertSame('Tim tiba di lokasi dan mulai membongkar aspal yang rusak.', $progres->catatan);
        $this->assertNull($progres->hasil_penanganan);

        $this->assertSame(2, $progres->fotoBukti()->count());
        foreach ($progres->fotoBukti as $lampiran) {
            $this->assertSame(Lampiran::JENIS_BUKTI, $lampiran->jenis);
            $this->assertStringStartsWith('penanganan/'.$laporan->id_laporan.'/', $lampiran->file_path);
            Storage::disk('public')->assertExists($lampiran->file_path);
        }

        $this->assertCount(1, $serviceMata->riwayat);
        $this->assertSame(StatusLaporan::DIPROSES, $serviceMata->riwayat[0]['id_status']);
        $this->assertCount(1, $serviceMata->notifikasi);
    }

    public function test_simpan_progres_lanjutan_pada_status_diproses_tanpa_foto_berhasil(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->diproses()->create(['id_petugas' => $petugas->id_user]);

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.progres', $laporan), [
                'catatan' => 'Pemadatan lapisan dasar aspal sudah mencapai 80 persen.',
            ])
            ->assertRedirect(route('petugas.tugas.show', $laporan))
            ->assertSessionHas('sukses');

        $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->fresh()->id_status);
        $this->assertSame(1, ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->count());
        $this->assertSame(0, Lampiran::where('id_laporan', $laporan->id_laporan)->count());
    }

    public function test_simpan_progres_pada_status_selesai_ditolak_dengan_flash_gagal(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->selesai()->create(['id_petugas' => $petugas->id_user]);

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.progres', $laporan), [
                'catatan' => 'Mencoba menambah progres setelah laporan selesai.',
                'foto' => [$this->foto('tertolak.jpg')],
            ])
            ->assertRedirect(route('petugas.tugas.show', $laporan))
            ->assertSessionHas('gagal');

        $this->assertSame(StatusLaporan::SELESAI, (int) $laporan->fresh()->id_status);
        $this->assertSame(0, ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->count());
        $this->assertSame(0, Lampiran::where('id_laporan', $laporan->id_laporan)->count());
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    // ---- Penyelesaian Penanganan ----

    public function test_selesaikan_penanganan_mengubah_status_ke_selesai_dengan_hasil_dan_foto_bukti(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->diproses()->create(['id_petugas' => $petugas->id_user]);

        $serviceMata = $this->buatServiceMata();
        $this->app->instance(StatusLaporanService::class, $serviceMata);

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.selesai', $laporan), [
                'catatan' => 'Pengaspalan ulang selesai dan area dibersihkan.',
                'hasil_penanganan' => 'Lubang jalan sudah tertutup rata dan aman dilalui kendaraan.',
                'foto' => [$this->foto('selesai.jpg')],
            ])
            ->assertRedirect(route('petugas.tugas.show', $laporan))
            ->assertSessionHas('sukses', "Penanganan laporan {$laporan->nomor_tiket} berhasil diselesaikan.");

        $laporan->refresh();
        $this->assertSame(StatusLaporan::SELESAI, (int) $laporan->id_status);

        $progres = ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->firstOrFail();
        $this->assertSame(StatusLaporan::SELESAI, (int) $progres->id_status);
        $this->assertSame('Lubang jalan sudah tertutup rata dan aman dilalui kendaraan.', $progres->hasil_penanganan);

        $lampiran = $progres->fotoBukti()->firstOrFail();
        $this->assertSame(Lampiran::JENIS_BUKTI, $lampiran->jenis);
        Storage::disk('public')->assertExists($lampiran->file_path);

        $this->assertCount(1, $serviceMata->riwayat);
        $this->assertSame(StatusLaporan::SELESAI, $serviceMata->riwayat[0]['id_status']);
        $this->assertCount(1, $serviceMata->notifikasi);
    }

    public function test_selesaikan_laporan_ditugaskan_otomatis_mencatat_diproses_lalu_selesai_dan_menutup_jadwal(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->ditugaskan()->create(['id_petugas' => $petugas->id_user]);
        $jadwal = JadwalPenanganan::factory()->terjadwal()->create([
            'id_laporan' => $laporan->id_laporan,
            'id_petugas' => $petugas->id_user,
        ]);

        $serviceMata = $this->buatServiceMata();
        $this->app->instance(StatusLaporanService::class, $serviceMata);

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.selesai', $laporan), [
                'catatan' => 'Perbaikan langsung tuntas saat kunjungan pertama.',
                'hasil_penanganan' => 'Saluran air sudah bersih dan mengalir lancar.',
                'foto' => [$this->foto('langsung.jpg')],
            ])
            ->assertRedirect(route('petugas.tugas.show', $laporan))
            ->assertSessionHas('sukses');

        $this->assertSame(StatusLaporan::SELESAI, (int) $laporan->fresh()->id_status);
        $this->assertSame(
            [StatusLaporan::DIPROSES, StatusLaporan::SELESAI],
            array_column($serviceMata->riwayat, 'id_status'),
        );
        $this->assertSame(JadwalPenanganan::STATUS_SELESAI, $jadwal->fresh()->status);
    }

    public function test_selesaikan_laporan_yang_sudah_selesai_ditolak_dengan_flash_gagal(): void
    {
        $petugas = User::factory()->petugas()->create();

        foreach (['selesai'] as $state) {
            $laporan = Laporan::factory()->{$state}()->create(['id_petugas' => $petugas->id_user]);
            $statusAwal = (int) $laporan->id_status;

            $this->actingAs($petugas)
                ->post(route('petugas.tugas.selesai', $laporan), [
                    'catatan' => 'Catatan penyelesaian tidak valid untuk status ini.',
                    'hasil_penanganan' => 'Hasil penanganan yang tidak boleh tersimpan.',
                    'foto' => [$this->foto('gagal.jpg')],
                ])
                ->assertRedirect(route('petugas.tugas.show', $laporan))
                ->assertSessionHas('gagal');

            $this->assertSame($statusAwal, (int) $laporan->fresh()->id_status);
            $this->assertSame(0, ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->count());
            $this->assertSame(0, Lampiran::where('id_laporan', $laporan->id_laporan)->count());
        }

        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    // ---- Validasi Input & File ----

    public function test_validasi_simpan_progres_menolak_input_dan_file_tidak_valid(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->ditugaskan()->create(['id_petugas' => $petugas->id_user]);

        $this->actingAs($petugas)
            ->from(route('petugas.tugas.show', $laporan))
            ->post(route('petugas.tugas.progres', $laporan), ['catatan' => 'pendek'])
            ->assertRedirect(route('petugas.tugas.show', $laporan))
            ->assertSessionHasErrors(['catatan' => 'Catatan progres minimal 10 karakter.']);

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.progres', $laporan), [
                'catatan' => 'Catatan progres cukup panjang untuk pengujian.',
                'foto' => [
                    $this->foto('1.jpg'),
                    $this->foto('2.jpg'),
                    $this->foto('3.jpg'),
                    $this->foto('4.jpg'),
                ],
            ])
            ->assertSessionHasErrors(['foto' => 'Foto bukti maksimal 3 file.']);

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.progres', $laporan), [
                'catatan' => 'Catatan progres cukup panjang untuk pengujian.',
                'foto' => [UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')],
            ])
            ->assertSessionHasErrors('foto.0');

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.progres', $laporan), [
                'catatan' => 'Catatan progres cukup panjang untuk pengujian.',
                'foto' => [$this->foto('besar.jpg', 2500)],
            ])
            ->assertSessionHasErrors('foto.0');

        $this->assertSame(StatusLaporan::DITUGASKAN, (int) $laporan->fresh()->id_status);
    }

    public function test_validasi_selesaikan_menolak_tanpa_hasil_atau_tanpa_foto_bukti(): void
    {
        $petugas = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->diproses()->create(['id_petugas' => $petugas->id_user]);

        $this->actingAs($petugas)
            ->from(route('petugas.tugas.show', $laporan))
            ->post(route('petugas.tugas.selesai', $laporan), [
                'catatan' => '',
                'hasil_penanganan' => '',
            ])
            ->assertRedirect(route('petugas.tugas.show', $laporan))
            ->assertSessionHasErrors([
                'catatan' => 'Catatan penyelesaian wajib diisi.',
                'hasil_penanganan' => 'Hasil penanganan wajib diisi.',
                'foto' => 'Minimal satu foto bukti penanganan wajib diunggah.',
            ]);

        $this->actingAs($petugas)
            ->post(route('petugas.tugas.selesai', $laporan), [
                'catatan' => 'Catatan penyelesaian cukup panjang.',
                'hasil_penanganan' => 'Hasil penanganan sudah cukup panjang.',
                'foto' => [$this->foto('terlalu-besar.jpg', 2500)],
            ])
            ->assertSessionHasErrors('foto.0');

        $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->fresh()->id_status);
    }

    // ---- Otorisasi & Service Guard ----

    public function test_tamu_warga_admin_dan_petugas_lain_tidak_berhak_mengakses_atau_mengubah_tugas(): void
    {
        $petugasPemilik = User::factory()->petugas()->create();
        $petugasLain = User::factory()->petugas()->create();
        $laporan = Laporan::factory()->diproses()->create(['id_petugas' => $petugasPemilik->id_user]);

        // Tamu -> redirect login
        $this->get(route('petugas.tugas.show', $laporan))->assertRedirect(route('login'));
        $this->post(route('petugas.tugas.progres', $laporan), [])->assertRedirect(route('login'));
        $this->post(route('petugas.tugas.selesai', $laporan), [])->assertRedirect(route('login'));

        // Warga, Admin, dan Petugas lain -> 403
        foreach ([User::factory()->warga()->create(), User::factory()->admin()->create(), $petugasLain] as $user) {
            $this->actingAs($user)->get(route('petugas.tugas.show', $laporan))->assertForbidden();
            $this->actingAs($user)->post(route('petugas.tugas.progres', $laporan), [
                'catatan' => 'Catatan progres dari pengguna tidak berwenang.',
            ])->assertForbidden();
            $this->actingAs($user)->post(route('petugas.tugas.selesai', $laporan), [
                'catatan' => 'Catatan selesai dari pengguna tidak berwenang.',
                'hasil_penanganan' => 'Hasil selesai dari pengguna tidak berwenang.',
                'foto' => [$this->foto('ilegal.jpg')],
            ])->assertForbidden();
        }

        $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->fresh()->id_status);
        $this->assertSame(0, ProgresPenanganan::count());
    }

    public function test_service_mulai_proses_dan_selesaikan_menolak_user_bukan_petugas_atau_bukan_pemilik(): void
    {
        $service = new StatusLaporanService;
        $petugasPemilik = User::factory()->petugas()->create();
        $petugasLain = User::factory()->petugas()->create();
        $admin = User::factory()->admin()->create();
        $laporan = Laporan::factory()->ditugaskan()->create(['id_petugas' => $petugasPemilik->id_user]);

        try {
            $service->mulaiProses($laporan, $admin);
            $this->fail('Seharusnya melempar InvalidArgumentException untuk non-petugas.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('Pengguna yang dipilih bukan petugas.', $e->getMessage());
        }

        try {
            $service->mulaiProses($laporan, $petugasLain);
            $this->fail('Seharusnya melempar InvalidArgumentException untuk petugas lain.');
        } catch (InvalidArgumentException $e) {
            $this->assertSame('Laporan ini bukan tugas petugas yang bersangkutan.', $e->getMessage());
        }

        try {
            $service->selesaikan($laporan, $petugasPemilik);
            $this->fail('Seharusnya melempar TransisiStatusTidakValid dari Ditugaskan ke Selesai.');
        } catch (TransisiStatusTidakValid) {
            $this->assertSame(StatusLaporan::DITUGASKAN, (int) $laporan->fresh()->id_status);
        }
    }

    // ---- Seeder ----

    public function test_progres_penanganan_seeder_aman_dijalankan_berulang(): void
    {
        $this->seed(UserSeeder::class);
        $this->seed(WilayahSeeder::class);
        $this->seed(KategoriMasalahSeeder::class);
        $this->seed(PrioritasSeeder::class);
        $this->seed(UnitPenangananSeeder::class);

        $this->seed(ProgresPenangananSeeder::class);
        $this->seed(ProgresPenangananSeeder::class);

        $this->assertSame(2, ProgresPenanganan::count());
        $this->assertSame(2, Lampiran::where('jenis', Lampiran::JENIS_BUKTI)->count());
        $this->assertSame(1, Laporan::where('id_status', StatusLaporan::DIPROSES)->count());
        $this->assertSame(1, Laporan::where('id_status', StatusLaporan::SELESAI)->count());
    }
}
