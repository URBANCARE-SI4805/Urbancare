<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-14 (Lutfi): Admin memantau daftar riwayat aktivitas sistem beserta pencarian dan filter.
 *
 * Riwayat ikut terhapus bersama laporan uji (cascadeOnDelete) sebelum user dihapus.
 */
class RiwayatAktivitasBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    /**
     * Laporan berisi tiga riwayat dari tiga peran berbeda.
     *
     * @return array{admin: User, petugas: User, warga: User, laporan: Laporan}
     */
    private function siapkanRiwayat(): array
    {
        $admin = $this->buatUser('admin');
        $petugas = $this->buatUser('petugas');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();

        $laporan = Laporan::factory()->diproses()->create([
            'id_pelapor' => $warga->id_user,
            'id_petugas' => $petugas->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_prioritas' => $master['prioritas']->id_prioritas,
            'id_unit' => $master['unit']->id_unit,
            'judul' => $this->penanda.' Jembatan retak',
        ]);

        foreach ([
            [$warga, StatusLaporan::MENUNGGU_VERIFIKASI, $this->penanda.' catatan warga mengirim laporan'],
            [$admin, StatusLaporan::DIVERIFIKASI, $this->penanda.' catatan admin memverifikasi'],
            [$petugas, StatusLaporan::DIPROSES, $this->penanda.' catatan petugas di lapangan'],
        ] as [$pelaku, $idStatus, $catatan]) {
            RiwayatLaporan::factory()->create([
                'id_laporan' => $laporan->id_laporan,
                'id_user' => $pelaku->id_user,
                'id_status' => $idStatus,
                'catatan' => $catatan,
            ]);
        }

        return compact('admin', 'petugas', 'warga', 'laporan');
    }

    public function test_admin_mencari_riwayat_dan_melihat_pelaku_beserta_perannya(): void
    {
        ['admin' => $admin, 'petugas' => $petugas, 'warga' => $warga, 'laporan' => $laporan] = $this->siapkanRiwayat();

        $this->browse(function (Browser $browser) use ($admin, $petugas, $warga, $laporan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->clickLink('Riwayat Aktivitas')
                ->waitForLocation('/admin/riwayat')
                ->assertSee('Riwayat Aktivitas Sistem')
                ->type('cari', $this->penanda)
                ->press('Filter')
                ->waitForText($this->penanda.' catatan petugas di lapangan')
                ->assertSeeIn('tbody', $laporan->nomor_tiket)
                ->assertSeeIn('tbody', $laporan->judul)
                ->assertSeeIn('tbody', $this->penanda.' catatan warga mengirim laporan')
                ->assertSeeIn('tbody', $this->penanda.' catatan admin memverifikasi')
                ->assertSeeIn('tbody', $admin->name)
                ->assertSeeIn('tbody', $petugas->name)
                ->assertSeeIn('tbody', $warga->name)
                ->assertSeeIn('tbody', 'Petugas')
                ->assertSeeIn('tbody', 'Warga');

            // Urutan terbaru di atas: catatan petugas (paling akhir dibuat) tampil pertama
            $catatanPertama = $browser->script(<<<'JS'
                return document.querySelector('tbody tr').textContent;
            JS)[0];
            $this->assertStringContainsString($this->penanda.' catatan petugas di lapangan', $catatanPertama);
        });
    }

    public function test_filter_peran_status_dan_nomor_tiket(): void
    {
        ['admin' => $admin, 'laporan' => $laporan] = $this->siapkanRiwayat();
        $cari = urlencode($this->penanda);

        $this->browse(function (Browser $browser) use ($admin, $laporan, $cari) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                // Filter peran petugas
                ->visit('/admin/riwayat?cari='.$cari)
                ->select('peran', User::ROLE_PETUGAS)
                ->press('Filter')
                ->waitUntilMissingText($this->penanda.' catatan admin memverifikasi')
                ->assertQueryStringHas('peran', User::ROLE_PETUGAS)
                ->assertSee($this->penanda.' catatan petugas di lapangan')
                ->assertDontSee($this->penanda.' catatan warga mengirim laporan')
                // Filter status Diverifikasi
                ->visit('/admin/riwayat?status='.StatusLaporan::DIVERIFIKASI.'&cari='.$cari)
                ->assertSelected('status', (string) StatusLaporan::DIVERIFIKASI)
                ->assertSee($this->penanda.' catatan admin memverifikasi')
                ->assertDontSee($this->penanda.' catatan petugas di lapangan')
                // Pencarian nomor tiket menampilkan seluruh riwayat laporan tersebut
                ->visit('/admin/riwayat?cari='.urlencode($laporan->nomor_tiket))
                ->assertSee($this->penanda.' catatan warga mengirim laporan')
                ->assertSee($this->penanda.' catatan admin memverifikasi')
                ->assertSee($this->penanda.' catatan petugas di lapangan')
                ->clickLink('Reset')
                ->assertPathIs('/admin/riwayat')
                ->assertQueryStringMissing('cari');
        });
    }

    public function test_filter_rentang_tanggal_tanpa_hasil_menampilkan_pesan_kosong(): void
    {
        ['admin' => $admin] = $this->siapkanRiwayat();
        $besok = now()->addDay()->toDateString();

        $this->browse(function (Browser $browser) use ($admin, $besok) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/riwayat?cari='.urlencode($this->penanda).'&tanggal_mulai='.$besok)
                ->assertInputValue('tanggal_mulai', $besok)
                ->assertSee('Tidak ada riwayat aktivitas yang cocok dengan filter atau pencarian tersebut.')
                // Rentang hari ini menampilkan riwayat yang baru dibuat
                ->visit('/admin/riwayat?cari='.urlencode($this->penanda)
                    .'&tanggal_mulai='.now()->toDateString().'&tanggal_selesai='.now()->toDateString())
                ->assertSee($this->penanda.' catatan admin memverifikasi');
        });
    }

    public function test_tautan_nomor_tiket_membuka_timeline_laporan(): void
    {
        ['admin' => $admin, 'warga' => $warga, 'laporan' => $laporan] = $this->siapkanRiwayat();

        $this->browse(function (Browser $browser) use ($admin, $warga, $laporan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/riwayat?cari='.urlencode($laporan->nomor_tiket))
                ->clickLink($laporan->nomor_tiket)
                ->waitForLocation('/admin/riwayat/'.$laporan->id_laporan)
                ->assertSee('Timeline Riwayat Laporan')
                ->assertSee($laporan->judul)
                ->assertSee($warga->name)
                ->assertSee('3 catatan')
                ->clickLink('Kembali ke Riwayat Aktivitas')
                ->assertPathIs('/admin/riwayat');
        });
    }

    public function test_halaman_riwayat_tidak_bisa_diakses_petugas_dan_warga(): void
    {
        $petugas = $this->buatUser('petugas');
        $warga = $this->buatUser('warga');

        $this->browse(function (Browser $browser) use ($petugas, $warga) {
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/admin/riwayat')
                ->assertSee('403');

            $this->masukSebagai($browser, $warga, '/')
                ->visit('/admin/riwayat')
                ->assertSee('403');
        });
    }
}
