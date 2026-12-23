<?php

namespace Tests\Browser;

use App\Models\KategoriMasalah;
use App\Models\Laporan;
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
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($kategori) {
                    $tabel->click('a[href$="/admin/kategori/'.$kategori->id_kategori.'/edit"]');
                })
                ->waitForText('Ubah Kategori Masalah')
                ->assertInputValue('nama_kategori', $nama)
                ->type('nama_kategori', $namaBaru)
                ->press('Simpan')
                ->waitForText('Kategori berhasil diperbarui.')
                ->visit('/admin/kategori?cari='.urlencode($this->penanda))
                ->assertSee($namaBaru);

            $this->assertSame($namaBaru, $kategori->fresh()->nama_kategori);

            // Hapus dengan modal konfirmasi
            $browser->within('.hidden.md\\:block', function (Browser $tabel) use ($kategori) {
                    $tabel->click('button[data-hapus-url$="/admin/kategori/'.$kategori->id_kategori.'"]');
                })
                ->waitFor('#modal-hapus-kategori[open]')
                ->within('#modal-hapus-kategori', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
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
                ->click('button[data-hapus-url$="/admin/wilayah/'.$kecamatan->id_wilayah.'"]')
                ->waitFor('#modal-hapus-wilayah[open]')
                ->within('#modal-hapus-wilayah', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('Hapus atau pindahkan dulu 1 kelurahan di kecamatan ini.');
        });

        $this->assertNotNull($kecamatan->fresh());
    }

    public function test_kategori_yang_masih_dipakai_laporan_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $kategori = $master['kategori'];

        Laporan::factory()->menungguVerifikasi()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $kategori->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'judul' => $this->penanda.' Got mampet',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $kategori) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/kategori?cari='.urlencode($kategori->nama_kategori))
                ->assertSee($kategori->nama_kategori)
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($kategori) {
                    $tabel->click('button[data-hapus-url$="/admin/kategori/'.$kategori->id_kategori.'"]');
                })
                ->waitFor('#modal-hapus-kategori[open]')
                ->within('#modal-hapus-kategori', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('Kategori tidak dapat dihapus karena masih digunakan oleh 1 laporan dan 1 unit penanganan.')
                ->assertPathIs('/admin/kategori')
                ->assertDontSee('Kategori berhasil dihapus.');
        });

        $this->assertNotNull($kategori->fresh());
    }

    public function test_kelurahan_yang_masih_dipakai_laporan_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $kelurahan = $master['kelurahan'];

        Laporan::factory()->menungguVerifikasi()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $kelurahan->id_wilayah,
            'judul' => $this->penanda.' Lampu taman mati',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $master, $kelurahan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/wilayah?cari='.urlencode($master['kecamatan']->nama_wilayah))
                ->assertSee($kelurahan->nama_wilayah)
                ->script("document.querySelectorAll('details').forEach(function (d) { d.open = true; });");

            $browser->click('button[data-hapus-url$="/admin/wilayah/'.$kelurahan->id_wilayah.'"]')
                ->waitFor('#modal-hapus-wilayah[open]')
                ->within('#modal-hapus-wilayah', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('Wilayah tidak dapat dihapus karena masih digunakan oleh 1 laporan dan 0 fasilitas kota.')
                ->assertPathIs('/admin/wilayah')
                ->assertDontSee('Wilayah berhasil dihapus.');
        });

        $this->assertNotNull($kelurahan->fresh());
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
