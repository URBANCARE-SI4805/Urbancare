<?php

namespace App\Services;

use App\Exceptions\TransisiStatusTidakValid;
use App\Models\Laporan;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Satu-satunya tempat perubahan status laporan.
 *
 * Method transisi berikutnya ditambahkan oleh Rafli (`tugaskan`) dan Lutfi
 * (`mulaiProses`, `selesaikan`) dengan memanggil `ubahStatus()`.
 */
class StatusLaporanService
{
    public const TRANSISI = [
        StatusLaporan::MENUNGGU_VERIFIKASI => [StatusLaporan::DIVERIFIKASI, StatusLaporan::DITOLAK],
        StatusLaporan::DIVERIFIKASI => [StatusLaporan::DITUGASKAN],
        StatusLaporan::DITUGASKAN => [StatusLaporan::DIPROSES],
        StatusLaporan::DIPROSES => [StatusLaporan::SELESAI],
    ];

    public function bisaBerpindah(int $dari, int $ke): bool
    {
        return in_array($ke, self::TRANSISI[$dari] ?? [], true);
    }

    public function verifikasi(Laporan $laporan, User $admin, int $idKategori, int $idPrioritas, int $idUnit): Laporan
    {
        return $this->ubahStatus(
            $laporan,
            StatusLaporan::DIVERIFIKASI,
            $admin,
            'Laporan diverifikasi',
            [
                'id_kategori' => $idKategori,
                'id_prioritas' => $idPrioritas,
                'id_unit' => $idUnit,
            ],
        );
    }

    public function tolak(Laporan $laporan, User $admin, string $alasan): Laporan
    {
        return $this->ubahStatus(
            $laporan,
            StatusLaporan::DITOLAK,
            $admin,
            $alasan,
            ['alasan_penolakan' => $alasan],
        );
    }

    public function tugaskan(Laporan $laporan, User $admin, User $petugas): Laporan
    {
        if (! $petugas->isPetugas()) {
            throw new InvalidArgumentException('Pengguna yang dipilih bukan petugas.');
        }

        $statusSekarang = (int) $laporan->id_status;

        if ($statusSekarang === StatusLaporan::DIVERIFIKASI) {
            return $this->ubahStatus(
                $laporan,
                StatusLaporan::DITUGASKAN,
                $admin,
                "Ditugaskan kepada {$petugas->name}",
                ['id_petugas' => $petugas->id_user],
            );
        }

        if ($statusSekarang === StatusLaporan::DITUGASKAN) {
            if ((int) $laporan->id_petugas === (int) $petugas->id_user) {
                return $laporan;
            }

            DB::transaction(function () use ($laporan, $admin, $petugas) {
                $laporan->id_petugas = $petugas->id_user;
                $laporan->save();

                $this->catatRiwayat(
                    $laporan,
                    $admin,
                    StatusLaporan::DITUGASKAN,
                    "Petugas diganti menjadi {$petugas->name}",
                );
                $this->kirimNotifikasi($laporan, StatusLaporan::DITUGASKAN);
            });

            return $laporan->refresh();
        }

        throw TransisiStatusTidakValid::dari($statusSekarang, StatusLaporan::DITUGASKAN);
    }

    public function mulaiProses(Laporan $laporan, User $petugas, ?string $catatan = null): Laporan
    {
        $this->pastikanPetugasTugas($laporan, $petugas);

        return $this->ubahStatus(
            $laporan,
            StatusLaporan::DIPROSES,
            $petugas,
            $catatan ?: 'Penanganan dimulai oleh petugas',
        );
    }

    public function selesaikan(Laporan $laporan, User $petugas, ?string $catatan = null): Laporan
    {
        $this->pastikanPetugasTugas($laporan, $petugas);

        return $this->ubahStatus(
            $laporan,
            StatusLaporan::SELESAI,
            $petugas,
            $catatan ?: 'Penanganan selesai oleh petugas',
        );
    }

    private function pastikanPetugasTugas(Laporan $laporan, User $petugas): void
    {
        if (! $petugas->isPetugas()) {
            throw new InvalidArgumentException('Pengguna yang dipilih bukan petugas.');
        }

        if ((int) $laporan->id_petugas !== (int) $petugas->id_user) {
            throw new InvalidArgumentException('Laporan ini bukan tugas petugas yang bersangkutan.');
        }
    }

    protected function ubahStatus(Laporan $laporan, int $ke, User $oleh, ?string $catatan = null, array $data = []): Laporan
    {
        $dari = (int) $laporan->id_status;

        if (! $this->bisaBerpindah($dari, $ke)) {
            throw TransisiStatusTidakValid::dari($dari, $ke);
        }

        DB::transaction(function () use ($laporan, $ke, $oleh, $catatan, $data) {
            $laporan->fill($data);
            $laporan->id_status = $ke;
            $laporan->save();

            $this->catatRiwayat($laporan, $oleh, $ke, $catatan);
            $this->kirimNotifikasi($laporan, $ke);
        });

        return $laporan->refresh();
    }

    public function catatPembuatan(Laporan $laporan, User $pelapor, ?string $catatan = null): RiwayatLaporan
    {
        return RiwayatLaporan::create([
            'id_laporan' => $laporan->id_laporan,
            'id_user' => $pelapor->id_user,
            'id_status' => StatusLaporan::MENUNGGU_VERIFIKASI,
            'catatan' => $catatan ?: 'Laporan baru dibuat oleh warga dan menunggu verifikasi admin.',
        ]);
    }

    public function catatProgresTambahan(Laporan $laporan, User $petugas, string $catatan): RiwayatLaporan
    {
        $this->pastikanPetugasTugas($laporan, $petugas);

        return RiwayatLaporan::create([
            'id_laporan' => $laporan->id_laporan,
            'id_user' => $petugas->id_user,
            'id_status' => StatusLaporan::DIPROSES,
            'catatan' => $catatan,
        ]);
    }

    protected function catatRiwayat(Laporan $laporan, User $oleh, int $idStatus, ?string $catatan): void
    {
        RiwayatLaporan::create([
            'id_laporan' => $laporan->id_laporan,
            'id_user' => $oleh->id_user,
            'id_status' => $idStatus,
            'catatan' => $catatan,
        ]);
    }

    protected function kirimNotifikasi(Laporan $laporan, int $idStatus): void
    {
        // Diisi oleh Farhan (PBI-13, Sprint 3): kirim notifikasi ke warga/petugas.
    }
}
