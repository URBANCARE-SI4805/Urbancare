<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\JadwalPenanganan;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $idPetugas = $request->user()->id_user;

        $jumlahPerStatus = Laporan::query()
            ->where('id_petugas', $idPetugas)
            ->whereIn('id_status', [
                StatusLaporan::DITUGASKAN,
                StatusLaporan::DIPROSES,
                StatusLaporan::SELESAI,
            ])
            ->selectRaw('id_status, COUNT(*) as total')
            ->groupBy('id_status')
            ->pluck('total', 'id_status');

        $kartuStatus = [
            [
                'id_status' => StatusLaporan::DITUGASKAN,
                'label' => 'Ditugaskan',
                'keterangan' => 'Belum ada progres, segera tindak lanjuti',
                'jumlah' => (int) ($jumlahPerStatus[StatusLaporan::DITUGASKAN] ?? 0),
                'warna_angka' => 'text-purple-700',
                'warna_garis' => 'border-t-purple-500',
            ],
            [
                'id_status' => StatusLaporan::DIPROSES,
                'label' => 'Diproses',
                'keterangan' => 'Sedang ditangani, siap diselesaikan',
                'jumlah' => (int) ($jumlahPerStatus[StatusLaporan::DIPROSES] ?? 0),
                'warna_angka' => 'text-amber-700',
                'warna_garis' => 'border-t-amber-500',
            ],
            [
                'id_status' => StatusLaporan::SELESAI,
                'label' => 'Selesai',
                'keterangan' => 'Penanganan tuntas, menunggu ulasan warga',
                'jumlah' => (int) ($jumlahPerStatus[StatusLaporan::SELESAI] ?? 0),
                'warna_angka' => 'text-green-700',
                'warna_garis' => 'border-t-green-500',
            ],
        ];

        $tugasAktif = Laporan::query()
            ->leftJoin('prioritas', 'laporan.id_prioritas', '=', 'prioritas.id_prioritas')
            ->select('laporan.*')
            ->with(['wilayah', 'prioritas', 'status'])
            ->where('laporan.id_petugas', $idPetugas)
            ->whereIn('laporan.id_status', [
                StatusLaporan::DITUGASKAN,
                StatusLaporan::DIPROSES,
            ])
            ->orderByRaw("CASE prioritas.nama_prioritas WHEN 'Tinggi' THEN 1 WHEN 'Sedang' THEN 2 WHEN 'Rendah' THEN 3 ELSE 4 END")
            ->orderBy('laporan.created_at')
            ->orderBy('laporan.id_laporan')
            ->limit(10)
            ->get();

        $baruSelesai = Laporan::query()
            ->with(['wilayah', 'ulasan'])
            ->where('id_petugas', $idPetugas)
            ->where('id_status', StatusLaporan::SELESAI)
            ->orderByDesc('updated_at')
            ->orderByDesc('id_laporan')
            ->limit(5)
            ->get();

        $jadwalTersedia = $this->jadwalPenangananTersedia();
        $jadwalTerdekat = collect();

        if ($jadwalTersedia) {
            $jadwalTerdekat = JadwalPenanganan::query()
                ->with('laporan')
                ->where('id_petugas', $idPetugas)
                ->where('status', '!=', JadwalPenanganan::STATUS_SELESAI)
                ->whereDate('tanggal_kunjungan', '>=', now()->toDateString())
                ->orderBy('tanggal_kunjungan')
                ->limit(5)
                ->get();
        }

        return view('petugas.dashboard', [
            'kartuStatus' => $kartuStatus,
            'tugasAktif' => $tugasAktif,
            'baruSelesai' => $baruSelesai,
            'jadwalTersedia' => $jadwalTersedia,
            'jadwalTerdekat' => $jadwalTerdekat,
        ]);
    }

    private function jadwalPenangananTersedia(): bool
    {
        return Schema::hasTable('jadwal_penanganan');
    }
}
