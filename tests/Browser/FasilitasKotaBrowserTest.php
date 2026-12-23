<?php

namespace Tests\Browser;

use App\Models\FasilitasKota;
use App\Models\Wilayah;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-03 (Lutfi): Admin mengelola data fasilitas kota per kelurahan.
 */
class FasilitasKotaBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    protected function tearDown(): void
    {
        // Fasilitas yang dibuat lewat browser dihapus sebelum wilayah uji.
        FasilitasKota::where('nama_fasilitas', 'like', $this->penanda.'%')->delete();

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    /**
     * Pilih kecamatan lalu tunggu dropdown kelurahan dimuat via fetch API.
     */
    private function pilihWilayah(Browser $browser, Wilayah $kecamatan, Wilayah $kelurahan): Browser
    {
        return $browser->select('id_kecamatan', (string) $kecamatan->id_wilayah)
            ->waitFor('#id_wilayah option[value="'.$kelurahan->id_wilayah.'"]')
            ->select('id_wilayah', (string) $kelurahan->id_wilayah);
    }

    public function test_admin_menambah_mengubah_dan_menghapus_fasilitas_kota(): void
    {
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $nama = $this->penanda.' Taman Balai Kota';

        $this->browse(function (Browser $browser) use ($admin, $master, $nama) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/fasilitas')
                ->assertSee('Fasilitas Kota')
                ->clickLink('+ Tambah Fasilitas')
                ->waitForText('Tambah Fasilitas Kota')
                // Kelurahan terkunci sebelum kecamatan dipilih
                ->assertDisabled('#id_wilayah')
                ->type('nama_fasilitas', $nama)
                ->select('jenis', 'Taman');

            $this->pilihWilayah($browser, $master['kecamatan'], $master['kelurahan'])
                ->type('alamat', 'Jl. Merdeka No. 1')
                ->press('Simpan')
                ->waitForText('Fasilitas kota berhasil ditambahkan.')
                ->assertPathIs('/admin/fasilitas');

            $fasilitas = FasilitasKota::where('nama_fasilitas', $nama)->firstOrFail();
            $this->assertSame((int) $master['kelurahan']->id_wilayah, (int) $fasilitas->id_wilayah);
            $this->assertSame('Taman', $fasilitas->jenis);

            // Daftar menampilkan kelurahan dan kecamatan induk
            $browser->visit('/admin/fasilitas?cari='.urlencode($this->penanda))
                ->assertSeeIn('tbody', $nama)
                ->assertSeeIn('tbody', 'Taman')
                ->assertSeeIn('tbody', $master['kelurahan']->nama_wilayah)
                ->assertSeeIn('tbody', $master['kecamatan']->nama_wilayah)
                // Form ubah memuat ulang kecamatan & kelurahan terpilih
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($fasilitas) {
                    $tabel->click('a[href$="/admin/fasilitas/'.$fasilitas->id_fasilitas.'/edit"]');
                })
                ->waitForText('Ubah Fasilitas Kota')
                ->assertSelected('id_kecamatan', (string) $master['kecamatan']->id_wilayah)
                ->waitFor('#id_wilayah option[value="'.$master['kelurahan']->id_wilayah.'"]')
                ->assertSelected('id_wilayah', (string) $master['kelurahan']->id_wilayah)
                ->assertInputValue('alamat', 'Jl. Merdeka No. 1')
                ->type('alamat', 'Jl. Merdeka No. 10')
                ->press('Simpan')
                ->waitForText('Fasilitas kota berhasil diperbarui.');

            $this->assertSame('Jl. Merdeka No. 10', $fasilitas->fresh()->alamat);

            // Hapus dengan modal konfirmasi
            $browser->visit('/admin/fasilitas?cari='.urlencode($this->penanda))
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($fasilitas) {
                    $tabel->click('button[data-hapus-url$="/admin/fasilitas/'.$fasilitas->id_fasilitas.'"]');
                })
                ->waitFor('#modal-hapus-fasilitas[open]')
                ->within('#modal-hapus-fasilitas', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('Fasilitas kota berhasil dihapus.')
                ->assertDontSee($nama);

            $this->assertNull($fasilitas->fresh());
        });
    }

    public function test_form_fasilitas_kosong_ditolak_dengan_pesan_indonesia(): void
    {
        $admin = $this->buatUser('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/fasilitas/create');

            // Matikan validasi HTML5 agar validasi server yang diuji
            $browser->script("document.querySelectorAll('form').forEach(function (f) { f.noValidate = true; });");

            $browser->press('Simpan')
                ->waitForText('Nama fasilitas wajib diisi.')
                ->assertSee('Jenis fasilitas wajib dipilih.')
                ->assertSee('Kelurahan wajib dipilih.')
                ->assertSee('Alamat wajib diisi.')
                ->assertPathIs('/admin/fasilitas/create');
        });
    }

    public function test_kecamatan_tidak_bisa_dipakai_sebagai_wilayah_fasilitas(): void
    {
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $nama = $this->penanda.' Halte Salah Wilayah';

        $this->browse(function (Browser $browser) use ($admin, $master, $nama) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/fasilitas/create')
                ->type('nama_fasilitas', $nama)
                ->select('jenis', 'Halte')
                ->type('alamat', 'Jl. Uji No. 2');

            // Paksa id kecamatan sebagai id_wilayah (memanipulasi DOM)
            $idKecamatan = $master['kecamatan']->id_wilayah;
            $browser->script(<<<JS
                var pilihan = document.getElementById('id_wilayah');
                pilihan.disabled = false;
                pilihan.innerHTML = '<option value="{$idKecamatan}" selected>Kecamatan</option>';
            JS);

            $browser->press('Simpan')
                ->waitForText('Kelurahan tidak valid. Pilih wilayah tingkat kelurahan.')
                // Nilai input sebelumnya dipertahankan
                ->assertInputValue('nama_fasilitas', $nama)
                ->assertSelected('jenis', 'Halte');
        });

        $this->assertFalse(FasilitasKota::where('nama_fasilitas', $nama)->exists());
    }

    public function test_filter_kecamatan_dan_jenis_menyaring_daftar_fasilitas(): void
    {
        $admin = $this->buatUser('admin');
        $masterA = $this->buatDataMaster();
        $kecamatanB = $this->catat(Wilayah::factory()->create(['nama_wilayah' => $this->penanda.' Kecamatan B']));
        $kelurahanB = $this->catat(Wilayah::factory()->kelurahan($kecamatanB)->create(['nama_wilayah' => $this->penanda.' Kelurahan B']));

        $taman = $this->catat(FasilitasKota::factory()->create([
            'id_wilayah' => $masterA['kelurahan']->id_wilayah,
            'jenis' => 'Taman',
            'nama_fasilitas' => $this->penanda.' Taman A',
        ]));
        $halte = $this->catat(FasilitasKota::factory()->create([
            'id_wilayah' => $kelurahanB->id_wilayah,
            'jenis' => 'Halte',
            'nama_fasilitas' => $this->penanda.' Halte B',
        ]));

        $this->browse(function (Browser $browser) use ($admin, $kecamatanB, $taman, $halte) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/fasilitas?cari='.urlencode($this->penanda))
                ->assertSee($taman->nama_fasilitas)
                ->assertSee($halte->nama_fasilitas)
                // Filter kecamatan
                ->select('kecamatan', (string) $kecamatanB->id_wilayah)
                ->press('Cari')
                ->waitUntilMissingText($taman->nama_fasilitas)
                ->assertSee($halte->nama_fasilitas)
                // Filter jenis
                ->visit('/admin/fasilitas?jenis=Taman&cari='.urlencode($this->penanda))
                ->assertSelected('jenis', 'Taman')
                ->assertSee($taman->nama_fasilitas)
                ->assertDontSee($halte->nama_fasilitas)
                ->clickLink('Reset')
                ->assertPathIs('/admin/fasilitas')
                ->assertQueryStringMissing('jenis');
        });
    }
}
