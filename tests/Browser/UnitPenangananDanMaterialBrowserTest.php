<?php

namespace Tests\Browser;

use App\Models\InventarisMaterial;
use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\UnitPenanganan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-05 (Farhan): Admin mengelola unit penanganan dan inventaris material.
 */
class UnitPenangananDanMaterialBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    protected function tearDown(): void
    {
        // Unit & material yang dibuat lewat browser tidak tercatat di $dataUji,
        // jadi dihapus berdasarkan penanda. Unit dihapus lebih dulu karena
        // merujuk kategori milik data master.
        UnitPenanganan::where('nama_unit', 'like', $this->penanda.'%')->delete();
        InventarisMaterial::where('nama_material', 'like', $this->penanda.'%')->delete();

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    private function hapusLewatModal(Browser $browser, string $idModal, string $urlHapus): Browser
    {
        return $browser->click('button[data-hapus-url$="'.$urlHapus.'"]')
            ->waitFor('#'.$idModal.'[open]')
            ->within('#'.$idModal, function (Browser $modal) {
                $modal->press('Ya, Hapus');
            });
    }

    public function test_admin_menambah_mengubah_dan_menghapus_unit_penanganan(): void
    {
        $admin = $this->buatUser('admin');
        $kategori = $this->catat(KategoriMasalah::factory()->create([
            'nama_kategori' => $this->penanda.' Jalan',
        ]));
        $nama = $this->penanda.' Dinas Bina Marga';

        $this->browse(function (Browser $browser) use ($admin, $kategori, $nama) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/unit')
                ->assertSee('Unit Penanganan')
                ->clickLink('Tambah Unit')
                ->waitForText('Tambah Unit Penanganan')
                ->type('nama_unit', $nama)
                ->select('id_kategori', (string) $kategori->id_kategori)
                ->type('kontak', '022-7207111')
                ->type('keterangan', 'Menangani perbaikan jalan dan trotoar kota.')
                ->press('Simpan')
                ->waitForText('Unit penanganan berhasil ditambahkan.')
                ->assertPathIs('/admin/unit');

            $unit = UnitPenanganan::where('nama_unit', $nama)->firstOrFail();
            $this->assertSame((int) $kategori->id_kategori, (int) $unit->id_kategori);

            // Muncul di daftar hasil pencarian beserta kategori & kontaknya
            $browser->type('cari', $this->penanda)
                ->press('Cari')
                ->waitForText($nama)
                ->assertSeeIn('tbody', $kategori->nama_kategori)
                ->assertSeeIn('tbody', '022-7207111')
                // Ubah kontak
                ->click('a[href$="/admin/unit/'.$unit->id_unit.'/edit"]')
                ->waitForText('Ubah Unit Penanganan')
                ->assertInputValue('nama_unit', $nama)
                ->assertSelected('id_kategori', (string) $kategori->id_kategori)
                ->type('kontak', '022-1234567')
                ->press('Simpan')
                ->waitForText('Unit penanganan berhasil diperbarui.');

            $this->assertSame('022-1234567', $unit->fresh()->kontak);

            // Hapus lewat modal konfirmasi
            $browser->visit('/admin/unit?cari='.urlencode($this->penanda))
                ->assertSee($nama);

            $this->hapusLewatModal($browser, 'modal-hapus-unit', '/admin/unit/'.$unit->id_unit)
                ->waitForText('Unit penanganan berhasil dihapus.')
                ->assertDontSee($nama);

            $this->assertNull($unit->fresh());
        });
    }

    public function test_batal_pada_modal_hapus_tidak_menghapus_unit(): void
    {
        $admin = $this->buatUser('admin');
        $unit = $this->catat(UnitPenanganan::factory()->create([
            'id_kategori' => null,
            'nama_unit' => $this->penanda.' Unit Batal Hapus',
        ]));

        $this->browse(function (Browser $browser) use ($admin, $unit) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/unit?cari='.urlencode($unit->nama_unit))
                ->click('button[data-hapus-url$="/admin/unit/'.$unit->id_unit.'"]')
                ->waitFor('#modal-hapus-unit[open]')
                ->assertSeeIn('#modal-hapus-unit', $unit->nama_unit)
                ->within('#modal-hapus-unit', function (Browser $modal) {
                    $modal->press('Batal');
                })
                ->waitUntilMissing('#modal-hapus-unit[open]')
                ->assertPathIs('/admin/unit')
                ->assertSee($unit->nama_unit);
        });

        $this->assertNotNull($unit->fresh());
    }

    public function test_unit_yang_masih_terkait_laporan_tidak_bisa_dihapus(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $unit = $master['unit'];

        Laporan::factory()->diverifikasi()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $unit->id_unit,
            'judul' => $this->penanda.' Jembatan retak',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $unit) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/unit?cari='.urlencode($unit->nama_unit))
                ->assertSee($unit->nama_unit);

            $this->hapusLewatModal($browser, 'modal-hapus-unit', '/admin/unit/'.$unit->id_unit)
                ->waitForText('Unit penanganan tidak dapat dihapus karena masih terkait dengan laporan.')
                ->assertPathIs('/admin/unit')
                ->assertDontSee('Unit penanganan berhasil dihapus.');
        });

        $this->assertNotNull($unit->fresh());
    }

    public function test_nama_unit_kosong_dan_duplikat_ditolak(): void
    {
        $admin = $this->buatUser('admin');
        $unit = $this->catat(UnitPenanganan::factory()->create([
            'id_kategori' => null,
            'nama_unit' => $this->penanda.' Unit Sudah Ada',
        ]));

        $this->browse(function (Browser $browser) use ($admin, $unit) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/unit/create')
                ->press('Simpan')
                ->waitForText('Nama unit wajib diisi.')
                ->assertPathIs('/admin/unit/create')
                ->type('nama_unit', $unit->nama_unit)
                ->press('Simpan')
                ->waitForText('Nama unit sudah digunakan.')
                ->assertPathIs('/admin/unit/create');
        });

        $this->assertSame(1, UnitPenanganan::where('nama_unit', $unit->nama_unit)->count());
    }

    public function test_filter_kategori_hanya_menampilkan_unit_kategori_tersebut(): void
    {
        $admin = $this->buatUser('admin');
        $kategoriJalan = $this->catat(KategoriMasalah::factory()->create(['nama_kategori' => $this->penanda.' Jalan']));
        $kategoriAir = $this->catat(KategoriMasalah::factory()->create(['nama_kategori' => $this->penanda.' Air']));
        $unitJalan = $this->catat(UnitPenanganan::factory()->create([
            'id_kategori' => $kategoriJalan->id_kategori,
            'nama_unit' => $this->penanda.' Tim Jalan',
        ]));
        $unitAir = $this->catat(UnitPenanganan::factory()->create([
            'id_kategori' => $kategoriAir->id_kategori,
            'nama_unit' => $this->penanda.' Tim Air',
        ]));

        $this->browse(function (Browser $browser) use ($admin, $kategoriAir, $unitJalan, $unitAir) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/unit?cari='.urlencode($this->penanda))
                ->assertSee($unitJalan->nama_unit)
                ->assertSee($unitAir->nama_unit)
                ->select('kategori', (string) $kategoriAir->id_kategori)
                ->press('Cari')
                ->waitUntilMissingText($unitJalan->nama_unit)
                ->assertQueryStringHas('kategori', (string) $kategoriAir->id_kategori)
                ->assertSee($unitAir->nama_unit)
                ->assertDontSee($unitJalan->nama_unit)
                ->assertSeeLink('Reset')
                ->clickLink('Reset')
                ->assertPathIs('/admin/unit')
                ->assertQueryStringMissing('kategori');
        });
    }

    public function test_admin_mengelola_material_dan_badge_status_stok_berubah(): void
    {
        $admin = $this->buatUser('admin');
        $nama = $this->penanda.' Aspal Hotmix';

        $this->browse(function (Browser $browser) use ($admin, $nama) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/inventaris')
                ->assertSee('Inventaris Material')
                ->clickLink('Tambah Material')
                ->waitForLocation('/admin/inventaris/create')
                ->assertInputValue('stok', '0')
                ->type('nama_material', $nama)
                ->type('satuan', 'ton')
                ->type('stok', '3')
                ->type('keterangan', 'Untuk penambalan jalan berlubang.')
                ->press('Simpan')
                ->waitForText('Material berhasil ditambahkan.')
                ->assertPathIs('/admin/inventaris');

            $material = InventarisMaterial::where('nama_material', $nama)->firstOrFail();
            $this->assertSame(3, $material->stok);

            // Stok 3 = Menipis
            $browser->visit('/admin/inventaris?cari='.urlencode($nama))
                ->assertSeeIn('tbody', $nama)
                ->assertSeeIn('tbody', 'ton')
                ->assertSeeIn('tbody', 'Menipis')
                // Ubah stok jadi 0 = Habis
                ->click('a[href$="/admin/inventaris/'.$material->id_material.'/edit"]')
                ->waitForText('Ubah Material')
                ->assertInputValue('nama_material', $nama)
                ->type('stok', '0')
                ->press('Simpan')
                ->waitForText('Material berhasil diperbarui.')
                ->visit('/admin/inventaris?status=habis&cari='.urlencode($nama))
                ->assertSelected('status', 'habis')
                ->assertSeeIn('tbody', $nama)
                ->assertSeeIn('tbody', 'Habis')
                // Filter "tersedia" tidak menampilkan material habis
                ->visit('/admin/inventaris?status=tersedia&cari='.urlencode($nama))
                ->assertDontSee($nama)
                ->assertSee('Tidak ada material yang cocok dengan filter pencarian Anda.');

            $this->assertSame('habis', $material->fresh()->statusStok());

            // Hapus lewat modal konfirmasi
            $browser->visit('/admin/inventaris?cari='.urlencode($nama));

            $this->hapusLewatModal($browser, 'modal-hapus-material', '/admin/inventaris/'.$material->id_material)
                ->waitForText('Material berhasil dihapus.')
                ->assertDontSee($nama);

            $this->assertNull($material->fresh());
        });
    }

    public function test_stok_negatif_dan_satuan_kosong_ditolak(): void
    {
        $admin = $this->buatUser('admin');
        $nama = $this->penanda.' Pasir Beton';

        $this->browse(function (Browser $browser) use ($admin, $nama) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/inventaris/create')
                ->type('nama_material', $nama)
                ->type('stok', '-4')
                ->press('Simpan')
                ->waitForText('Satuan wajib diisi.')
                ->assertSee('Stok tidak boleh kurang dari 0.')
                ->assertPathIs('/admin/inventaris/create')
                // Input sebelumnya tetap terisi
                ->assertInputValue('nama_material', $nama);
        });

        $this->assertFalse(InventarisMaterial::where('nama_material', $nama)->exists());
    }

    public function test_halaman_unit_dan_inventaris_tidak_bisa_diakses_petugas(): void
    {
        $petugas = $this->buatUser('petugas');

        $this->browse(function (Browser $browser) use ($petugas) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/admin/unit')
                ->assertSee('403')
                ->visit('/admin/inventaris')
                ->assertSee('403');
        });
    }
}
