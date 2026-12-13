<?php

namespace Database\Seeders;

use App\Models\KontenEdukasi;
use App\Models\User;
use Illuminate\Database\Seeder;

class KontenEdukasiSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $admin = User::where('role', User::ROLE_ADMIN)->first();
        if ($admin === null) {
            return;
        }

        $daftarArtikel = [
            [
                'slug' => 'panduan-melaporkan-kerusakan-jalan-dengan-foto-jelas',
                'judul' => 'Panduan Melaporkan Kerusakan Jalan dengan Foto yang Jelas',
                'kategori' => KontenEdukasi::KATEGORI_PANDUAN,
                'ringkasan' => 'Tips mengambil foto kerusakan dan mencantumkan titik lokasi agar laporan cepat diverifikasi admin.',
                'isi' => "Agar laporan kerusakan jalan segera diverifikasi dan ditangani petugas lapangan, pastikan foto diambil pada jarak yang memperlihatkan ukuran lubang serta kondisi sekitar jalan.\n\nCantumkan patokan alamat yang jelas seperti nama jalan, nomor bangunan terdekat, serta pilih kelurahan dan kecamatan yang sesuai.",
                'is_terbit' => true,
            ],
            [
                'slug' => 'menjaga-saluran-drainase-tetap-lancar-di-musim-hujan',
                'judul' => 'Menjaga Saluran Drainase Tetap Lancar di Musim Hujan',
                'kategori' => KontenEdukasi::KATEGORI_DRAINASE,
                'ringkasan' => 'Langkah sederhana warga untuk mencegah genangan air akibat sampah yang menyumbat saluran drainase.',
                'isi' => "Genangan air di jalan perkotaan sering disebabkan oleh penumpukan sampah plastik dan sedimen di mulut saluran air.\n\nWarga diimbau tidak membuang sampah ke selokan dan segera melaporkan saluran drainase yang tersumbat melalui UrbanCare sebelum hujan deras turun.",
                'is_terbit' => true,
            ],
            [
                'slug' => 'pentingnya-penerangan-jalan-umum-untuk-keamanan-lingkungan',
                'judul' => 'Pentingnya Penerangan Jalan Umum untuk Keamanan Lingkungan',
                'kategori' => KontenEdukasi::KATEGORI_PENERANGAN,
                'ringkasan' => 'Peran lampu PJU dalam mencegah kecelakaan lalu lintas dan menjaga keamanan lingkungan pada malam hari.',
                'isi' => "Lampu Penerangan Jalan Umum (PJU) yang berfungsi baik membantu visibilitas pengendara dan pejalan kaki saat malam hari.\n\nApabila menemukan lampu PJU yang padam, berkedip, atau tiang miring, laporkan segera agar tim teknisi dapat menjadwalkan pemeriksaan.",
                'is_terbit' => true,
            ],
            [
                'slug' => 'draf-rencana-perawatan-taman-kota-triwulan-mendatang',
                'judul' => 'Draf Rencana Perawatan Taman Kota Triwulan Mendatang',
                'kategori' => KontenEdukasi::KATEGORI_TAMAN,
                'ringkasan' => 'Catatan internal persiapan kampanye perawatan ruang terbuka hijau bersama komunitas warga.',
                'isi' => 'Konten ini masih berupa draf internal untuk penyelarasan jadwal sosialisasi perawatan taman kota bersama pengelola wilayah.',
                'is_terbit' => false,
            ],
        ];

        foreach ($daftarArtikel as $artikel) {
            KontenEdukasi::updateOrCreate(
                ['slug' => $artikel['slug']],
                [
                    'id_penulis' => $admin->id_user,
                    'judul' => $artikel['judul'],
                    'kategori' => $artikel['kategori'],
                    'ringkasan' => $artikel['ringkasan'],
                    'isi' => $artikel['isi'],
                    'is_terbit' => $artikel['is_terbit'],
                    'diterbitkan_pada' => $artikel['is_terbit'] ? now()->subDays(2) : null,
                ]
            );
        }
    }
}
