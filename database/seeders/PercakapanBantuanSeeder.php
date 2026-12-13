<?php

namespace Database\Seeders;

use App\Models\PercakapanBantuan;
use App\Models\PesanBantuan;
use App\Models\User;
use Illuminate\Database\Seeder;

class PercakapanBantuanSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $admin = User::where('role', User::ROLE_ADMIN)->first();
        $warga1 = User::where('email', 'warga@urbancare.test')->first();
        $warga2 = User::where('email', 'warga2@urbancare.test')->first();

        if ($admin === null || $warga1 === null) {
            return;
        }

        $percakapan1 = PercakapanBantuan::updateOrCreate(
            ['id_warga' => $warga1->id_user, 'subjek' => 'Cara melacak status laporan jalan berlubang'],
            [
                'status' => PercakapanBantuan::STATUS_TERBUKA,
                'pesan_terakhir_pada' => now()->subHours(2),
            ]
        );

        PesanBantuan::updateOrCreate(
            [
                'id_percakapan' => $percakapan1->id_percakapan,
                'id_pengirim' => $warga1->id_user,
                'isi_pesan' => 'Halo admin, apakah saya bisa melihat jadwal kedatangan petugas untuk laporan saya?',
            ],
            ['is_dibaca' => true]
        );

        PesanBantuan::updateOrCreate(
            [
                'id_percakapan' => $percakapan1->id_percakapan,
                'id_pengirim' => $admin->id_user,
                'isi_pesan' => 'Halo Pak Budi, silakan buka menu Laporan Saya lalu klik Detail pada tiket laporan Anda untuk memantau status dan progres petugas.',
            ],
            ['is_dibaca' => false]
        );

        if ($warga2 !== null) {
            $percakapan2 = PercakapanBantuan::updateOrCreate(
                ['id_warga' => $warga2->id_user, 'subjek' => 'Kendala ukuran foto saat membuat laporan'],
                [
                    'status' => PercakapanBantuan::STATUS_SELESAI,
                    'pesan_terakhir_pada' => now()->subDay(),
                ]
            );

            PesanBantuan::updateOrCreate(
                [
                    'id_percakapan' => $percakapan2->id_percakapan,
                    'id_pengirim' => $warga2->id_user,
                    'isi_pesan' => 'Admin, berapa batas maksimal ukuran foto yang bisa diunggah saat melapor?',
                ],
                ['is_dibaca' => true]
            );

            PesanBantuan::updateOrCreate(
                [
                    'id_percakapan' => $percakapan2->id_percakapan,
                    'id_pengirim' => $admin->id_user,
                    'isi_pesan' => 'Maksimal 3 foto per laporan dengan ukuran masing-masing hingga 2 MB dalam format JPG, JPEG, atau PNG.',
                ],
                ['is_dibaca' => true]
            );
        }
    }
}
