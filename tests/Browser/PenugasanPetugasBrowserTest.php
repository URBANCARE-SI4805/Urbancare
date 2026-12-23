<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-07 (Rafli): Admin menugaskan / mengganti petugas, dan petugas memantau tugas di dashboard.
 */
class PenugasanPetugasBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    /**
     * @param  array<string, mixed>  $master
     * @param  array<string, mixed>  $atribut
     */
    private function buatLaporan(string $state, User $warga, array $master, string $judul, array $atribut = []): Laporan
    {
        return Laporan::factory()->{$state}()->create(array_merge([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'judul' => $judul,
        ], $atribut));
    }

    public function test_admin_menugaskan_petugas_dan_petugas_melihatnya_di_dashboard(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporan('diverifikasi', $warga, $master, $this->penanda.' Lampu jalan padam');

        $this->browse(function (Browser $browser) use ($admin, $petugas, $laporan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/penugasan?cari='.urlencode($laporan->judul))
                ->assertSee('Belum Ditugaskan')
                ->assertSee($laporan->nomor_tiket)
                ->assertSee($laporan->judul)
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($laporan) {
                    $tabel->click('a[href$="/admin/penugasan/'.$laporan->id_laporan.'"]');
                })
                ->waitForText('Detail Penugasan')
                ->assertPathIs('/admin/penugasan/'.$laporan->id_laporan)
                ->assertSee('Tugaskan Petugas')
                // Tanpa memilih petugas ditolak validasi
                ->press('Tugaskan Petugas')
                ->waitForText('Petugas wajib dipilih.')
                ->select('id_petugas', $petugas->id_user)
                ->press('Tugaskan Petugas')
                ->waitForText("Laporan {$laporan->nomor_tiket} ditugaskan kepada {$petugas->name}.")
                ->assertPathIs('/admin/penugasan')
                ->assertDontSee($laporan->judul)
                // Pindah ke tab Sudah Ditugaskan
                ->visit('/admin/penugasan?tab=sudah&cari='.urlencode($laporan->judul))
                ->assertSee($laporan->judul)
                ->assertSee($petugas->name)
                ->assertSeeLink('Ganti Petugas');

            $laporan->refresh();
            $this->assertSame(StatusLaporan::DITUGASKAN, (int) $laporan->id_status);
            $this->assertSame((int) $petugas->id_user, (int) $laporan->id_petugas);

            // Petugas melihat tugas barunya di dashboard
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->assertSee('Dashboard Petugas')
                ->assertSee('Selamat datang, '.$petugas->name)
                ->assertSee('Tugas Aktif')
                ->assertSee($laporan->nomor_tiket)
                ->assertSee($laporan->judul)
                ->assertSee($laporan->wilayah->nama_wilayah)
                ->assertSee('Ditugaskan');
        });
    }

    public function test_admin_mengganti_petugas_dan_tugas_pindah_ke_petugas_baru(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $petugasLama = $this->buatUser('petugas');
        $petugasBaru = $this->catat(User::factory()->petugas()->create([
            'name' => $this->penanda.' Petugas Pengganti',
        ]));
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporan('ditugaskan', $warga, $master, $this->penanda.' Trotoar retak', [
            'id_petugas' => $petugasLama->id_user,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $petugasLama, $petugasBaru, $laporan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/penugasan/'.$laporan->id_laporan)
                ->assertSee('Petugas Saat Ini')
                ->assertSee($petugasLama->name)
                ->assertSelected('id_petugas', (string) $petugasLama->id_user)
                ->select('id_petugas', $petugasBaru->id_user)
                ->press('Ganti Petugas')
                ->waitForText("Petugas laporan {$laporan->nomor_tiket} diganti menjadi {$petugasBaru->name}.");

            $this->assertSame((int) $petugasBaru->id_user, (int) $laporan->fresh()->id_petugas);
            $this->assertSame(StatusLaporan::DITUGASKAN, (int) $laporan->fresh()->id_status);

            // Petugas lama tidak lagi melihat tugas tersebut
            $this->masukSebagai($browser, $petugasLama, '/petugas/dashboard')
                ->assertDontSee($laporan->judul)
                ->assertSee('Belum ada tugas aktif untuk Anda.');

            // Petugas baru melihat tugas tersebut
            $this->masukSebagai($browser, $petugasBaru, '/petugas/dashboard')
                ->assertSee($laporan->judul);
        });
    }

    public function test_laporan_yang_sudah_diproses_tidak_bisa_ditugaskan_ulang(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatLaporan('diproses', $warga, $master, $this->penanda.' Jembatan rusak', [
            'id_petugas' => $petugas->id_user,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $laporan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/penugasan/'.$laporan->id_laporan)
                ->assertSee('Diproses')
                ->assertSee('tidak dapat ditugaskan atau diganti petugasnya')
                ->assertMissing('#id_petugas');
        });
    }

    public function test_dashboard_petugas_menampilkan_jumlah_tugas_per_status(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $milikPetugas = ['id_petugas' => $petugas->id_user];

        $this->buatLaporan('ditugaskan', $warga, $master, $this->penanda.' Tugas A', $milikPetugas);
        $this->buatLaporan('ditugaskan', $warga, $master, $this->penanda.' Tugas B', $milikPetugas);
        $this->buatLaporan('diproses', $warga, $master, $this->penanda.' Tugas C', $milikPetugas);
        $selesai = $this->buatLaporan('selesai', $warga, $master, $this->penanda.' Tugas D', $milikPetugas);

        $this->browse(function (Browser $browser) use ($petugas, $selesai) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard');

            $kartu = $browser->script(<<<'JS'
                return Array.from(document.querySelectorAll('.sm\\:grid-cols-3 > a')).map(function (el) {
                    return [el.querySelector('span.mt-4').textContent.trim(), el.querySelector('p').textContent.trim()];
                });
            JS)[0];

            $this->assertSame([
                ['Ditugaskan', '2'],
                ['Diproses', '1'],
                ['Selesai', '1'],
            ], $kartu);

            // Laporan Selesai tidak muncul di tabel tugas aktif
            $browser->within('table', function (Browser $tabel) use ($selesai) {
                $tabel->assertSee($this->penanda.' Tugas A')
                    ->assertSee($this->penanda.' Tugas C')
                    ->assertDontSee($selesai->judul);
            });
        });
    }

    public function test_halaman_penugasan_tidak_bisa_diakses_petugas(): void
    {
        $petugas = $this->buatUser('petugas');

        $this->browse(function (Browser $browser) use ($petugas) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/admin/penugasan')
                ->assertSee('403');
        });
    }
}
