<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\ProgresPenanganan;
use App\Models\StatusLaporan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-12 (Rafli): Warga melacak status dan perkembangan laporan berdasarkan nomor tiket.
 */
class PelacakanLaporanBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    public function test_warga_melacak_laporan_diproses_beserta_riwayat_progres(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');
        $master = $this->buatDataMaster();
        $laporan = Laporan::factory()->diproses()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'id_petugas' => $petugas->id_user,
            'judul' => $this->penanda.' Pipa air bocor',
        ]);
        ProgresPenanganan::create([
            'id_laporan' => $laporan->id_laporan,
            'id_petugas' => $petugas->id_user,
            'id_status' => StatusLaporan::DIPROSES,
            'catatan' => 'Tim sudah meninjau lokasi dan menyiapkan material.',
        ]);

        $this->browse(function (Browser $browser) use ($warga, $petugas, $master, $laporan) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/lacak')
                ->assertSee('Lacak Status Laporan')
                // Pintasan laporan terbaru milik warga
                ->assertSee('Pintasan Laporan Terbaru Anda')
                ->assertSeeLink($laporan->nomor_tiket)
                // Input huruf kecil tetap dikenali
                ->type('tiket', strtolower($laporan->nomor_tiket))
                ->press('Lacak Laporan')
                ->waitForText($laporan->judul)
                ->assertQueryStringHas('tiket')
                ->assertSee('Tahap Saat Ini')
                ->assertSee($master['kategori']->nama_kategori)
                ->assertSee($master['kelurahan']->nama_wilayah.', '.$master['kecamatan']->nama_wilayah)
                ->assertSee($master['prioritas']->nama_prioritas)
                ->assertSee($master['unit']->nama_unit)
                ->assertSee($petugas->name)
                ->assertSee('Riwayat Progres Penanganan')
                ->assertSee('Tim sudah meninjau lokasi dan menyiapkan material.')
                // Pemilik dapat membuka detail lengkap
                ->clickLink('Lihat Detail Lengkap')
                ->waitForLocation('/warga/laporan/'.$laporan->id_laporan)
                ->assertSee($laporan->judul);
        });
    }

    public function test_tamu_dapat_melacak_tanpa_login_tetapi_tidak_melihat_tautan_detail(): void
    {
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $laporan = Laporan::factory()->menungguVerifikasi()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'judul' => $this->penanda.' Halte rusak',
        ]);

        $this->browse(function (Browser $browser) use ($laporan) {
            $browser->logout()
                ->visit('/lacak')
                ->assertDontSee('Pintasan Laporan Terbaru Anda')
                ->type('tiket', $laporan->nomor_tiket)
                ->press('Lacak Laporan')
                ->waitForText($laporan->judul)
                ->assertSee('Menunggu Verifikasi')
                ->assertSee('Belum ditetapkan')
                ->assertSee('Belum ditugaskan')
                ->assertSee('Belum ada catatan progres penanganan dari petugas.')
                ->assertDontSeeLink('Lihat Detail Lengkap');
        });
    }

    public function test_laporan_ditolak_menampilkan_alasan_penolakan(): void
    {
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $laporan = Laporan::factory()->ditolak()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'judul' => $this->penanda.' Laporan tidak jelas',
            'alasan_penolakan' => 'Foto dan lokasi tidak sesuai dengan deskripsi.',
        ]);

        $this->browse(function (Browser $browser) use ($warga, $laporan) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/lacak')
                // Klik pintasan nomor tiket langsung melacak laporan
                ->clickLink($laporan->nomor_tiket)
                ->waitForText('Laporan Ditolak')
                ->assertSee($laporan->judul)
                ->assertSee('Foto dan lokasi tidak sesuai dengan deskripsi.')
                ->assertDontSee('Tahap Saat Ini');
        });
    }

    public function test_format_tiket_salah_dan_tiket_tidak_ditemukan(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->logout()
                ->visit('/lacak')
                ->type('tiket', 'ABC-123')
                ->press('Lacak Laporan')
                ->waitForText('Format nomor tiket tidak valid.')
                ->type('tiket', 'URB-2000-999999')
                ->press('Lacak Laporan')
                ->waitForText('Tiket Tidak Ditemukan')
                ->assertSee('URB-2000-999999');
        });
    }

    public function test_warga_lain_tidak_dapat_membuka_detail_lengkap_laporan(): void
    {
        $pemilik = $this->buatUser('warga');
        $wargaLain = $this->catat(User::factory()->warga()->create([
            'name' => $this->penanda.' Warga Lain',
        ]));
        $master = $this->buatDataMaster();
        $laporan = Laporan::factory()->menungguVerifikasi()->create([
            'id_pelapor' => $pemilik->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'judul' => $this->penanda.' Selokan mampet',
        ]);

        $this->browse(function (Browser $browser) use ($wargaLain, $laporan) {
            $this->masukSebagai($browser, $wargaLain, '/')
                ->visit('/lacak?tiket='.$laporan->nomor_tiket)
                ->assertSee($laporan->judul)
                ->assertDontSeeLink('Lihat Detail Lengkap')
                ->visit('/warga/laporan/'.$laporan->id_laporan)
                ->assertSee('403');
        });
    }
}
