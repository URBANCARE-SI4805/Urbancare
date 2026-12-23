<?php

namespace Tests\Browser;

use App\Models\KategoriMasalah;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\DataUjiBrowser;
use Tests\DuskTestCase;

/**
 * PBI-01 (Nisrina): Registrasi warga, login/logout per role, dan beranda warga.
 */
class AutentikasiDanBerandaBrowserTest extends DuskTestCase
{
    use DataUjiBrowser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanDataUji();
    }

    private function emailUnik(string $awalan): string
    {
        return $awalan.'.'.Str::lower(Str::random(8)).'@dusk.urbancare.test';
    }

    public function test_tamu_mendaftar_akun_warga_lalu_otomatis_masuk_ke_beranda(): void
    {
        $nama = $this->penanda.' Warga Baru';
        $email = $this->emailUnik('daftar');

        $this->browse(function (Browser $browser) use ($nama, $email) {
            $browser->logout()
                ->visit('/')
                ->clickLink('Daftar')
                ->waitForText('Daftar Akun Warga')
                ->assertPathIs('/register')
                ->type('name', $nama)
                ->type('email', $email)
                ->type('no_hp', '081234567890')
                ->type('password', 'rahasia123')
                ->type('password_confirmation', 'rahasia123')
                ->press('Daftar')
                ->waitForText('Akun berhasil dibuat. Selamat datang di UrbanCare!')
                ->assertPathIs('/')
                ->assertSee('Halo, '.$nama)
                ->click('[data-dropdown-trigger]')
                ->waitFor('#nav-dropdown-profil-warga')
                ->assertSee('Keluar');
        });

        $pengguna = User::where('email', $email)->firstOrFail();
        $this->catat($pengguna);

        $this->assertSame(User::ROLE_WARGA, $pengguna->role);
        $this->assertSame('081234567890', $pengguna->no_hp);
    }

    public function test_pendaftaran_ditolak_jika_email_terpakai_dan_konfirmasi_kata_sandi_berbeda(): void
    {
        $wargaLama = $this->buatUser('warga');

        $this->browse(function (Browser $browser) use ($wargaLama) {
            $browser->logout()
                ->visit('/register')
                ->type('name', $this->penanda.' Duplikat')
                ->type('email', $wargaLama->email)
                ->type('no_hp', '081234567890')
                ->type('password', 'rahasia123')
                ->type('password_confirmation', 'rahasia999')
                ->press('Daftar')
                ->waitForText('Email sudah digunakan.')
                ->assertSee('Konfirmasi kata sandi tidak cocok.')
                ->assertPathIs('/register')
                // Nilai yang sudah diisi tetap dipertahankan
                ->assertInputValue('name', $this->penanda.' Duplikat');
        });

        $this->assertSame(1, User::where('email', $wargaLama->email)->count());
    }

    public function test_nomor_hp_berisi_huruf_ditolak(): void
    {
        $email = $this->emailUnik('hp');

        $this->browse(function (Browser $browser) use ($email) {
            $browser->logout()
                ->visit('/register')
                ->type('name', $this->penanda.' HP Salah')
                ->type('email', $email)
                ->type('no_hp', '08123abcde45')
                ->type('password', 'rahasia123')
                ->type('password_confirmation', 'rahasia123')
                ->press('Daftar')
                ->waitForText('Nomor HP hanya boleh berisi angka.')
                ->assertPathIs('/register');
        });

        $this->assertFalse(User::where('email', $email)->exists());
    }

    public function test_setiap_role_diarahkan_ke_halaman_utamanya_setelah_login(): void
    {
        $admin = $this->buatUser('admin');
        $petugas = $this->buatUser('petugas');
        $warga = $this->buatUser('warga');

        $this->browse(function (Browser $browser) use ($admin, $petugas, $warga) {
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->assertSee('Dashboard Admin');

            $this->masukSebagai($browser, $petugas, '/petugas/dashboard')
                ->assertSee('Dashboard Petugas');

            $this->masukSebagai($browser, $warga, '/')
                ->assertSee('Halo, '.$warga->name);

            // Admin yang membuka beranda diarahkan kembali ke dashboard-nya
            $this->masukSebagai($browser, $admin, '/admin/dashboard')
                ->visit('/')
                ->waitForLocation('/admin/dashboard');
        });
    }

    public function test_login_dengan_kata_sandi_salah_ditolak(): void
    {
        $warga = $this->buatUser('warga');

        $this->browse(function (Browser $browser) use ($warga) {
            $browser->logout()
                ->visit('/login')
                ->assertSee('Masuk ke UrbanCare')
                ->type('email', $warga->email)
                ->type('password', 'bukan-password')
                ->press('Masuk')
                ->waitForText('Email atau password salah.')
                ->assertPathIs('/login')
                ->assertInputValue('email', $warga->email)
                ->assertGuest();
        });
    }

    public function test_tamu_yang_membuka_halaman_admin_kembali_ke_halaman_itu_setelah_login(): void
    {
        $admin = $this->buatUser('admin');

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->logout()
                ->visit('/admin/program')
                ->waitForLocation('/login')
                ->type('email', $admin->email)
                ->type('password', 'password')
                ->press('Masuk')
                ->waitForLocation('/admin/program')
                ->assertSee('Program Pemeliharaan Kota');
        });
    }

    public function test_keluar_mengembalikan_pengguna_ke_beranda_sebagai_tamu(): void
    {
        $warga = $this->buatUser('warga');
        $kategori = $this->catat(KategoriMasalah::factory()->create([
            'nama_kategori' => $this->penanda.' Trotoar Rusak',
            'deskripsi' => 'Trotoar berlubang atau paving lepas.',
        ]));

        $this->browse(function (Browser $browser) use ($warga, $kategori) {
            $this->masukSebagai($browser, $warga, '/')
                ->assertSee('Halo, '.$warga->name)
                ->click('[data-dropdown-trigger]')
                ->waitFor('#nav-dropdown-profil-warga')
                ->press('Keluar')
                ->waitForLocation('/')
                ->assertGuest()
                ->assertDontSee('Halo, '.$warga->name)
                ->assertSeeLink('Masuk')
                ->assertSeeLink('Daftar')
                ->assertSee('Laporkan Kerusakan Fasilitas Kota dengan Mudah')
                // Kategori masalah dari data master tampil di beranda
                ->assertSee($kategori->nama_kategori)
                ->assertSee('Trotoar berlubang atau paving lepas.');
        });
    }
}
