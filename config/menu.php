<?php

/*
 * Menu terpusat per role. Layout menampilkan butir menu sebagai link aktif jika
 * route-nya sudah terdaftar, dan sebagai teks "Segera" jika belum.
 * Anggota lain cukup membuat route dengan nama yang sama seperti di bawah ini.
 * 'auth' => true: butir menu warga hanya tampil untuk warga yang sudah login.
 */
return [

    'admin' => [
        ['label' => 'Dashboard', 'route' => 'admin.dashboard'],
        ['label' => 'Verifikasi Laporan', 'route' => 'admin.verifikasi.index'],
        ['label' => 'Semua Laporan', 'route' => 'admin.laporan.index'],
        ['label' => 'Penugasan', 'route' => 'admin.penugasan.index'],
        ['label' => 'Wilayah', 'route' => 'admin.wilayah.index'],
        ['label' => 'Kategori Masalah', 'route' => 'admin.kategori.index'],
        ['label' => 'Prioritas', 'route' => 'admin.prioritas.index'],
        ['label' => 'Fasilitas Kota', 'route' => 'admin.fasilitas.index'],
        ['label' => 'Unit Penanganan', 'route' => 'admin.unit.index'],
        ['label' => 'Inventaris Material', 'route' => 'admin.inventaris.index'],
        ['label' => 'Petugas Lapangan', 'route' => 'admin.petugas.index'],
        ['label' => 'Program Pemeliharaan', 'route' => 'admin.program.index'],
        ['label' => 'Konten Edukasi', 'route' => 'admin.edukasi.index'],
        ['label' => 'Ulasan Penanganan', 'route' => 'admin.ulasan.index'],
        ['label' => 'Aspirasi Warga', 'route' => 'admin.aspirasi.index'],
        ['label' => 'Chat Bantuan', 'route' => 'admin.percakapan.index'],
        ['label' => 'Riwayat Aktivitas', 'route' => 'admin.riwayat.index'],
        ['label' => 'Notifikasi', 'route' => 'notifikasi.index'],
    ],

    'petugas' => [
        ['label' => 'Dashboard', 'route' => 'petugas.dashboard'],
        ['label' => 'Tugas Saya', 'route' => 'petugas.tugas.index'],
        ['label' => 'Jadwal Penanganan', 'route' => 'petugas.jadwal.index'],
        ['label' => 'Inspeksi Fasilitas', 'route' => 'petugas.inspeksi.index'],
        ['label' => 'Notifikasi', 'route' => 'notifikasi.index'],
    ],

    'warga' => [
        ['label' => 'Beranda', 'route' => 'beranda'],
        ['label' => 'Buat Laporan', 'route' => 'warga.laporan.create', 'auth' => true],
        ['label' => 'Laporan Saya', 'route' => 'warga.laporan.index', 'auth' => true],
        ['label' => 'Lacak Laporan', 'route' => 'warga.lacak'],
        ['label' => 'Ulasan Penanganan', 'route' => 'warga.ulasan.index', 'auth' => true],
        ['label' => 'Edukasi', 'route' => 'edukasi.index'],
        ['label' => 'Aspirasi', 'route' => 'warga.aspirasi.index', 'auth' => true],
        ['label' => 'Chat Bantuan', 'route' => 'warga.percakapan.index', 'auth' => true],
        ['label' => 'Notifikasi', 'route' => 'notifikasi.index', 'auth' => true],
    ],

];
