<?php

namespace App\Services;

use App\Exceptions\TransisiStatusTidakValid;
use App\Models\Laporan;
use App\Models\Notifikasi;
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

    public function kirimNotifikasiLaporanBaru(Laporan $laporan): void
    {
        $pelapor = $laporan->relationLoaded('pelapor')
            ? $laporan->pelapor
            : User::find($laporan->id_pelapor);
        $namaPelapor = $pelapor?->name ?? 'Warga';
        $tiket = $laporan->nomor_tiket;
        $url = '/admin/verifikasi/'.$laporan->id_laporan;

        $daftarIdAdmin = User::query()
            ->where('role', User::ROLE_ADMIN)
            ->pluck('id_user');

        foreach ($daftarIdAdmin as $idAdmin) {
            Notifikasi::create([
                'id_user' => $idAdmin,
                'id_laporan' => $laporan->id_laporan,
                'judul' => "Laporan Baru Masuk ({$tiket})",
                'pesan' => "{$namaPelapor} mengirim laporan \"{$laporan->judul}\" yang menunggu verifikasi admin.",
                'tipe' => Notifikasi::TIPE_LAPORAN_BARU,
                'url_tujuan' => $url,
            ]);
        }
    }

    protected function kirimNotifikasi(Laporan $laporan, int $idStatus): void
    {
        $tiket = $laporan->nomor_tiket;
        $urlWarga = '/warga/laporan/'.$laporan->id_laporan;

        if ($idStatus === StatusLaporan::DIVERIFIKASI) {
            Notifikasi::create([
                'id_user' => $laporan->id_pelapor,
                'id_laporan' => $laporan->id_laporan,
                'judul' => "Laporan {$tiket} Telah Diverifikasi",
                'pesan' => "Laporan \"{$laporan->judul}\" telah diverifikasi oleh admin dan segera ditindaklanjuti.",
                'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
                'url_tujuan' => $urlWarga,
            ]);

            return;
        }

        if ($idStatus === StatusLaporan::DITOLAK) {
            $alasan = trim((string) $laporan->alasan_penolakan);
            $keteranganAlasan = $alasan !== '' ? " Alasan: {$alasan}" : '';

            Notifikasi::create([
                'id_user' => $laporan->id_pelapor,
                'id_laporan' => $laporan->id_laporan,
                'judul' => "Laporan {$tiket} Ditolak",
                'pesan' => "Laporan \"{$laporan->judul}\" tidak dapat diproses.{$keteranganAlasan}",
                'tipe' => Notifikasi::TIPE_LAPORAN_DITOLAK,
                'url_tujuan' => $urlWarga,
            ]);

            return;
        }

        if ($idStatus === StatusLaporan::DITUGASKAN) {
            $petugas = $laporan->id_petugas ? User::find($laporan->id_petugas) : null;
            $namaPetugas = $petugas?->name ?? 'Petugas Lapangan';

            if ($petugas !== null) {
                Notifikasi::create([
                    'id_user' => $petugas->id_user,
                    'id_laporan' => $laporan->id_laporan,
                    'judul' => "Penugasan Laporan Baru ({$tiket})",
                    'pesan' => "Anda ditugaskan menangani laporan \"{$laporan->judul}\" di {$laporan->alamat_lokasi}.",
                    'tipe' => Notifikasi::TIPE_PENUGASAN,
                    'url_tujuan' => '/petugas/tugas/'.$laporan->id_laporan,
                ]);
            }

            Notifikasi::create([
                'id_user' => $laporan->id_pelapor,
                'id_laporan' => $laporan->id_laporan,
                'judul' => "Petugas Ditugaskan pada Laporan {$tiket}",
                'pesan' => "Laporan \"{$laporan->judul}\" telah ditugaskan kepada petugas {$namaPetugas}.",
                'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
                'url_tujuan' => $urlWarga,
            ]);

            return;
        }

        if ($idStatus === StatusLaporan::DIPROSES) {
            Notifikasi::create([
                'id_user' => $laporan->id_pelapor,
                'id_laporan' => $laporan->id_laporan,
                'judul' => "Laporan {$tiket} Sedang Diproses",
                'pesan' => "Petugas sedang melakukan penanganan di lapangan untuk laporan \"{$laporan->judul}\".",
                'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
                'url_tujuan' => $urlWarga,
            ]);

            return;
        }

        if ($idStatus === StatusLaporan::SELESAI) {
            Notifikasi::create([
                'id_user' => $laporan->id_pelapor,
                'id_laporan' => $laporan->id_laporan,
                'judul' => "Penanganan Laporan {$tiket} Selesai",
                'pesan' => "Penanganan laporan \"{$laporan->judul}\" telah selesai. Silakan lihat bukti penanganan dan berikan ulasan.",
                'tipe' => Notifikasi::TIPE_LAPORAN_SELESAI,
                'url_tujuan' => $urlWarga,
            ]);
        }
    }
}
