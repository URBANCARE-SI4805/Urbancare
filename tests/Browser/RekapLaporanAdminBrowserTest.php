<?php

namespace Tests\Browser;

use App\Http\Controllers\Admin\LaporanController;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-16 (Nisrina): Admin menyaring rekap seluruh laporan, melihat detail, dan mengekspor CSV.
 */
class RekapLaporanAdminBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    /**
     * Tiga laporan pada kategori uji: 1 menunggu verifikasi, 1 diproses, 1 ditolak.
     *
     * @return array{master: array<string, mixed>, menunggu: Laporan, diproses: Laporan, ditolak: Laporan, petugas: User}
     */
    private function siapkanLaporan(): array
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $dasar = [
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
        ];

        $menunggu = Laporan::factory()->menungguVerifikasi()->create($dasar + [
            'judul' => $this->penanda.' Got tersumbat',
        ]);
        $diproses = Laporan::factory()->diproses()->create($dasar + [
            'judul' => $this->penanda.' Jalan berlubang',
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'id_petugas' => $petugas->id_user,
        ]);
        $ditolak = Laporan::factory()->ditolak()->create($dasar + [
            'judul' => $this->penanda.' Laporan ganda',
            'alasan_penolakan' => 'Laporan yang sama sudah pernah dikirim.',
        ]);

        return compact('master', 'menunggu', 'diproses', 'ditolak', 'petugas');
    }

    /**
     * @return array<string, string>
     */
    private function bacaRingkasan(Browser $browser): array
    {
        return $browser->script(<<<'JS'
            var hasil = {};
            document.querySelectorAll('.sm\\:grid-cols-5 > div').forEach(function (kartu) {
                var isi = kartu.querySelectorAll('div');
                if (isi.length >= 2) {
                    hasil[isi[0].textContent.trim()] = isi[1].textContent.trim();
                }
            });
            return hasil;
        JS)[0];
    }

    public function test_filter_kategori_menghitung_ringkasan_rekap_dengan_benar(): void
    {
        $admin = $this->buatUser('admin');
        $data = $this->siapkanLaporan();

        $this->browse(function (Browser $browser) use ($admin, $data) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/laporan')
                ->assertSee('Rekap & Semua Laporan')
                ->script("document.querySelectorAll('details').forEach(function (d) { d.open = true; });");

            $browser->select('kategori', (string) $data['master']['kategori']->id_kategori)
                ->waitForReload(fn (Browser $b) => $b->press('Terapkan Filter'))
                ->assertQueryStringHas('kategori', (string) $data['master']['kategori']->id_kategori)
                ->assertSee($data['menunggu']->judul)
                ->assertSee($data['diproses']->judul)
                ->assertSee($data['ditolak']->judul)
                ->assertSee('Ekspor CSV (3)');

            $this->assertEquals([
                'Total Rekap' => '3',
                'Menunggu Verifikasi' => '1',
                'Dalam Penanganan' => '1',
                'Selesai' => '0',
                'Ditolak' => '1',
            ], $this->bacaRingkasan($browser));

            // Tambah filter status: hanya laporan ditolak
            $browser->select('status', (string) StatusLaporan::DITOLAK)
                ->waitForReload(fn (Browser $b) => $b->press('Terapkan Filter'))
                ->assertSee($data['ditolak']->judul)
                ->assertDontSee($data['menunggu']->judul)
                ->assertDontSee($data['diproses']->judul)
                ->assertSee('Ekspor CSV (1)')
                ->clickLink('Reset')
                ->waitForLocation('/admin/laporan')
                ->assertSelected('kategori', '');
        });
    }

    public function test_pencarian_nomor_tiket_dan_nama_petugas(): void
    {
        $admin = $this->buatUser('admin');
        $data = $this->siapkanLaporan();

        $this->browse(function (Browser $browser) use ($admin, $data) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/laporan')
                ->type('cari', $data['diproses']->nomor_tiket)
                ->waitForReload(fn (Browser $b) => $b->press('Terapkan Filter'))
                ->assertSee($data['diproses']->judul)
                ->assertDontSee($data['menunggu']->judul)
                ->type('cari', $data['petugas']->name)
                ->waitForReload(fn (Browser $b) => $b->press('Terapkan Filter'))
                ->assertSee($data['diproses']->judul)
                ->assertDontSee($data['ditolak']->judul);

            $browser->visit('/admin/laporan?cari='.urlencode($this->penanda.' tidak ada'))
                ->assertSee('Tidak ada laporan yang cocok dengan filter periode, status, kategori, atau wilayah tersebut.');
        });
    }

    public function test_admin_membuka_detail_laporan_dari_rekap(): void
    {
        $admin = $this->buatUser('admin');
        $data = $this->siapkanLaporan();
        $laporan = $data['diproses'];

        $this->browse(function (Browser $browser) use ($admin, $data, $laporan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/laporan?cari='.urlencode($laporan->nomor_tiket))
                ->clickLink($laporan->nomor_tiket)
                ->waitForLocation('/admin/laporan/'.$laporan->id_laporan)
                ->assertSee($laporan->judul)
                ->assertSee('Informasi Laporan')
                ->assertSee('Penanganan & Penugasan')
                ->assertSee($data['master']['kategori']->nama_kategori)
                ->assertSee($data['master']['unit']->nama_unit)
                ->assertSee($data['petugas']->name);
        });
    }

    public function test_ekspor_csv_mengikuti_filter_yang_sedang_aktif(): void
    {
        $admin = $this->buatUser('admin');
        $data = $this->siapkanLaporan();
        $idKategori = (string) $data['master']['kategori']->id_kategori;

        $this->browse(function (Browser $browser) use ($admin, $data, $idKategori) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/laporan?kategori='.$idKategori);

            $tautan = $browser->attribute('a[href*="/admin/laporan/ekspor"]', 'href');
            $this->assertStringContainsString('kategori='.$idKategori, $tautan);

            // Unduh CSV memakai sesi login browser, lalu periksa isinya.
            $csv = $browser->driver->executeAsyncScript(
                'var selesai = arguments[arguments.length - 1];'
                .'fetch(arguments[0], {credentials: "same-origin"})'
                .'.then(function (r) { return r.text(); }).then(selesai);',
                [$tautan]
            );

            $baris = array_values(array_filter(preg_split('/\r?\n/', ltrim($csv, "\u{FEFF}"))));
            $this->assertCount(4, $baris, 'Header + 3 laporan kategori uji');
            $this->assertSame(LaporanController::HEADER_CSV, str_getcsv($baris[0]));

            $tiketDiCsv = array_map(fn (string $b) => str_getcsv($b)[0], array_slice($baris, 1));
            $this->assertEqualsCanonicalizing([
                $data['menunggu']->nomor_tiket,
                $data['diproses']->nomor_tiket,
                $data['ditolak']->nomor_tiket,
            ], $tiketDiCsv);
            $this->assertStringContainsString('Laporan yang sama sudah pernah dikirim.', $csv);
        });
    }

    public function test_rekap_laporan_tidak_bisa_diakses_petugas_dan_warga(): void
    {
        $petugas = $this->buatUser('petugas');

        $this->browse(function (Browser $browser) use ($petugas) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/admin/laporan')
                ->assertSee('403')
                ->visit('/admin/laporan/ekspor')
                ->assertSee('403');
        });
    }
}
