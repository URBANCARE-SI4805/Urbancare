<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\StatusLaporan;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-13 (SCRUM-18): Notifikasi Perubahan Status Laporan dan Penugasan.
 */
class NotifikasiBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    public function test_warga_melihat_memfilter_menandai_dibaca_dan_menghapus_notifikasi(): void
    {
        $warga = $this->buatUser('warga');

        $notifSatu = $this->catat(Notifikasi::factory()->create([
            'id_user' => $warga->id_user,
            'id_laporan' => null,
            'judul' => $this->penanda.' Laporan Diverifikasi',
            'pesan' => 'Laporan kerusakan jalan Anda telah diverifikasi oleh admin.',
            'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
            'url_tujuan' => null,
            'is_dibaca' => false,
            'dibaca_pada' => null,
        ]));

        $notifDua = $this->catat(Notifikasi::factory()->create([
            'id_user' => $warga->id_user,
            'id_laporan' => null,
            'judul' => $this->penanda.' Laporan Selesai',
            'pesan' => 'Penanganan fasilitas kota pada laporan Anda telah selesai.',
            'tipe' => Notifikasi::TIPE_LAPORAN_SELESAI,
            'url_tujuan' => null,
            'is_dibaca' => false,
            'dibaca_pada' => null,
        ]));

        $this->browse(function (Browser $browser) use ($warga, $notifSatu, $notifDua) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/notifikasi')
                ->assertPathIs('/notifikasi')
                ->assertSee('Notifikasi')
                ->assertSee($notifSatu->judul)
                ->assertSee($notifDua->judul)
                ->assertSee('Tandai Semua Dibaca (2)');

            // Filter berdasarkan kata kunci & status belum dibaca
            $browser->type('cari', 'Selesai')
                ->select('status_baca', 'belum_dibaca')
                ->press('Filter')
                ->waitForText($notifDua->judul)
                ->assertDontSee($notifSatu->judul);

            // Reset filter kembali ke daftar lengkap
            $browser->clickLink('Reset')
                ->waitForText($notifSatu->judul)
                ->assertSee($notifDua->judul);

            // Tandai satu notifikasi dibaca
            $browser->press('form[action$="/notifikasi/'.$notifSatu->id_notifikasi.'/baca"] button')
                ->waitForText('Tandai Semua Dibaca (1)');

            $this->assertTrue((bool) $notifSatu->fresh()->is_dibaca);
            $this->assertFalse((bool) $notifDua->fresh()->is_dibaca);

            // Tandai semua dibaca
            $browser->press('Tandai Semua Dibaca (1)')
                ->waitUntilMissingText('Tandai Semua Dibaca');

            $this->assertTrue((bool) $notifDua->fresh()->is_dibaca);

            // Hapus satu notifikasi dengan modal konfirmasi
            $browser->click('button[data-hapus-url$="/notifikasi/'.$notifSatu->id_notifikasi.'"]')
                ->waitFor('#modal-hapus-notifikasi[open]')
                ->within('#modal-hapus-notifikasi', function (Browser $modal) {
                    $modal->press('Ya, Hapus');
                })
                ->waitUntilMissingText($notifSatu->judul)
                ->assertSee($notifDua->judul);

            $this->assertNull(Notifikasi::find($notifSatu->id_notifikasi));
        });
    }

    public function test_klik_buka_detail_menandai_dibaca_dan_mengarahkan_ke_halaman_laporan(): void
    {
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();

        $laporan = $this->catat(Laporan::factory()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_status' => StatusLaporan::DIVERIFIKASI,
            'judul' => $this->penanda.' Lampu Taman Padam',
        ]));

        $notifikasi = $this->catat(Notifikasi::factory()->create([
            'id_user' => $warga->id_user,
            'id_laporan' => $laporan->id_laporan,
            'judul' => $this->penanda.' Status Diperbarui',
            'pesan' => 'Laporan Anda telah diverifikasi dan siap ditugaskan.',
            'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
            'url_tujuan' => '/warga/laporan/'.$laporan->id_laporan,
            'is_dibaca' => false,
            'dibaca_pada' => null,
        ]));

        $this->browse(function (Browser $browser) use ($warga, $laporan, $notifikasi) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/notifikasi')
                ->assertSee($notifikasi->judul)
                ->press('Buka Detail')
                ->waitForLocation('/warga/laporan/'.$laporan->id_laporan)
                ->assertSee($laporan->judul);

            $this->assertTrue((bool) $notifikasi->fresh()->is_dibaca);
        });
    }
}
