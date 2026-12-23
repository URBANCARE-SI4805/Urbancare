<?php

namespace Tests\Browser;

use App\Models\Laporan;
use App\Models\StatusLaporan;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-14 (Lutfi): Riwayat tercatat otomatis dari aksi nyata admin & petugas
 * lalu tampil berurutan di timeline laporan.
 */
class RiwayatTimelineBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    private ?int $idLaporanUji = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
        $this->idLaporanUji = null;
    }

    protected function tearDown(): void
    {
        if ($this->idLaporanUji !== null) {
            Storage::disk('public')->deleteDirectory('penanganan/'.$this->idLaporanUji);
        }

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    /**
     * @return array<int, array{status: string, peran: string, nama: string, catatan: string}>
     */
    private function bacaTimeline(Browser $browser): array
    {
        return $browser->script(<<<'JS'
            return Array.from(document.querySelectorAll('section ol > li')).map(function (li) {
                var badges = li.querySelector('div > div').children;
                return {
                    status: badges[0].textContent.trim(),
                    peran: badges[1].textContent.trim(),
                    nama: badges[2].textContent.trim(),
                    catatan: li.querySelector('p').textContent.trim()
                };
            });
        JS)[0];
    }

    public function test_aksi_admin_dan_petugas_tercatat_berurutan_di_timeline(): void
    {
        $admin = $this->buatUser('admin');
        $petugas = $this->buatUser('petugas');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();

        $laporan = Laporan::factory()->menungguVerifikasi()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'judul' => $this->penanda.' Jalan berlubang besar',
        ]);
        $this->idLaporanUji = $laporan->id_laporan;

        $catatanProgres = 'Lubang sudah dibersihkan dan diberi rambu.';
        $catatanSelesai = 'Penambalan aspal selesai dikerjakan.';

        $this->browse(function (Browser $browser) use ($admin, $petugas, $master, $laporan, $catatanProgres, $catatanSelesai) {
            // Timeline masih kosong
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/riwayat/'.$laporan->id_laporan)
                ->assertSee('Belum ada catatan riwayat aktivitas untuk laporan ini.')
                // 1. Admin memverifikasi
                ->visit('/admin/verifikasi/'.$laporan->id_laporan)
                ->select('id_kategori', $master['kategori']->id_kategori)
                ->select('id_prioritas', $master['prioritas']->id_prioritas)
                ->select('id_unit', $master['unit']->id_unit)
                ->press('Terima Laporan')
                ->waitForText('berhasil diverifikasi')
                // 2. Admin menugaskan petugas
                ->visit('/admin/penugasan/'.$laporan->id_laporan)
                ->select('id_petugas', $petugas->id_user)
                ->press('Tugaskan Petugas')
                ->waitForText("ditugaskan kepada {$petugas->name}.");

            // 3. Petugas mengirim progres, 4. lalu menyelesaikan
            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/petugas/tugas/'.$laporan->id_laporan)
                ->type('#progres_catatan', $catatanProgres)
                ->press('Simpan Progres')
                ->waitForText('berhasil disimpan.')
                ->type('#selesai_catatan', $catatanSelesai)
                ->type('hasil_penanganan', 'Permukaan jalan kembali rata dan aman.')
                ->attach('#selesai_foto', $this->buatFotoSementara())
                ->press('Selesaikan Penanganan')
                ->acceptDialog()
                ->waitForText('berhasil diselesaikan.');

            $this->assertSame(StatusLaporan::SELESAI, (int) $laporan->fresh()->id_status);

            // Admin melihat timeline lengkap dan berurutan
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/riwayat/'.$laporan->id_laporan)
                ->assertSee('Timeline Riwayat Laporan')
                ->assertSee($laporan->nomor_tiket)
                ->assertSee('4 catatan')
                ->assertSee($petugas->name);

            $timeline = $this->bacaTimeline($browser);

            $this->assertSame(
                ['Diverifikasi', 'Ditugaskan', 'Diproses', 'Selesai'],
                array_column($timeline, 'status')
            );
            $this->assertSame(['Admin', 'Admin', 'Petugas', 'Petugas'], array_column($timeline, 'peran'));
            $this->assertSame(
                [$admin->name, $admin->name, $petugas->name, $petugas->name],
                array_column($timeline, 'nama')
            );
            $this->assertSame(
                ['Laporan diverifikasi', "Ditugaskan kepada {$petugas->name}", $catatanProgres, $catatanSelesai],
                array_column($timeline, 'catatan')
            );

            // Riwayat juga muncul di daftar aktivitas, terbaru di atas
            $browser->visit('/admin/riwayat?cari='.urlencode($laporan->nomor_tiket))
                ->assertSeeIn('tbody tr:first-child', $catatanSelesai);
        });
    }

    public function test_penolakan_laporan_tercatat_dengan_alasannya(): void
    {
        $admin = $this->buatUser('admin');
        $warga = $this->buatUser('warga');
        $master = $this->buatDataMaster();
        $alasan = 'Lokasi laporan berada di luar wilayah kota.';

        $laporan = Laporan::factory()->menungguVerifikasi()->create([
            'id_pelapor' => $warga->id_user,
            'id_kategori' => $master['kategori']->id_kategori,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'judul' => $this->penanda.' Laporan di luar kota',
        ]);

        $this->browse(function (Browser $browser) use ($admin, $laporan, $alasan) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/verifikasi/'.$laporan->id_laporan)
                ->click('#tombol-tolak')
                ->waitFor('#form-tolak:not(.hidden)')
                ->type('alasan_penolakan', $alasan)
                ->press('Tolak Laporan')
                ->acceptDialog()
                ->waitForText('ditolak.')
                ->visit('/admin/riwayat/'.$laporan->id_laporan)
                ->assertSee('1 catatan');

            $timeline = $this->bacaTimeline($browser);

            $this->assertCount(1, $timeline);
            $this->assertSame('Ditolak', $timeline[0]['status']);
            $this->assertSame('Admin', $timeline[0]['peran']);
            $this->assertSame($alasan, $timeline[0]['catatan']);
        });
    }
}
