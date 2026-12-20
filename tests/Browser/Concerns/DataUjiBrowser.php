<?php

namespace Tests\Browser\Concerns;

use App\Models\AspirasiSaran;
use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\Prioritas;
use App\Models\UnitPenanganan;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;

/**
 * Helper data uji untuk tes Dusk.
 *
 * Tes Dusk berjalan pada database aplikasi yang sama dengan server `artisan serve`,
 * jadi database TIDAK dikosongkan. Setiap data yang dibuat dicatat lalu dihapus
 * kembali di tearDown, termasuk laporan yang dibuat lewat browser beserta fotonya.
 */
trait DataUjiBrowser
{
    /** @var array<int, Model> */
    protected array $dataUji = [];

    protected string $penanda;

    protected function siapkanDataUji(): void
    {
        $this->dataUji = [];
        $this->penanda = 'Dusk '.Str::upper(Str::random(6));
    }

    protected function tearDown(): void
    {
        $this->bersihkanDataUji();

        parent::tearDown();
    }

    protected function catat(Model $model): Model
    {
        $this->dataUji[] = $model;

        return $model;
    }

    protected function buatUser(string $role): User
    {
        return $this->catat(User::factory()->{$role}()->create([
            'name' => $this->penanda.' '.ucfirst($role),
        ]));
    }

    /**
     * Data master minimal: kategori, kecamatan + kelurahan, prioritas, dan unit.
     *
     * @return array{kategori: KategoriMasalah, kecamatan: Wilayah, kelurahan: Wilayah, prioritas: Prioritas, unit: UnitPenanganan}
     */
    protected function buatDataMaster(): array
    {
        $kategori = $this->catat(KategoriMasalah::factory()->create([
            'nama_kategori' => $this->penanda.' Kategori',
        ]));
        $kecamatan = $this->catat(Wilayah::factory()->create([
            'nama_wilayah' => $this->penanda.' Kecamatan',
        ]));
        $kelurahan = $this->catat(Wilayah::factory()->kelurahan($kecamatan)->create([
            'nama_wilayah' => $this->penanda.' Kelurahan',
        ]));
        $prioritas = $this->catat(Prioritas::factory()->create([
            'nama_prioritas' => $this->penanda.' Prioritas',
        ]));
        $unit = $this->catat(UnitPenanganan::factory()->create([
            'id_kategori' => $kategori->id_kategori,
            'nama_unit' => $this->penanda.' Unit',
        ]));

        return compact('kategori', 'kecamatan', 'kelurahan', 'prioritas', 'unit');
    }

    /**
     * Login lewat form /login seperti pengguna sungguhan.
     */
    protected function masukSebagai(Browser $browser, User $user, string $tujuan): Browser
    {
        return $browser->logout()
            ->visit('/login')
            ->type('email', $user->email)
            ->type('password', 'password')
            ->press('Masuk')
            ->waitForLocation($tujuan, 15);
    }

    /**
     * Gambar PNG kecil sementara untuk diunggah sebagai foto kerusakan.
     */
    protected function buatFotoSementara(): string
    {
        $path = sys_get_temp_dir().'/urbancare-dusk-'.Str::random(8).'.png';

        if (function_exists('imagecreatetruecolor')) {
            $gambar = imagecreatetruecolor(40, 40);
            imagefill($gambar, 0, 0, imagecolorallocate($gambar, 200, 60, 60));
            imagepng($gambar, $path);
            imagedestroy($gambar);
        } else {
            // PNG 1x1 merah sebagai fallback jika ekstensi GD tidak aktif.
            $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
            file_put_contents($path, $png);
        }

        return $path;
    }

    protected function bersihkanDataUji(): void
    {
        $idUser = collect($this->dataUji)
            ->filter(fn ($model) => $model instanceof User)
            ->map(fn (User $user) => $user->id_user)
            ->all();

        // Laporan (termasuk yang dibuat lewat browser) beserta lampiran, ulasan, dan foto di disk.
        Laporan::whereIn('id_pelapor', $idUser)->get()->each(function (Laporan $laporan) {
            $idLaporan = $laporan->id_laporan;
            $laporan->delete();
            Storage::disk('public')->deleteDirectory('laporan/'.$idLaporan);
        });

        AspirasiSaran::whereIn('id_warga', $idUser)->delete();

        foreach (array_reverse($this->dataUji) as $model) {
            $model->newQuery()->whereKey($model->getKey())->delete();
        }

        $this->dataUji = [];

        foreach (glob(sys_get_temp_dir().'/urbancare-dusk-*.png') ?: [] as $berkas) {
            @unlink($berkas);
        }
    }
}
