<?php

namespace Database\Seeders;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\StatusLaporan;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotifikasiSeeder extends Seeder
{
    /**
     * Membutuhkan UserSeeder, StatusLaporanSeeder, dan LaporanContohSeeder.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $admin = User::where('role', User::ROLE_ADMIN)->first();
        if ($admin === null) {
            return;
        }

        $laporanMenunggu = Laporan::where('id_status', StatusLaporan::MENUNGGU_VERIFIKASI)->first();
        $laporanDiverifikasi = Laporan::where('id_status', StatusLaporan::DIVERIFIKASI)->first();
        $laporanDitugaskan = Laporan::where('id_status', StatusLaporan::DITUGASKAN)->with('petugas')->first();
        $laporanDitolak = Laporan::where('id_status', StatusLaporan::DITOLAK)->first();

        if ($laporanMenunggu !== null) {
            Notifikasi::updateOrCreate(
                [
                    'id_user' => $admin->id_user,
                    'id_laporan' => $laporanMenunggu->id_laporan,
                    'tipe' => Notifikasi::TIPE_LAPORAN_BARU,
                ],
                [
                    'judul' => "Laporan Baru Masuk ({$laporanMenunggu->nomor_tiket})",
                    'pesan' => "Laporan \"{$laporanMenunggu->judul}\" menunggu verifikasi admin.",
                    'url_tujuan' => '/admin/verifikasi/'.$laporanMenunggu->id_laporan,
                    'is_dibaca' => false,
                    'dibaca_pada' => null,
                ]
            );
        }

        if ($laporanDiverifikasi !== null) {
            Notifikasi::updateOrCreate(
                [
                    'id_user' => $laporanDiverifikasi->id_pelapor,
                    'id_laporan' => $laporanDiverifikasi->id_laporan,
                    'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
                ],
                [
                    'judul' => "Laporan {$laporanDiverifikasi->nomor_tiket} Telah Diverifikasi",
                    'pesan' => "Laporan \"{$laporanDiverifikasi->judul}\" telah diverifikasi oleh admin dan segera ditindaklanjuti.",
                    'url_tujuan' => '/warga/laporan/'.$laporanDiverifikasi->id_laporan,
                    'is_dibaca' => true,
                    'dibaca_pada' => now()->subDay(),
                ]
            );
        }

        if ($laporanDitugaskan !== null) {
            if ($laporanDitugaskan->id_petugas) {
                Notifikasi::updateOrCreate(
                    [
                        'id_user' => $laporanDitugaskan->id_petugas,
                        'id_laporan' => $laporanDitugaskan->id_laporan,
                        'tipe' => Notifikasi::TIPE_PENUGASAN,
                    ],
                    [
                        'judul' => "Penugasan Laporan Baru ({$laporanDitugaskan->nomor_tiket})",
                        'pesan' => "Anda ditugaskan menangani laporan \"{$laporanDitugaskan->judul}\" di {$laporanDitugaskan->alamat_lokasi}.",
                        'url_tujuan' => '/petugas/tugas/'.$laporanDitugaskan->id_laporan,
                        'is_dibaca' => false,
                        'dibaca_pada' => null,
                    ]
                );
            }

            Notifikasi::updateOrCreate(
                [
                    'id_user' => $laporanDitugaskan->id_pelapor,
                    'id_laporan' => $laporanDitugaskan->id_laporan,
                    'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
                ],
                [
                    'judul' => "Petugas Ditugaskan pada Laporan {$laporanDitugaskan->nomor_tiket}",
                    'pesan' => "Laporan \"{$laporanDitugaskan->judul}\" telah ditugaskan kepada petugas ".($laporanDitugaskan->petugas?->name ?? 'Petugas Lapangan').'.',
                    'url_tujuan' => '/warga/laporan/'.$laporanDitugaskan->id_laporan,
                    'is_dibaca' => false,
                    'dibaca_pada' => null,
                ]
            );
        }

        if ($laporanDitolak !== null) {
            Notifikasi::updateOrCreate(
                [
                    'id_user' => $laporanDitolak->id_pelapor,
                    'id_laporan' => $laporanDitolak->id_laporan,
                    'tipe' => Notifikasi::TIPE_LAPORAN_DITOLAK,
                ],
                [
                    'judul' => "Laporan {$laporanDitolak->nomor_tiket} Ditolak",
                    'pesan' => "Laporan \"{$laporanDitolak->judul}\" tidak dapat diproses. Alasan: {$laporanDitolak->alasan_penolakan}",
                    'url_tujuan' => '/warga/laporan/'.$laporanDitolak->id_laporan,
                    'is_dibaca' => false,
                    'dibaca_pada' => null,
                ]
            );
        }
    }
}
