<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\Lampiran;
use App\Models\ProgresPenanganan;
use App\Models\StatusLaporan;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-09 (Lutfi): Petugas memperbarui progres dan menyelesaikan penanganan laporan.
 */
class ProgresPenangananBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    /** @var array<int, int> */
    private array $idLaporanUji = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
        $this->idLaporanUji = [];
    }

    protected function tearDown(): void
    {
        // Foto bukti disimpan di folder penanganan/{id_laporan}, bukan laporan/{id}.
        foreach ($this->idLaporanUji as $idLaporan) {
            Storage::disk('public')->deleteDirectory('penanganan/'.$idLaporan);
        }

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $master
     */
    private function buatTugas(string $status, User $warga, User $petugas, array $master, string $judul): Laporan
    {
        $laporan = Laporan::factory()->{$status}()->create([
            'id_pelapor' => $warga->id_user,
            'id_petugas' => $petugas->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'judul' => $judul,
        ]);
        $this->idLaporanUji[] = $laporan->id_laporan;

        return $laporan;
    }

    private function tanpaValidasiBrowser(Browser $browser): Browser
    {
        $browser->script("document.querySelectorAll('form').forEach(function (f) { f.noValidate = true; });");

        return $browser;
    }

    public function test_progres_pertama_mengubah_status_menjadi_diproses_lalu_petugas_menyelesaikan(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatTugas('ditugaskan', $warga, $petugas, $master, $this->penanda.' Saluran tersumbat');
        $catatanProgres = 'Sedimen sudah dikeruk sepanjang dua puluh meter.';
        $hasil = 'Saluran kembali lancar dan penutup got sudah dipasang ulang.';

        $this->browse(function (Browser $browser) use ($petugas, $laporan, $catatanProgres, $hasil) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas')
                ->within('.hidden.md\\:block', function (Browser $tabel) use ($laporan) {
                    $tabel->click('a[href$="/petugas/tugas/'.$laporan->id_laporan.'"]');
                })
                ->waitForText('Detail Tugas Penanganan')
                ->assertSee($laporan->judul)
                ->assertSee('Belum ada pembaruan progres penanganan.')
                ->assertSee('Mengirim progres pertama akan otomatis mengubah status laporan menjadi Diproses.')
                // Form selesaikan tersedia sejak status Ditugaskan (sesuai PR #37)
                ->assertVisible('#hasil_penanganan')
                // Kirim progres pertama dengan foto bukti
                ->type('#progres_catatan', $catatanProgres)
                ->attach('#progres_foto', $this->buatFotoSementara())
                ->press('Simpan Progres')
                ->waitForText("Progres penanganan laporan {$laporan->nomor_tiket} berhasil disimpan.")
                ->assertSee($catatanProgres)
                ->assertPresent('img[alt="Foto bukti penanganan"]');

            $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->fresh()->id_status);

            // Sekarang form penyelesaian muncul
            $browser->assertSee('Selesaikan Penanganan')
                ->type('#selesai_catatan', 'Pekerjaan pembersihan saluran telah tuntas.')
                ->type('hasil_penanganan', $hasil)
                ->attach('#selesai_foto', $this->buatFotoSementara())
                ->press('Selesaikan Penanganan')
                ->acceptDialog()
                ->waitForText("Penanganan laporan {$laporan->nomor_tiket} berhasil diselesaikan.")
                ->assertSee($hasil)
                ->assertSee('sehingga progres dan penyelesaian tidak dapat diubah lagi.')
                ->assertMissing('#progres_catatan')
                ->assertMissing('#selesai_catatan');
        });

        $laporan->refresh();
        $this->assertSame(StatusLaporan::SELESAI, (int) $laporan->id_status);
        $this->assertSame(2, ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->count());
        $this->assertSame(2, Lampiran::where('id_laporan', $laporan->id_laporan)->where('jenis', Lampiran::JENIS_BUKTI)->count());
        $this->assertTrue(ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->where('hasil_penanganan', $hasil)->exists());
    }

    public function test_progres_lanjutan_tanpa_foto_tetap_berstatus_diproses(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatTugas('diproses', $warga, $petugas, $master, $this->penanda.' Jalan berlubang');

        $this->browse(function (Browser $browser) use ($petugas, $laporan) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas/'.$laporan->id_laporan)
                ->assertDontSee('Mengirim progres pertama akan otomatis mengubah status')
                ->type('#progres_catatan', 'Material aspal sudah tiba di lokasi.')
                ->press('Simpan Progres')
                ->waitForText('berhasil disimpan.')
                ->assertSee('Material aspal sudah tiba di lokasi.');
        });

        $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->fresh()->id_status);
        $this->assertSame(1, ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->count());
    }

    public function test_catatan_progres_terlalu_pendek_ditolak(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatTugas('ditugaskan', $warga, $petugas, $master, $this->penanda.' Lampu taman mati');

        $this->browse(function (Browser $browser) use ($petugas, $laporan) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas/'.$laporan->id_laporan);

            $this->tanpaValidasiBrowser($browser)
                ->type('#progres_catatan', 'Dicek')
                ->press('Simpan Progres')
                ->waitForText('Catatan progres minimal 10 karakter.')
                ->assertPathIs('/petugas/tugas/'.$laporan->id_laporan)
                ->assertInputValue('#progres_catatan', 'Dicek');
        });

        $this->assertSame(StatusLaporan::DITUGASKAN, (int) $laporan->fresh()->id_status);
        $this->assertSame(0, ProgresPenanganan::where('id_laporan', $laporan->id_laporan)->count());
    }

    public function test_penyelesaian_tanpa_foto_dan_hasil_ditolak(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatTugas('diproses', $warga, $petugas, $master, $this->penanda.' Pagar taman roboh');

        $this->browse(function (Browser $browser) use ($petugas, $laporan) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas/'.$laporan->id_laporan);

            $this->tanpaValidasiBrowser($browser)
                ->type('#selesai_catatan', 'Pagar sudah dipasang kembali.')
                ->press('Selesaikan Penanganan')
                ->acceptDialog()
                ->waitForText('Minimal satu foto bukti penanganan wajib diunggah.')
                ->assertSee('Hasil penanganan wajib diisi.');
        });

        $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->fresh()->id_status);
    }

    public function test_batal_pada_konfirmasi_selesai_tidak_mengubah_status(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = $this->buatTugas('diproses', $warga, $petugas, $master, $this->penanda.' Drainase meluap');

        $this->browse(function (Browser $browser) use ($petugas, $laporan) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas/'.$laporan->id_laporan)
                ->type('#selesai_catatan', 'Saluran sudah dibersihkan total.')
                ->type('hasil_penanganan', 'Air tidak lagi meluap ke jalan.')
                ->attach('#selesai_foto', $this->buatFotoSementara())
                ->press('Selesaikan Penanganan')
                ->dismissDialog()
                ->assertPathIs('/petugas/tugas/'.$laporan->id_laporan)
                ->assertDontSee('berhasil diselesaikan.');
        });

        $this->assertSame(StatusLaporan::DIPROSES, (int) $laporan->fresh()->id_status);
    }
}
