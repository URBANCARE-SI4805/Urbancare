<?php

use App\Http\Controllers\Admin\AspirasiSaranController as AdminAspirasiSaranController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\FasilitasKotaController;
use App\Http\Controllers\Admin\InventarisMaterialController;
use App\Http\Controllers\Admin\KategoriController;
use App\Http\Controllers\Admin\KontenEdukasiController as AdminKontenEdukasiController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\PenugasanController;
use App\Http\Controllers\Admin\PercakapanBantuanController as AdminPercakapanBantuanController;
use App\Http\Controllers\Admin\PetugasController as AdminPetugasController;
use App\Http\Controllers\Admin\PrioritasController;
use App\Http\Controllers\Admin\ProgramPemeliharaanController;
use App\Http\Controllers\Admin\RiwayatLaporanController as AdminRiwayatLaporanController;
use App\Http\Controllers\Admin\UlasanPenangananController as AdminUlasanPenangananController;
use App\Http\Controllers\Admin\UnitPenangananController;
use App\Http\Controllers\Admin\VerifikasiController;
use App\Http\Controllers\Admin\WilayahController;
use App\Http\Controllers\Api\WilayahController as ApiWilayahController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\EdukasiController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\Petugas\DashboardController as PetugasDashboardController;
use App\Http\Controllers\Petugas\InspeksiFasilitasController;
use App\Http\Controllers\Petugas\JadwalPenangananController;
use App\Http\Controllers\Petugas\TugasController;
use App\Http\Controllers\Warga\AspirasiSaranController as WargaAspirasiSaranController;
use App\Http\Controllers\Warga\BerandaController;
use App\Http\Controllers\Warga\LacakLaporanController;
use App\Http\Controllers\Warga\LaporanController;
use App\Http\Controllers\Warga\PercakapanBantuanController as WargaPercakapanBantuanController;
use App\Http\Controllers\Warga\UlasanPenangananController as WargaUlasanPenangananController;
use Illuminate\Support\Facades\Route;

// === PBI-01: Autentikasi & Beranda (Siti) ===
Route::get('/', [BerandaController::class, 'index'])->name('beranda');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.proses');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.proses');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.dashboard');

// sementara — diganti oleh PBI-07 (Rafli)
Route::get('/petugas/dashboard', [PetugasDashboardController::class, 'index'])
    ->middleware(['auth', 'role:petugas'])
    ->name('petugas.dashboard');
// === Akhir PBI-01 ===

// === PBI-02: Wilayah & Kategori (Rafli) ===
Route::get('/wilayah/{kecamatan}/kelurahan', [ApiWilayahController::class, 'kelurahan'])
    ->name('wilayah.kelurahan');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('kategori', KategoriController::class)
        ->parameters(['kategori' => 'kategori'])
        ->except(['show']);

    Route::resource('wilayah', WilayahController::class)
        ->parameters(['wilayah' => 'wilayah'])
        ->except(['show']);
});
// === Akhir PBI-02 ===

// === PBI-03: Prioritas & Fasilitas Kota (Lutfi) ===
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('prioritas', PrioritasController::class)
        ->parameters(['prioritas' => 'prioritas'])
        ->except(['show']);

    Route::resource('fasilitas', FasilitasKotaController::class)
        ->parameters(['fasilitas' => 'fasilitas'])
        ->except(['show']);
});
// === Akhir PBI-03 ===

// === PBI-05: Unit Penanganan & Inventaris Material (Farhan) ===
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('unit', UnitPenangananController::class)
        ->parameters(['unit' => 'unit'])
        ->except(['show']);

    Route::resource('inventaris', InventarisMaterialController::class)
        ->parameters(['inventaris' => 'inventaris'])
        ->except(['show']);

    Route::resource('petugas', AdminPetugasController::class)
        ->parameters(['petugas' => 'petugas'])
        ->except(['show']);
});
// === Akhir PBI-05 ===

// === PBI-04: Laporan Warga (Fie) ===
Route::middleware(['auth', 'role:warga'])->prefix('warga')->name('warga.')->group(function () {
    Route::resource('laporan', LaporanController::class)
        ->parameters(['laporan' => 'laporan'])
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
});
// === Akhir PBI-04 ===

// === PBI-06: Verifikasi Laporan (Fie) ===
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
    Route::get('verifikasi/{laporan}', [VerifikasiController::class, 'show'])->name('verifikasi.show');
    Route::post('verifikasi/{laporan}/terima', [VerifikasiController::class, 'terima'])->name('verifikasi.terima');
    Route::post('verifikasi/{laporan}/tolak', [VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');
});
// === Akhir PBI-06 ===

// === PBI-07: Penugasan Petugas (Rafli) ===
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('penugasan', [PenugasanController::class, 'index'])->name('penugasan.index');
    Route::get('penugasan/{laporan}', [PenugasanController::class, 'show'])->name('penugasan.show');
    Route::post('penugasan/{laporan}', [PenugasanController::class, 'simpan'])->name('penugasan.simpan');
});
// === Akhir PBI-07 ===

// === PBI-09: Pembaruan Progres & Hasil Penanganan (Lutfi) ===
Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('tugas', [TugasController::class, 'index'])->name('tugas.index');
    Route::get('tugas/{laporan}', [TugasController::class, 'show'])->name('tugas.show');
    Route::post('tugas/{laporan}/progres', [TugasController::class, 'simpanProgres'])->name('tugas.progres');
    Route::post('tugas/{laporan}/selesai', [TugasController::class, 'selesaikan'])->name('tugas.selesai');
});
// === Akhir PBI-09 ===

// === PBI-12: Pelacakan Laporan Warga (Rafli) ===
Route::get('/lacak', [LacakLaporanController::class, 'index'])->name('warga.lacak');

Route::middleware(['auth', 'role:warga'])->prefix('warga')->name('warga.')->group(function () {
    Route::get('laporan/{laporan}', [LaporanController::class, 'show'])
        ->whereNumber('laporan')
        ->name('laporan.show');
});
// === Akhir PBI-12 ===

// === PBI-08 (SCRUM-12) - Farhan ===
Route::middleware(['auth', 'role:petugas'])->prefix('petugas')->name('petugas.')->group(function () {
    Route::resource('inspeksi', InspeksiFasilitasController::class)
        ->parameters(['inspeksi' => 'inspeksi']);

    Route::resource('jadwal', JadwalPenangananController::class)
        ->parameters(['jadwal' => 'jadwal']);
});
// === Akhir PBI-08 ===

// === PBI-10: Program Pemeliharaan Kota & Dashboard Admin (Nisrian) ===
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('program', ProgramPemeliharaanController::class)
        ->parameters(['program' => 'program'])
        ->whereNumber('program');
});
// === Akhir PBI-10 ===

// === PBI-11: Ulasan Penanganan serta Aspirasi dan Saran (Fie) ===
Route::middleware(['auth', 'role:warga'])->prefix('warga')->name('warga.')->group(function () {
    Route::get('ulasan', [WargaUlasanPenangananController::class, 'index'])->name('ulasan.index');
    Route::get('laporan/{laporan}/ulasan/buat', [WargaUlasanPenangananController::class, 'create'])
        ->whereNumber('laporan')
        ->name('ulasan.create');
    Route::post('laporan/{laporan}/ulasan', [WargaUlasanPenangananController::class, 'store'])
        ->whereNumber('laporan')
        ->name('ulasan.store');
    Route::get('ulasan/{ulasan}/ubah', [WargaUlasanPenangananController::class, 'edit'])
        ->whereNumber('ulasan')
        ->name('ulasan.edit');
    Route::put('ulasan/{ulasan}', [WargaUlasanPenangananController::class, 'update'])
        ->whereNumber('ulasan')
        ->name('ulasan.update');
    Route::delete('ulasan/{ulasan}', [WargaUlasanPenangananController::class, 'destroy'])
        ->whereNumber('ulasan')
        ->name('ulasan.destroy');

    Route::get('aspirasi', [WargaAspirasiSaranController::class, 'index'])->name('aspirasi.index');
    Route::get('aspirasi/buat', [WargaAspirasiSaranController::class, 'create'])->name('aspirasi.create');
    Route::post('aspirasi', [WargaAspirasiSaranController::class, 'store'])->name('aspirasi.store');
    Route::get('aspirasi/{aspirasi}', [WargaAspirasiSaranController::class, 'show'])
        ->whereNumber('aspirasi')
        ->name('aspirasi.show');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('ulasan', [AdminUlasanPenangananController::class, 'index'])->name('ulasan.index');
    Route::get('ulasan/{ulasan}', [AdminUlasanPenangananController::class, 'show'])
        ->whereNumber('ulasan')
        ->name('ulasan.show');

    Route::get('aspirasi', [AdminAspirasiSaranController::class, 'index'])->name('aspirasi.index');
    Route::get('aspirasi/{aspirasi}', [AdminAspirasiSaranController::class, 'show'])
        ->whereNumber('aspirasi')
        ->name('aspirasi.show');
    Route::put('aspirasi/{aspirasi}', [AdminAspirasiSaranController::class, 'update'])
        ->whereNumber('aspirasi')
        ->name('aspirasi.update');
    Route::delete('aspirasi/{aspirasi}', [AdminAspirasiSaranController::class, 'destroy'])
        ->whereNumber('aspirasi')
        ->name('aspirasi.destroy');
});
// === Akhir PBI-11 ===

// === PBI-13 (SCRUM-18) - Farhan ===
Route::middleware('auth')->prefix('notifikasi')->name('notifikasi.')->group(function () {
    Route::get('/', [NotifikasiController::class, 'index'])->name('index');
    Route::post('/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('baca-semua');
    Route::patch('/{notifikasi}/baca', [NotifikasiController::class, 'baca'])
        ->whereNumber('notifikasi')
        ->name('baca');
    Route::delete('/{notifikasi}', [NotifikasiController::class, 'destroy'])
        ->whereNumber('notifikasi')
        ->name('destroy');
});
// === Akhir PBI-13 ===

// === PBI-14 (SCRUM-19) - Lutfi ===
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('riwayat', [AdminRiwayatLaporanController::class, 'index'])->name('riwayat.index');
    Route::get('riwayat/{laporan}', [AdminRiwayatLaporanController::class, 'show'])
        ->whereNumber('laporan')
        ->name('riwayat.show');
});
// === Akhir PBI-14 ===

// === PBI-15 (SCRUM-20) - Siti ===
Route::get('/edukasi', [EdukasiController::class, 'index'])->name('edukasi.index');
Route::get('/edukasi/{edukasi:slug}', [EdukasiController::class, 'show'])->name('edukasi.show');

Route::middleware(['auth', 'role:warga'])->prefix('warga')->name('warga.')->group(function () {
    Route::get('percakapan', [WargaPercakapanBantuanController::class, 'index'])->name('percakapan.index');
    Route::get('percakapan/buat', [WargaPercakapanBantuanController::class, 'create'])->name('percakapan.create');
    Route::post('percakapan', [WargaPercakapanBantuanController::class, 'store'])->name('percakapan.store');
    Route::get('percakapan/{percakapan}', [WargaPercakapanBantuanController::class, 'show'])
        ->whereNumber('percakapan')
        ->name('percakapan.show');
    Route::post('percakapan/{percakapan}/balas', [WargaPercakapanBantuanController::class, 'balas'])
        ->whereNumber('percakapan')
        ->name('percakapan.balas');
    Route::patch('percakapan/{percakapan}/status', [WargaPercakapanBantuanController::class, 'ubahStatus'])
        ->whereNumber('percakapan')
        ->name('percakapan.status');
    Route::delete('percakapan/{percakapan}', [WargaPercakapanBantuanController::class, 'destroy'])
        ->whereNumber('percakapan')
        ->name('percakapan.destroy');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('edukasi', AdminKontenEdukasiController::class)
        ->parameters(['edukasi' => 'edukasi'])
        ->whereNumber('edukasi');

    Route::get('percakapan', [AdminPercakapanBantuanController::class, 'index'])->name('percakapan.index');
    Route::get('percakapan/{percakapan}', [AdminPercakapanBantuanController::class, 'show'])
        ->whereNumber('percakapan')
        ->name('percakapan.show');
    Route::post('percakapan/{percakapan}/balas', [AdminPercakapanBantuanController::class, 'balas'])
        ->whereNumber('percakapan')
        ->name('percakapan.balas');
    Route::patch('percakapan/{percakapan}/status', [AdminPercakapanBantuanController::class, 'ubahStatus'])
        ->whereNumber('percakapan')
        ->name('percakapan.status');
    Route::delete('percakapan/{percakapan}', [AdminPercakapanBantuanController::class, 'destroy'])
        ->whereNumber('percakapan')
        ->name('percakapan.destroy');
});
// === Akhir PBI-15 ===

// === PBI-16 (SCRUM-24) - Siti ===
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('laporan', [AdminLaporanController::class, 'index'])->name('laporan.index');
    Route::get('laporan/ekspor', [AdminLaporanController::class, 'ekspor'])->name('laporan.ekspor');
    Route::get('laporan/{laporan}', [AdminLaporanController::class, 'show'])
        ->whereNumber('laporan')
        ->name('laporan.show');
});
// === Akhir PBI-16 ===
