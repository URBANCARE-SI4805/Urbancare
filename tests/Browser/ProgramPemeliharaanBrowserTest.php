<?php

namespace Tests\Browser;

use App\Models\ProgramPemeliharaan;
use App\Models\User;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-10 (Nisrina): Admin mengelola program pemeliharaan kota dan memantau dashboard admin.
 */
class ProgramPemeliharaanBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    protected function tearDown(): void
    {
        // Program (termasuk yang dibuat lewat browser) wajib dihapus lebih dulu
        // karena id_admin dan id_unit memakai restrictOnDelete.
        $idAdmin = collect($this->dataUji)
            ->filter(fn ($model) => $model instanceof User)
            ->map(fn (User $user) => $user->id_user)
            ->all();
        ProgramPemeliharaan::whereIn('id_admin', $idAdmin)->delete();

        $this->bersihkanDataUji();

        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $master
     * @param  array<string, mixed>  $atribut
     */
    private function buatProgram(User $admin, array $master, array $atribut = []): ProgramPemeliharaan
    {
        return ProgramPemeliharaan::factory()->create(array_merge([
            'id_admin' => $admin->id_user,
            'id_unit' => $master['unit']->id_unit,
            'id_wilayah' => $master['kelurahan']->id_wilayah,
            'id_fasilitas' => null,
        ], $atribut));
    }

    private function isiTanggal(Browser $browser, string $field, string $tanggal): Browser
    {
        $browser->script("document.getElementById('{$field}').value = '{$tanggal}';");

        return $browser;
    }

    /**
     * @return array<string, string> label kartu => angka
     */
    private function bacaKartuDashboard(Browser $browser, string $judulBagian): array
    {
        return $browser->script(<<<JS
            var bagian = Array.from(document.querySelectorAll('section')).find(function (s) {
                var h = s.querySelector('h2');
                return h && h.textContent.trim() === '{$judulBagian}';
            });
            var hasil = {};
            bagian.querySelectorAll('.grid > div').forEach(function (kartu) {
                var isi = kartu.querySelectorAll('div');
                hasil[isi[0].textContent.trim()] = isi[1].textContent.trim();
            });
            return hasil;
        JS)[0];
    }

    public function test_admin_menambah_program_lalu_tampil_di_detail_dan_dashboard(): void
    {
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $nama = $this->penanda.' Normalisasi Drainase';

        $this->browse(function (Browser $browser) use ($admin, $master, $nama) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/program')
                ->clickLink('+ Tambah Program')
                ->waitForText('Tambah Program Pemeliharaan Kota')
                ->type('nama_program', $nama)
                ->type('deskripsi', 'Pengerukan sedimen saluran utama sebelum musim hujan.')
                ->select('id_unit', (string) $master['unit']->id_unit)
                ->select('status', ProgramPemeliharaan::STATUS_BERJALAN)
                ->select('id_wilayah', (string) $master['kelurahan']->id_wilayah);

            // Tanggal paling awal agar program ini berada di urutan teratas dashboard.
            $this->isiTanggal($browser, 'tanggal_mulai', '2001-01-01');
            $this->isiTanggal($browser, 'tanggal_selesai', '2001-02-01');

            $browser->press('Simpan Program')
                ->waitForText('Program pemeliharaan kota berhasil ditambahkan.')
                ->assertPathIs('/admin/program');

            $program = ProgramPemeliharaan::where('nama_program', $nama)->firstOrFail();
            $this->assertSame((int) $admin->id_user, (int) $program->id_admin);
            $this->assertSame(ProgramPemeliharaan::STATUS_BERJALAN, $program->status);

            // Detail program
            $browser->visit('/admin/program?cari='.urlencode($this->penanda))
                ->clickLink($nama)
                ->waitForLocation('/admin/program/'.$program->id_program)
                ->assertSee('Informasi Program')
                ->assertSee('Pengerukan sedimen saluran utama sebelum musim hujan.')
                ->assertSee($master['unit']->nama_unit)
                ->assertSee($master['kelurahan']->nama_wilayah)
                ->assertSee($admin->name);

            // Dashboard admin: program muncul dan kartu ringkasan sesuai database
            $browser->visit('/admin/dashboard')
                ->assertSee('Dashboard Admin')
                ->assertSee('Selamat datang, '.$admin->name)
                ->assertSeeLink($nama);

            $kartu = $this->bacaKartuDashboard($browser, 'Ringkasan Program Pemeliharaan Kota');
            $this->assertSame((string) ProgramPemeliharaan::count(), $kartu['Total Program']);
            $this->assertSame(
                (string) ProgramPemeliharaan::where('status', ProgramPemeliharaan::STATUS_BERJALAN)->count(),
                $kartu['Sedang Berjalan']
            );
        });
    }

    public function test_tanggal_selesai_sebelum_tanggal_mulai_ditolak(): void
    {
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $nama = $this->penanda.' Program Tanggal Salah';

        $this->browse(function (Browser $browser) use ($admin, $master, $nama) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/program/create')
                ->type('nama_program', $nama)
                ->type('deskripsi', 'Program uji validasi rentang tanggal.')
                ->select('id_unit', (string) $master['unit']->id_unit);

            $this->isiTanggal($browser, 'tanggal_mulai', '2026-12-20');
            $this->isiTanggal($browser, 'tanggal_selesai', '2026-12-10');

            $browser->press('Simpan Program')
                ->waitForText('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.')
                ->assertPathIs('/admin/program/create')
                ->assertInputValue('nama_program', $nama);
        });

        $this->assertFalse(ProgramPemeliharaan::where('nama_program', $nama)->exists());
    }

    public function test_admin_mengubah_status_lalu_menghapus_program(): void
    {
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $program = $this->buatProgram($admin, $master, [
            'nama_program' => $this->penanda.' Perawatan Taman',
            'status' => ProgramPemeliharaan::STATUS_TERJADWAL,
        ]);
        $namaBaru = $this->penanda.' Revitalisasi Taman';

        $this->browse(function (Browser $browser) use ($admin, $program, $namaBaru) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/program/'.$program->id_program)
                ->clickLink('Ubah Program')
                ->waitForText('Ubah Program Pemeliharaan Kota')
                ->assertInputValue('nama_program', $program->nama_program)
                ->assertSelected('status', ProgramPemeliharaan::STATUS_TERJADWAL)
                ->type('nama_program', $namaBaru)
                ->select('status', ProgramPemeliharaan::STATUS_SELESAI)
                ->press('Perbarui Program')
                ->waitForText('Program pemeliharaan kota berhasil diperbarui.');

            $program->refresh();
            $this->assertSame($namaBaru, $program->nama_program);
            $this->assertSame(ProgramPemeliharaan::STATUS_SELESAI, $program->status);

            $browser->visit('/admin/program/'.$program->id_program)
                ->press('Hapus')
                ->acceptDialog()
                ->waitForText('Program pemeliharaan kota berhasil dihapus.')
                ->assertPathIs('/admin/program');

            $this->assertNull($program->fresh());
        });
    }

    public function test_filter_status_dan_pencarian_program(): void
    {
        $admin = $this->buatUser('admin');
        $master = $this->buatDataMaster();
        $berjalan = $this->buatProgram($admin, $master, [
            'nama_program' => $this->penanda.' Pengaspalan Jalan',
            'status' => ProgramPemeliharaan::STATUS_BERJALAN,
        ]);
        $ditunda = $this->buatProgram($admin, $master, [
            'nama_program' => $this->penanda.' Pengecatan Zebra Cross',
            'status' => ProgramPemeliharaan::STATUS_DITUNDA,
        ]);

        $this->browse(function (Browser $browser) use ($admin, $berjalan, $ditunda) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/admin/program')
                ->type('cari', $this->penanda)
                ->waitForReload(fn (Browser $b) => $b->press('Filter'))
                ->assertSee($berjalan->nama_program)
                ->assertSee($ditunda->nama_program)
                ->select('status', ProgramPemeliharaan::STATUS_DITUNDA)
                ->waitForReload(fn (Browser $b) => $b->press('Filter'))
                ->assertSee($ditunda->nama_program)
                ->assertDontSee($berjalan->nama_program)
                ->assertQueryStringHas('status', ProgramPemeliharaan::STATUS_DITUNDA)
                ->clickLink('Reset')
                ->waitForLocation('/admin/program')
                ->assertSelected('status', '')
                ->assertInputValue('cari', '');

            $browser->visit('/admin/program?cari='.urlencode($this->penanda.' tidak ada'))
                ->assertSee('Tidak ada program pemeliharaan yang cocok dengan filter atau pencarian tersebut.');
        });
    }

    public function test_warga_dan_petugas_tidak_bisa_membuka_program_dan_dashboard_admin(): void
    {
        $warga = $this->buatUser('warga');
        $petugas = $this->buatUser('petugas');

        $this->browse(function (Browser $browser) use ($warga, $petugas) {
            $this->masukSebagai($browser, $warga, '/')
                ->visit('/admin/program')
                ->assertSee('403')
                ->visit('/admin/dashboard')
                ->assertSee('403');

            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->visit('/admin/program/create')
                ->assertSee('403');
        });
    }
}
