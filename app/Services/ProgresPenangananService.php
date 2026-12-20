<?php

namespace App\Services;

use App\Exceptions\TransisiStatusTidakValid;
use App\Models\JadwalPenanganan;
use App\Models\Lampiran;
use App\Models\Laporan;
use App\Models\ProgresPenanganan;
use App\Models\StatusLaporan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class ProgresPenangananService
{
    public function __construct(private readonly StatusLaporanService $statusService) {}

    /**
     * Mencatat pembaruan progres oleh petugas dan mengubah status Ditugaskan -> Diproses bila perlu.
     *
     * @param  array<int, UploadedFile>  $fotoBukti
     */
    public function simpanProgres(Laporan $laporan, User $petugas, string $catatan, array $fotoBukti = []): ProgresPenanganan
    {
        $this->pastikanPetugasTugas($laporan, $petugas);

        $statusSekarang = (int) $laporan->id_status;

        if (! in_array($statusSekarang, [StatusLaporan::DITUGASKAN, StatusLaporan::DIPROSES], true)) {
            throw TransisiStatusTidakValid::dari($statusSekarang, StatusLaporan::DIPROSES);
        }

        $tersimpan = [];

        try {
            return DB::transaction(function () use ($laporan, $petugas, $catatan, $fotoBukti, $statusSekarang, &$tersimpan) {
                if ($statusSekarang === StatusLaporan::DITUGASKAN) {
                    $this->statusService->mulaiProses($laporan, $petugas, $catatan);
                } else {
                    $this->statusService->catatProgresTambahan($laporan, $petugas, $catatan);
                }

                $progres = ProgresPenanganan::create([
                    'id_laporan' => $laporan->id_laporan,
                    'id_petugas' => $petugas->id_user,
                    'id_status' => StatusLaporan::DIPROSES,
                    'catatan' => $catatan,
                    'hasil_penanganan' => null,
                ]);

                $this->simpanFotoBukti($laporan, $progres, $fotoBukti, $tersimpan);

                return $progres->load('fotoBukti');
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($tersimpan);

            throw $e;
        }
    }

    /**
     * Menyelesaikan penanganan laporan dengan hasil akhir dan foto bukti penanganan.
     * Laporan yang masih Ditugaskan otomatis dicatat Diproses lebih dulu agar alur status tetap utuh,
     * lalu jadwal penanganan terkait yang belum selesai ikut ditandai Selesai.
     *
     * @param  array<int, UploadedFile>  $fotoBukti
     */
    public function selesaikan(
        Laporan $laporan,
        User $petugas,
        string $catatan,
        string $hasilPenanganan,
        array $fotoBukti = []
    ): ProgresPenanganan {
        $this->pastikanPetugasTugas($laporan, $petugas);

        $tersimpan = [];

        try {
            return DB::transaction(function () use ($laporan, $petugas, $catatan, $hasilPenanganan, $fotoBukti, &$tersimpan) {
                if ((int) $laporan->id_status === StatusLaporan::DITUGASKAN) {
                    $this->statusService->mulaiProses($laporan, $petugas, 'Penanganan dimulai dan langsung diselesaikan oleh petugas');
                }

                $this->statusService->selesaikan($laporan, $petugas, $catatan);

                JadwalPenanganan::query()
                    ->where('id_laporan', $laporan->id_laporan)
                    ->where('status', '!=', JadwalPenanganan::STATUS_SELESAI)
                    ->update(['status' => JadwalPenanganan::STATUS_SELESAI]);

                $progres = ProgresPenanganan::create([
                    'id_laporan' => $laporan->id_laporan,
                    'id_petugas' => $petugas->id_user,
                    'id_status' => StatusLaporan::SELESAI,
                    'catatan' => $catatan,
                    'hasil_penanganan' => $hasilPenanganan,
                ]);

                $this->simpanFotoBukti($laporan, $progres, $fotoBukti, $tersimpan);

                return $progres->load('fotoBukti');
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($tersimpan);

            throw $e;
        }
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

    /**
     * @param  array<int, UploadedFile>  $fotoBukti
     * @param  array<int, string>  $tersimpan
     */
    private function simpanFotoBukti(Laporan $laporan, ProgresPenanganan $progres, array $fotoBukti, array &$tersimpan): void
    {
        foreach ($fotoBukti as $foto) {
            $path = $foto->store('penanganan/'.$laporan->id_laporan, 'public');
            $tersimpan[] = $path;

            $progres->lampiran()->create([
                'id_laporan' => $laporan->id_laporan,
                'jenis' => Lampiran::JENIS_BUKTI,
                'file_path' => $path,
                'uploaded_at' => now(),
            ]);
        }
    }
}
