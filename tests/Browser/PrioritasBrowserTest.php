<?php

namespace Tests\Browser;

use App\Models\Prioritas;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-03 (Lutfi): Admin mengelola tingkat prioritas penanganan laporan.
 */
class PrioritasBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    protected function tearDown(): void
    {
        // Prioritas yang dibuat lewat browser tidak tercatat di $dataUji.
        Prioritas::where('nama_prioritas', 'like', $this->penanda.'%')->delete();

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    /**
     * Matikan validasi HTML5 agar validasi server yang diuji.
     */
    private function tanpaValidasiBrowser(Browser $browser): Browser
    {
        $browser->script("document.querySelectorAll('form').forEach(function (f) { f.noValidate = true; });");

        return $browser;
    }

    public function test_admin_menambah_mengubah_dan_menghapus_prioritas(): void
    {
        $admin = $this->buatUser('admin');
        $nama = $this->penanda.' Darurat';
        $namaBaru = $this->penanda.' Sangat Darurat';
        $kriteria = 'Membahayakan keselamatan pengguna jalan dalam 24 jam.';

        $this->browse(function (Browser $browser) use ($admin, $nama, $namaBaru, $kriteria) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/prioritas')
                ->assertSee('Prioritas')
                ->clickLink('+ Tambah Prioritas')
                ->waitForLocation('/admin/prioritas/create')
                ->type('nama_prioritas', $nama)
                ->type('kriteria', $kriteria)
                ->press('Simpan')
                ->waitForText('Prioritas berhasil ditambahkan.')
                ->assertPathIs('/admin/prioritas');

            $prioritas = Prioritas::where('nama_prioritas', $nama)->firstOrFail();
            $this->assertSame($kriteria, $prioritas->kriteria);

            // Cari lalu ubah
            $browser->type('cari', $this->penanda)
                ->press('Cari')
                ->waitForText($nama)
                ->assertSeeIn('tbody', $kriteria)
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($prioritas) {
                    $tabel->click('a[href$="/admin/prioritas/'.$prioritas->id_prioritas.'/edit"]');
                })
                ->waitForText('Ubah Prioritas')
                ->assertInputValue('nama_prioritas', $nama)
                ->assertInputValue('kriteria', $kriteria)
                ->type('nama_prioritas', $namaBaru)
                ->press('Simpan')
                ->waitForText('Prioritas berhasil diperbarui.');

            $this->assertSame($namaBaru, $prioritas->fresh()->nama_prioritas);

            // Hapus dengan modal konfirmasi
            $browser->visit('/admin/prioritas?cari='.urlencode($this->penanda))
                ->assertSee($namaBaru)
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($prioritas) {
                    $tabel->click('button[data-hapus-url$="/admin/prioritas/'.$prioritas->id_prioritas.'"]');
                })
                ->waitFor('#modal-hapus-prioritas[open]')
                ->within('#modal-hapus-prioritas', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('Prioritas berhasil dihapus.')
                ->assertDontSee($namaBaru);

            $this->assertNull($prioritas->fresh());
        });
    }

    public function test_membatalkan_konfirmasi_hapus_tidak_menghapus_prioritas(): void
    {
        $admin = $this->buatUser('admin');
        $prioritas = $this->catat(Prioritas::factory()->create([
            'nama_prioritas' => $this->penanda.' Batal',
        ]));

        $this->browse(function (Browser $browser) use ($admin, $prioritas) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/prioritas?cari='.urlencode($prioritas->nama_prioritas))
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($prioritas) {
                    $tabel->click('button[data-hapus-url$="/admin/prioritas/'.$prioritas->id_prioritas.'"]');
                })
                ->waitFor('#modal-hapus-prioritas[open]')
                ->within('#modal-hapus-prioritas', function (Browser $modal) {
                    $modal->press('Batal');
                })
                ->assertPathIs('/admin/prioritas')
                ->assertSee($prioritas->nama_prioritas)
                ->assertDontSee('Prioritas berhasil dihapus.');
        });

        $this->assertNotNull($prioritas->fresh());
    }

    public function test_nama_prioritas_kosong_dan_duplikat_ditolak(): void
    {
        $admin = $this->buatUser('admin');
        $prioritas = $this->catat(Prioritas::factory()->create([
            'nama_prioritas' => $this->penanda.' Tinggi',
        ]));

        $this->browse(function (Browser $browser) use ($admin, $prioritas) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/prioritas/create');

            $this->tanpaValidasiBrowser($browser)
                ->press('Simpan')
                ->waitForText('Nama prioritas wajib diisi.')
                ->assertPathIs('/admin/prioritas/create')
                ->type('nama_prioritas', $prioritas->nama_prioritas)
                ->press('Simpan')
                ->waitForText('Nama prioritas sudah digunakan.')
                ->assertPathIs('/admin/prioritas/create');
        });

        $this->assertSame(1, Prioritas::where('nama_prioritas', $prioritas->nama_prioritas)->count());
    }

    public function test_menyimpan_ulang_dengan_nama_sendiri_tidak_dianggap_duplikat(): void
    {
        $admin = $this->buatUser('admin');
        $prioritas = $this->catat(Prioritas::factory()->create([
            'nama_prioritas' => $this->penanda.' Sedang',
            'kriteria' => 'Kriteria lama.',
        ]));

        $this->browse(function (Browser $browser) use ($admin, $prioritas) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/prioritas/'.$prioritas->id_prioritas.'/edit')
                ->type('kriteria', 'Ditangani paling lambat tiga hari kerja.')
                ->press('Simpan')
                ->waitForText('Prioritas berhasil diperbarui.')
                ->assertDontSee('Nama prioritas sudah digunakan.');
        });

        $this->assertSame('Ditangani paling lambat tiga hari kerja.', $prioritas->fresh()->kriteria);
    }

    public function test_halaman_prioritas_tidak_bisa_diakses_petugas(): void
    {
        $petugas = $this->buatUser('petugas');

        $this->browse(function (Browser $browser) use ($petugas) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/admin/prioritas')
                ->assertSee('403');
        });
    }
}
