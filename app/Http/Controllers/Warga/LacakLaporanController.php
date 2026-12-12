<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\LacakLaporanRequest;
use App\Models\Laporan;
use App\Models\StatusLaporan;

class LacakLaporanController extends Controller
{
    public function index(LacakLaporanRequest $request)
    {
        $tiket = $request->nomorTiket();
        $idLaporan = $request->idLaporanDariTiket();
        $sudahMencari = $tiket !== '';
        $laporan = null;

        if ($idLaporan !== null) {
            $kandidat = Laporan::query()
                ->with([
                    'kategori',
                    'wilayah.induk',
                    'fasilitas',
                    'status',
                    'prioritas',
                    'unit',
                    'petugas',
                    'fotoKerusakan',
                    'progresPenanganan' => fn ($query) => $query
                        ->with(['petugas', 'status', 'fotoBukti'])
                        ->orderBy('created_at')
                        ->orderBy('id_progres'),
                ])
                ->find($idLaporan);

            if ($kandidat !== null && strcasecmp($kandidat->nomor_tiket, $tiket) === 0) {
                $laporan = $kandidat;
            }
        }

        $tahapanStatus = StatusLaporan::query()
            ->whereIn('id_status', [
                StatusLaporan::MENUNGGU_VERIFIKASI,
                StatusLaporan::DIVERIFIKASI,
                StatusLaporan::DITUGASKAN,
                StatusLaporan::DIPROSES,
                StatusLaporan::SELESAI,
            ])
            ->orderBy('id_status')
            ->get();

        $pengguna = $request->user();
        $laporanTerbaruWarga = $pengguna?->isWarga()
            ? Laporan::query()
                ->milik($pengguna)
                ->with(['status', 'kategori'])
                ->orderByDesc('created_at')
                ->orderByDesc('id_laporan')
                ->limit(5)
                ->get()
            : collect();

        return view('warga.lacak.index', [
            'tiket' => $tiket,
            'sudahMencari' => $sudahMencari,
            'laporan' => $laporan,
            'tahapanStatus' => $tahapanStatus,
            'laporanTerbaruWarga' => $laporanTerbaruWarga,
        ]);
    }
}
