<?php

namespace Tests\Browser;

use App\Models\KategoriMasalah;
use App\Models\Wilayah;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-02 (Rafli): Admin mengelola wilayah (kecamatan/kelurahan) dan kategori masalah.
 */
class WilayahDanKategoriBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    public function test_admin_menambah_mengubah_dan_menghapus_kategori(): void
    {
        $admin = $this->buatUser('admin');
        $nama = $this->penanda.' Drainase';
        $namaBaru = $this->penanda.' Drainase Kota';

        $this->browse(function (Browser $browser) use ($admin, $nama, $namaBaru) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/kategori')
                ->assertSee('Kategori Masalah')
                ->clickLink('+ Tambah Kategori')
                ->waitForText('Tambah Kategori Masalah')
                ->type('nama_kategori', $nama)
                ->type('deskripsi', 'Saluran air tersumbat atau rusak.')
                ->press('Simpan')
                ->waitForText('Kategori berhasil ditambahkan.')
                ->assertPathIs('/admin/kategori');

            $kategori = KategoriMasalah::where('nama_kategori', $nama)->firstOrFail();
            $this->catat($kategori);

            // Ubah lewat halaman daftar yang difilter pencarian
            $browser->type('cari', $this->penanda)
                ->press('Cari')
                ->waitForText($nama)
                ->click('a[href$="/admin/kategori/'.$kategori->id_kategori.'/edit"]')
                ->waitForText('Ubah Kategori Masalah')
                ->assertInputValue('nama_kategori', $nama)
                ->type('nama_kategori', $namaBaru)
                ->press('Simpan')
                ->waitForText('Kategori berhasil diperbarui.')
                ->visit('/admin/kategori?cari='.urlencode($this->penanda))
                ->assertSee($namaBaru);

            $this->assertSame($namaBaru, $kategori->fresh()->nama_kategori);

            // Hapus dengan konfirmasi
            $browser->press('Hapus')
                ->acceptDialog()
                ->waitForText('Kategori berhasil dihapus.')
                ->assertDontSee($namaBaru);

            $this->assertNull($kategori->fresh());
        });
    }

    public function test_nama_kategori_duplikat_ditolak(): void
    {
        $admin = $this->buatUser('admin');
        $kategori = $this->catat(KategoriMasalah::factory()->create([
            'nama_kategori' => $this->penanda.' Penerangan',
        ]));

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/kategori/create')
                ->type('nama_kategori', $kategori->nama_kategori)
                ->press('Simpan')
                ->waitForText('Nama kategori sudah digunakan.')
                ->assertPathIs('/admin/kategori/create');
        });

        $this->assertSame(1, KategoriMasalah::where('nama_kategori', $kategori->nama_kategori)->count());
    }

    public function test_admin_menambah_kecamatan_lalu_kelurahan_di_dalamnya(): void
    {
        $admin = $this->buatUser('admin');
        $namaKecamatan = $this->penanda.' Kecamatan Baru';
        $namaKelurahan = $this->penanda.' Kelurahan Baru';

        $this->browse(function (Browser $browser) use ($admin, $namaKecamatan, $namaKelurahan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/wilayah')
                ->clickLink('+ Tambah Kecamatan')
                ->waitFor('#nama_wilayah')
                ->assertSelected('tingkat', 'kecamatan')
                ->assertMissing('#blok-induk:not(.hidden)')
                ->type('nama_wilayah', $namaKecamatan)
                ->press('Simpan')
                ->waitForText('Wilayah berhasil ditambahkan.');

            $kecamatan = Wilayah::where('nama_wilayah', $namaKecamatan)->firstOrFail();
            $this->catat($kecamatan);
            $this->assertSame(Wilayah::TINGKAT_KECAMATAN, $kecamatan->tingkat);

            // Tambah kelurahan dari tautan "Tambah Kelurahan" milik kecamatan tersebut
            $browser->visit('/admin/wilayah?cari='.urlencode($namaKecamatan))
                ->assertSee($namaKecamatan)
                ->assertSee('0 kelurahan')
                ->click('a[href$="/admin/wilayah/create?induk='.$kecamatan->id_wilayah.'"]')
                ->waitFor('#nama_wilayah')
                ->assertSelected('tingkat', 'kelurahan')
                ->assertVisible('#blok-induk')
                ->assertSelected('id_induk', (string) $kecamatan->id_wilayah)
                ->type('nama_wilayah', $namaKelurahan)
                ->press('Simpan')
                ->waitForText('Wilayah berhasil ditambahkan.')
                ->visit('/admin/wilayah?cari='.urlencode($namaKecamatan))
                ->assertSee('1 kelurahan')
                ->assertSee($namaKelurahan);

            $kelurahan = Wilayah::where('nama_wilayah', $namaKelurahan)->firstOrFail();
            $this->catat($kelurahan);
            $this->assertSame((int) $kecamatan->id_wilayah, (int) $kelurahan->id_induk);
        });
    }

    public function test_kelurahan_wajib_memilih_kecamatan_induk(): void
    {
        $admin = $this->buatUser('admin');
        $nama = $this->penanda.' Kelurahan Yatim';

        $this->browse(function (Browser $browser) use ($admin, $nama) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/wilayah/create')
                ->type('nama_wilayah', $nama)
                ->select('tingkat', 'kelurahan')
                ->waitFor('#blok-induk:not(.hidden)')
                ->press('Simpan')
                ->waitForText('Kecamatan induk wajib dipilih untuk kelurahan.');
        });

        $this->assertFalse(Wilayah::where('nama_wilayah', $nama)->exists());
    }

    public function test_kecamatan_yang_masih_memiliki_kelurahan_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $kecamatan = $master['kecamatan'];

        $this->browse(function (Browser $browser) use ($admin, $kecamatan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/wilayah?cari='.urlencode($kecamatan->nama_wilayah))
                ->assertSee('1 kelurahan')
                ->within('form[action$="/admin/wilayah/'.$kecamatan->id_wilayah.'"]', function (Browser $form) {
                    $form->press('Hapus');
                })
                ->acceptDialog()
                ->waitForText('Hapus atau pindahkan dulu 1 kelurahan di kecamatan ini.');
        });

        $this->assertNotNull($kecamatan->fresh());
    }

    public function test_halaman_kategori_dan_wilayah_tidak_bisa_diakses_warga(): void
    {
        $warga = $this->buatUser('warga');

        $this->browse(function (Browser $browser) use ($warga) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/admin/kategori')
                ->assertSee('403')
                ->visit('/admin/wilayah')
                ->assertSee('403');
        });
    }
}
