<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-09 (Lutfi): Petugas melihat daftar "Tugas Saya" beserta ringkasan, pencarian, dan filter status.
 */
class TugasSayaBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    /**
     * @param  array<string, mixed>  $master
     */
    private function buatTugas(string $status, User $warga, User $petugas, array $master, string $judul): Laporan
    {
        return Laporan::factory()->{$status}()->create([
            'id_pelapor' => $warga->id_user,
            'id_petugas' => $petugas->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'judul' => $judul,
        ]);
    }

    /**
     * @return array<string, string> label kartu => angka
     */
    private function bacaKartuRingkasan(Browser $browser): array
    {
        return $browser->script(<<<'JS'
            var hasil = {};
            document.querySelectorAll('a[href*="/petugas/tugas?status="]').forEach(function (kartu) {
                var label = kartu.querySelector('span').textContent.trim();
                hasil[label] = kartu.querySelector('p').textContent.trim();
            });
            return hasil;
        JS)[0];
    }

    public function test_petugas_melihat_ringkasan_dan_daftar_tugas_miliknya_saja(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $petugasLain = $this->buatUser('petugas');
        $master = $this->buatDataMaster();

        $ditugaskan = $this->buatTugas('ditugaskan', $warga, $petugas, $master, $this->penanda.' Got mampet');
        $diproses = $this->buatTugas('diproses', $warga, $petugas, $master, $this->penanda.' Trotoar retak');
        $selesai = $this->buatTugas('selesai', $warga, $petugas, $master, $this->penanda.' Lampu mati');
        $milikLain = $this->buatTugas('ditugaskan', $warga, $petugasLain, $master, $this->penanda.' Tugas orang lain');

        $this->browse(function (Browser $browser) use ($petugas, $ditugaskan, $diproses, $selesai, $milikLain) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->clickLink('Tugas Saya')
                ->waitForLocation('/petugas/tugas')
                ->assertSee('Tugas Saya')
                ->assertSee($ditugaskan->nomor_tiket)
                ->assertSee($diproses->judul)
                ->assertSee($selesai->judul)
                ->assertDontSee($milikLain->judul);

            $this->assertEquals(
                ['Ditugaskan' => '1', 'Diproses' => '1', 'Selesai' => '1'],
                $this->bacaKartuRingkasan($browser)
            );

            // Tugas selesai diletakkan paling bawah
            $urutanJudul = $browser->script(<<<'JS'
                return Array.from(document.querySelectorAll('tbody a[href*="/petugas/tugas/"]'))
                    .map(function (a) { return a.textContent.trim(); })
                    .filter(function (teks) { return teks !== 'Detail'; });
            JS)[0];
            $this->assertSame($selesai->judul, end($urutanJudul));
        });
    }

    public function test_kartu_ringkasan_dan_filter_status_menyaring_tugas(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();

        $ditugaskan = $this->buatTugas('ditugaskan', $warga, $petugas, $master, $this->penanda.' Pohon tumbang');
        $diproses = $this->buatTugas('diproses', $warga, $petugas, $master, $this->penanda.' Jalan amblas');

        $this->browse(function (Browser $browser) use ($petugas, $ditugaskan, $diproses) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas')
                // Klik kartu "Diproses"
                ->click('a[href$="/petugas/tugas?status='.$diproses->id_status.'"]')
                ->waitUntilMissingText($ditugaskan->judul)
                ->assertSelected('status', (string) $diproses->id_status)
                ->assertSee($diproses->judul)
                // Filter lewat dropdown
                ->select('status', (string) $ditugaskan->id_status)
                ->press('Filter')
                ->waitUntilMissingText($diproses->judul)
                ->assertSee($ditugaskan->judul)
                ->clickLink('Reset')
                ->assertPathIs('/petugas/tugas')
                ->assertSee($ditugaskan->judul)
                ->assertSee($diproses->judul);
        });
    }

    public function test_pencarian_nomor_tiket_judul_dan_hasil_kosong(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();

        $tugasA = $this->buatTugas('ditugaskan', $warga, $petugas, $master, $this->penanda.' Halte rusak');
        $tugasB = $this->buatTugas('diproses', $warga, $petugas, $master, $this->penanda.' Marka pudar');

        $this->browse(function (Browser $browser) use ($petugas, $tugasA, $tugasB) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas')
                // Nomor tiket
                ->type('cari', $tugasA->nomor_tiket)
                ->press('Filter')
                ->waitUntilMissingText($tugasB->judul)
                ->assertSee($tugasA->judul)
                // Sebagian judul
                ->type('cari', 'Marka pudar')
                ->press('Filter')
                ->waitUntilMissingText($tugasA->judul)
                ->assertSee($tugasB->judul)
                // Tidak ada hasil
                ->visit('/petugas/tugas?cari='.urlencode('tidak-ada-'.$this->penanda))
                ->assertSee('Belum ada tugas yang sesuai dengan filter.');
        });
    }

    public function test_detail_tugas_petugas_lain_ditolak_dan_admin_tidak_bisa_membuka_tugas(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $petugasLain = $this->buatUser('petugas');
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $tugas = $this->buatTugas('ditugaskan', $warga, $petugasLain, $master, $this->penanda.' Bukan tugas saya');

        $this->browse(function (Browser $browser) use ($petugas, $admin, $tugas) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas/'.$tugas->id_laporan)
                ->assertSee('403')
                ->assertDontSee($tugas->judul);

            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/petugas/tugas')
                ->assertSee('403');
        });
    }
}
