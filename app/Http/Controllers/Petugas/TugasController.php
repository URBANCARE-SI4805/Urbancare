<?php

namespace App\Http\Controllers\Petugas;

use App\Exceptions\TransisiStatusTidakValid;
use App\Http\Controllers\Controller;
use App\Http\Requests\SelesaikanPenangananRequest;
use App\Http\Requests\SimpanProgresPenangananRequest;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Services\ProgresPenangananService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TugasController extends Controller
{
    public function index(Request $request)
    {
        $idPetugas = $request->user()->id_user;
        $statusValid = [
            StatusLaporan::DITUGASKAN,
            StatusLaporan::DIPROSES,
            StatusLaporan::SELESAI,
        ];

        $cari = trim((string) $request->query('cari', ''));
        $statusDipilih = trim((string) $request->query('status', ''));
        if ($statusDipilih !== '' && ! in_array((int) $statusDipilih, $statusValid, true)) {
            $statusDipilih = '';
        }

        $jumlahPerStatus = Laporan::query()
            ->where('id_petugas', $idPetugas)
            ->whereIn('id_status', $statusValid)
            ->selectRaw('id_status, COUNT(*) as total')
            ->groupBy('id_status')
            ->pluck('total', 'id_status');

        $ringkasan = [
            'ditugaskan' => (int) ($jumlahPerStatus[StatusLaporan::DITUGASKAN] ?? 0),
            'diproses' => (int) ($jumlahPerStatus[StatusLaporan::DIPROSES] ?? 0),
            'selesai' => (int) ($jumlahPerStatus[StatusLaporan::SELESAI] ?? 0),
        ];

        $daftarStatus = StatusLaporan::query()
            ->whereIn('id_status', $statusValid)
            ->orderBy('id_status')
            ->get();

        $daftarTugas = Laporan::query()
            ->leftJoin('prioritas', 'laporan.id_prioritas', '=', 'prioritas.id_prioritas')
            ->select('laporan.*')
            ->with(['kategori', 'wilayah.induk', 'prioritas', 'status'])
            ->where('laporan.id_petugas', $idPetugas)
            ->whereIn('laporan.id_status', $statusValid)
            ->when($statusDipilih !== '', fn ($q) => $q->where('laporan.id_status', (int) $statusDipilih))
            ->when($cari !== '', function ($q) use ($cari) {
                if (preg_match('/^URB-\d{4}-(\d+)$/i', $cari, $cocok) === 1) {
                    $q->where('laporan.id_laporan', (int) $cocok[1]);
                } else {
                    $q->where(function ($sub) use ($cari) {
                        $sub->where('laporan.judul', 'like', '%'.$cari.'%')
                            ->orWhere('laporan.alamat_lokasi', 'like', '%'.$cari.'%');
                    });
                }
            })
            ->orderByRaw('CASE WHEN laporan.id_status = ? THEN 1 ELSE 0 END', [StatusLaporan::SELESAI])
            ->orderByRaw("CASE prioritas.nama_prioritas WHEN 'Tinggi' THEN 1 WHEN 'Sedang' THEN 2 WHEN 'Rendah' THEN 3 ELSE 4 END")
            ->orderByDesc('laporan.updated_at')
            ->orderByDesc('laporan.id_laporan')
            ->paginate(10)
            ->withQueryString();

        return view('petugas.tugas.index', [
            'daftarTugas' => $daftarTugas,
            'daftarStatus' => $daftarStatus,
            'ringkasan' => $ringkasan,
            'filter' => [
                'cari' => $cari,
                'status' => $statusDipilih,
            ],
        ]);
    }

    public function show(Request $request, Laporan $laporan)
    {
        $this->pastikanMilikPetugas($request, $laporan);

        $laporan->load([
            'pelapor',
            'kategori',
            'wilayah.induk',
            'fasilitas',
            'prioritas',
            'unit',
            'status',
            'fotoKerusakan',
            'fotoBukti',
            'ulasan',
            'progresPenanganan' => fn ($query) => $query
                ->with(['petugas', 'status', 'fotoBukti'])
                ->orderBy('created_at')
                ->orderBy('id_progres'),
        ]);

        $statusSekarang = (int) $laporan->id_status;

        return view('petugas.tugas.show', [
            'laporan' => $laporan,
            'bisaPerbaruiProgres' => in_array($statusSekarang, [
                StatusLaporan::DITUGASKAN,
                StatusLaporan::DIPROSES,
            ], true),
            'bisaSelesaikan' => in_array($statusSekarang, [
                StatusLaporan::DITUGASKAN,
                StatusLaporan::DIPROSES,
            ], true),
        ]);
    }

    public function simpanProgres(
        SimpanProgresPenangananRequest $request,
        Laporan $laporan,
        ProgresPenangananService $service
    ) {
        $this->pastikanMilikPetugas($request, $laporan);

        try {
            $service->simpanProgres(
                $laporan,
                $request->user(),
                $request->validated('catatan'),
                $request->file('foto', []),
            );
        } catch (TransisiStatusTidakValid|InvalidArgumentException $e) {
            return redirect()->route('petugas.tugas.show', $laporan)
                ->with('gagal', $e->getMessage());
        }

        return redirect()->route('petugas.tugas.show', $laporan)
            ->with('sukses', "Progres penanganan laporan {$laporan->nomor_tiket} berhasil disimpan.");
    }

    public function selesaikan(
        SelesaikanPenangananRequest $request,
        Laporan $laporan,
        ProgresPenangananService $service
    ) {
        $this->pastikanMilikPetugas($request, $laporan);

        try {
            $service->selesaikan(
                $laporan,
                $request->user(),
                $request->validated('catatan'),
                $request->validated('hasil_penanganan'),
                $request->file('foto', []),
            );
        } catch (TransisiStatusTidakValid|InvalidArgumentException $e) {
            return redirect()->route('petugas.tugas.show', $laporan)
                ->with('gagal', $e->getMessage());
        }

        return redirect()->route('petugas.tugas.show', $laporan)
            ->with('sukses', "Penanganan laporan {$laporan->nomor_tiket} berhasil diselesaikan.");
    }

    private function pastikanMilikPetugas(Request $request, Laporan $laporan): void
    {
        if ((int) $laporan->id_petugas !== (int) $request->user()->id_user) {
            abort(403, 'Anda tidak memiliki akses ke tugas ini.');
        }
    }
}
