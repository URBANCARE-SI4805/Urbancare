<?php

namespace Database\Seeders;

use App\Models\Laporan;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Illuminate\Database\Seeder;

class RiwayatLaporanSeeder extends Seeder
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

        $daftarLaporan = Laporan::with(['pelapor', 'petugas'])->get();

        foreach ($daftarLaporan as $laporan) {
            $waktuAwal = ($laporan->created_at ?? now())->copy();

            $this->simpanRiwayat(
                $laporan,
                $laporan->id_pelapor,
                StatusLaporan::MENUNGGU_VERIFIKASI,
                'Laporan baru dibuat oleh warga dan menunggu verifikasi admin.',
                $waktuAwal
            );

            $statusSekarang = (int) $laporan->id_status;

            if ($statusSekarang === StatusLaporan::DITOLAK) {
                $this->simpanRiwayat(
                    $laporan,
                    $admin->id_user,
                    StatusLaporan::DITOLAK,
                    $laporan->alasan_penolakan ?: 'Laporan ditolak oleh admin saat verifikasi.',
                    $waktuAwal->copy()->addHours(4)
                );

                continue;
            }

            if ($statusSekarang >= StatusLaporan::DIVERIFIKASI) {
                $this->simpanRiwayat(
                    $laporan,
                    $admin->id_user,
                    StatusLaporan::DIVERIFIKASI,
                    'Laporan diverifikasi dan ditetapkan prioritas serta unit penanganannya.',
                    $waktuAwal->copy()->addHours(3)
                );
            }

            if ($statusSekarang >= StatusLaporan::DITUGASKAN) {
                $namaPetugas = $laporan->petugas?->name ?? 'Petugas Lapangan';
                $this->simpanRiwayat(
                    $laporan,
                    $admin->id_user,
                    StatusLaporan::DITUGASKAN,
                    "Ditugaskan kepada {$namaPetugas}.",
                    $waktuAwal->copy()->addHours(6)
                );
            }

            if ($statusSekarang >= StatusLaporan::DIPROSES && $laporan->id_petugas) {
                $this->simpanRiwayat(
                    $laporan,
                    $laporan->id_petugas,
                    StatusLaporan::DIPROSES,
                    'Petugas mulai melakukan pemeriksaan dan penanganan di lokasi.',
                    $waktuAwal->copy()->addDay()
                );
            }

            if ($statusSekarang === StatusLaporan::SELESAI && $laporan->id_petugas) {
                $this->simpanRiwayat(
                    $laporan,
                    $laporan->id_petugas,
                    StatusLaporan::SELESAI,
                    'Penanganan fasilitas telah selesai dengan unggahan foto bukti.',
                    $waktuAwal->copy()->addDays(2)
                );
            }
        }
    }

    private function simpanRiwayat(Laporan $laporan, int $idUser, int $idStatus, string $catatan, mixed $waktu): void
    {
        $riwayat = RiwayatLaporan::updateOrCreate(
            [
                'id_laporan' => $laporan->id_laporan,
                'id_status' => $idStatus,
            ],
            [
                'id_user' => $idUser,
                'catatan' => $catatan,
            ]
        );

        $riwayat->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->saveQuietly();
    }
}
