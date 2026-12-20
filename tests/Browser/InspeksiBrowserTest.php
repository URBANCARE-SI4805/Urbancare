<?php

namespace Tests\Browser;

use App\Models\FasilitasKota;
use App\Models\InspeksiFasilitas;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-08 (Farhan): Petugas mencatat inspeksi kondisi fasilitas kota.
 */
class InspeksiBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    protected function tearDown(): void
    {
        // Inspeksi (termasuk yang dibuat lewat browser) wajib dihapus lebih dulu
        // karena id_petugas dan id_fasilitas memakai restrictOnDelete.
        $idPetugas = collect($this->dataUji)
            ->filter(fn ($model) => $model instanceof User)
            ->map(fn (User $user) => $user->id_user)
            ->all();
        InspeksiFasilitas::whereIn('id_petugas', $idPetugas)->delete();

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    private function buatFasilitas(string $nama): FasilitasKota
    {
        $master = $this->buatDataMaster();

        return $this->catat(FasilitasKota::factory()->create([
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'nama_fasilitas' => $this->penanda.' '.$nama,
            'jenis' => FasilitasKota::DAFTAR_JENIS[0],
            'alamat' => 'Jl. Uji Inspeksi No. 7',
        ]));
    }

    private function isiTanggal(Browser $browser, string $field, string $tanggal): Browser
    {
        $browser->script("document.getElementById('{$field}').value = '{$tanggal}';");

        return $browser;
    }

    public function test_petugas_menambah_melihat_mengubah_dan_menghapus_inspeksi(): void
    {
        $petugas = $this->buatUser('petugas');
        $fasilitas = $this->buatFasilitas('Taman Kota');
        $catatan = 'Bangku taman patah dua buah, cat pagar mengelupas.';

        $this->browse(function (Browser $browser) use ($petugas, $fasilitas, $catatan) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/inspeksi')
                ->assertSee('Inspeksi Fasilitas Kota')
                ->clickLink('Tambah Inspeksi')
                ->waitForText('Tambah Inspeksi Fasilitas')
                // Default form: kondisi Baik dan tanggal hari ini
                ->assertSelected('kondisi', InspeksiFasilitas::KONDISI_BAIK)
                ->assertInputValue('tanggal_inspeksi', now()->toDateString())
                ->select('id_fasilitas', (string) $fasilitas->id_fasilitas)
                ->select('kondisi', InspeksiFasilitas::KONDISI_RUSAK_RINGAN)
                ->type('catatan', $catatan);

            $this->isiTanggal($browser, 'tanggal_inspeksi', '2026-12-01');

            $browser->press('Simpan Inspeksi')
                ->waitForText('Catatan inspeksi fasilitas berhasil ditambahkan.')
                ->assertPathIs('/petugas/inspeksi');

            $inspeksi = InspeksiFasilitas::where('id_fasilitas', $fasilitas->id_fasilitas)->firstOrFail();
            $this->assertSame((int) $petugas->id_user, (int) $inspeksi->id_petugas);
            $this->assertSame(InspeksiFasilitas::KONDISI_RUSAK_RINGAN, $inspeksi->kondisi);
            $this->assertSame('2026-12-01', $inspeksi->tanggal_inspeksi->toDateString());

            // Detail inspeksi
            $browser->visit('/petugas/inspeksi?cari='.urlencode($fasilitas->nama_fasilitas))
                ->assertSeeIn('tbody', $fasilitas->nama_fasilitas)
                ->assertSeeIn('tbody', InspeksiFasilitas::KONDISI_RUSAK_RINGAN)
                ->assertSeeIn('tbody', $petugas->name)
                ->click('a[href$="/petugas/inspeksi/'.$inspeksi->id_inspeksi.'"]')
                ->waitForText('Detail Inspeksi Fasilitas')
                ->assertSee($fasilitas->nama_fasilitas)
                ->assertSee($fasilitas->alamat)
                ->assertSee($catatan)
                ->assertSee($petugas->name)
                // Ubah kondisi dari halaman detail
                ->clickLink('Ubah')
                ->waitForLocation('/petugas/inspeksi/'.$inspeksi->id_inspeksi.'/edit')
                ->assertSelected('id_fasilitas', (string) $fasilitas->id_fasilitas)
                ->assertInputValue('tanggal_inspeksi', '2026-12-01')
                ->select('kondisi', InspeksiFasilitas::KONDISI_BAIK)
                ->type('catatan', 'Bangku sudah diganti, pagar sudah dicat ulang.')
                ->press('Simpan Inspeksi')
                ->waitForText('Catatan inspeksi fasilitas berhasil diperbarui.');

            $this->assertSame(InspeksiFasilitas::KONDISI_BAIK, $inspeksi->fresh()->kondisi);

            // Hapus dari halaman detail lewat modal konfirmasi
            $browser->visit('/petugas/inspeksi/'.$inspeksi->id_inspeksi)
                ->press('Hapus')
                ->waitFor('#modal-hapus-inspeksi-detail[open]')
                ->assertSeeIn('#modal-hapus-inspeksi-detail', $fasilitas->nama_fasilitas)
                ->within('#modal-hapus-inspeksi-detail', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitForText('Catatan inspeksi fasilitas berhasil dihapus.')
                ->assertPathIs('/petugas/inspeksi');

            $this->assertNull($inspeksi->fresh());
        });
    }

    public function test_form_inspeksi_kosong_dan_catatan_terlalu_pendek_ditolak(): void
    {
        $petugas = $this->buatUser('petugas');
        $fasilitas = $this->buatFasilitas('Halte Validasi');

        $this->browse(function (Browser $browser) use ($petugas, $fasilitas) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/inspeksi/create')
                ->select('kondisi', '')
                ->press('Simpan Inspeksi')
                ->waitForText('Fasilitas kota wajib dipilih.')
                ->assertSee('Kondisi fasilitas wajib dipilih.')
                ->assertSee('Catatan inspeksi wajib diisi.')
                ->assertPathIs('/petugas/inspeksi/create')
                // Catatan kurang dari 5 karakter
                ->select('id_fasilitas', (string) $fasilitas->id_fasilitas)
                ->select('kondisi', InspeksiFasilitas::KONDISI_RUSAK_BERAT)
                ->type('catatan', 'Ok')
                ->press('Simpan Inspeksi')
                ->waitForText('Catatan inspeksi minimal 5 karakter.')
                // Pilihan sebelumnya tetap dipertahankan
                ->assertSelected('id_fasilitas', (string) $fasilitas->id_fasilitas)
                ->assertSelected('kondisi', InspeksiFasilitas::KONDISI_RUSAK_BERAT);
        });

        $this->assertFalse(InspeksiFasilitas::where('id_fasilitas', $fasilitas->id_fasilitas)->exists());
    }

    public function test_petugas_lain_hanya_bisa_melihat_dan_tidak_bisa_mengubah_inspeksi(): void
    {
        $pemilik = $this->buatUser('petugas');
        $petugasLain = $this->buatUser('petugas');
        $fasilitas = $this->buatFasilitas('Lampu Jalan');
        $inspeksi = InspeksiFasilitas::factory()->perluPemeliharaan()->create([
            'id_fasilitas' => $fasilitas->id_fasilitas,
            'id_petugas' => $pemilik->id_user,
        ]);

        $this->browse(function (Browser $browser) use ($petugasLain, $fasilitas, $inspeksi) {
            $this->masukSebagai($browser, $petugasLain, '/petugas/dashboard')
                ->visit('/petugas/inspeksi?cari='.urlencode($fasilitas->nama_fasilitas))
                ->assertSeeIn('tbody', $fasilitas->nama_fasilitas)
                ->assertPresent('a[href$="/petugas/inspeksi/'.$inspeksi->id_inspeksi.'"]')
                ->assertMissing('a[href$="/petugas/inspeksi/'.$inspeksi->id_inspeksi.'/edit"]')
                ->assertMissing('button[data-hapus-url$="/petugas/inspeksi/'.$inspeksi->id_inspeksi.'"]')
                // Detail tetap bisa dibuka, tapi tanpa tombol aksi
                ->visit('/petugas/inspeksi/'.$inspeksi->id_inspeksi)
                ->assertSee('Detail Inspeksi Fasilitas')
                ->assertDontSeeLink('Ubah')
                // Akses langsung ke form ubah ditolak
                ->visit('/petugas/inspeksi/'.$inspeksi->id_inspeksi.'/edit')
                ->assertSee('403');
        });

        $this->assertSame(InspeksiFasilitas::KONDISI_PERLU_PEMELIHARAAN, $inspeksi->fresh()->kondisi);
    }

    public function test_filter_kondisi_menyaring_daftar_inspeksi(): void
    {
        $petugas = $this->buatUser('petugas');
        $fasilitas = $this->buatFasilitas('Trotoar');
        InspeksiFasilitas::factory()->baik()->create([
            'id_fasilitas' => $fasilitas->id_fasilitas,
            'id_petugas' => $petugas->id_user,
            'catatan' => $this->penanda.' kondisi trotoar mulus',
        ]);
        InspeksiFasilitas::factory()->rusakBerat()->create([
            'id_fasilitas' => $fasilitas->id_fasilitas,
            'id_petugas' => $petugas->id_user,
            'catatan' => $this->penanda.' trotoar amblas sepanjang lima meter',
        ]);

        $this->browse(function (Browser $browser) use ($petugas) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/inspeksi?cari='.urlencode($this->penanda))
                ->assertSee('kondisi trotoar mulus')
                ->assertSee('trotoar amblas sepanjang lima meter')
                ->select('kondisi', InspeksiFasilitas::KONDISI_RUSAK_BERAT)
                ->press('Cari')
                ->waitUntilMissingText('kondisi trotoar mulus')
                ->assertQueryStringHas('kondisi', InspeksiFasilitas::KONDISI_RUSAK_BERAT)
                ->assertSee('trotoar amblas sepanjang lima meter')
                ->visit('/petugas/inspeksi?kondisi='.urlencode(InspeksiFasilitas::KONDISI_PERLU_PEMELIHARAAN).'&cari='.urlencode($this->penanda))
                ->assertSee('Tidak ada catatan inspeksi yang cocok dengan filter pencarian Anda.');
        });
    }

    public function test_halaman_inspeksi_tidak_bisa_diakses_warga(): void
    {
        $warga = $this->buatUser('warga');

        $this->browse(function (Browser $browser) use ($warga) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/petugas/inspeksi')
                ->assertSee('403');
        });
    }
}
