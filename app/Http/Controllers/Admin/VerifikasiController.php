<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\TransisiStatusTidakValid;
use App\Http\Controllers\Controller;
use App\Http\Requests\TerimaLaporanRequest;
use App\Http\Requests\TolakLaporanRequest;
use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\Prioritas;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\UnitPenanganan;
use App\Models\Wilayah;
use App\Services\StatusLaporanService;
use Illuminate\Http\Request;

class VerifikasiController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $idKategori = trim((string) $request->query('kategori', ''));
        $idKecamatan = trim((string) $request->query('kecamatan', ''));

        $daftarLaporan = Laporan::query()
            ->with(['kategori', 'wilayah.induk', 'pelapor'])
            ->where('id_status', StatusLaporan::MENUNGGU_VERIFIKASI)
            ->when($cari !== '', function ($q) use ($cari) {
                if (preg_match('/^URB-\d{4}-(\d{4})$/i', $cari, $cocok)) {
                    $q->where('id_laporan', (int) $cocok[1]);
                } else {
                    $q->where('judul', 'like', '%'.$cari.'%');
                }
            })
            ->when($idKategori !== '', fn ($q) => $q->where('id_kategori', $idKategori))
            ->when($idKecamatan !== '', fn ($q) => $q->whereHas(
                'wilayah', fn ($w) => $w->where('id_induk', $idKecamatan)
            ))
            ->orderBy('created_at')
            ->orderBy('id_laporan')
            ->paginate(10)
            ->withQueryString();

        return view('admin.verifikasi.index', [
            'daftarLaporan' => $daftarLaporan,
            'daftarKategori' => KategoriMasalah::orderBy('nama_kategori')->get(),
            'daftarKecamatan' => Wilayah::kecamatan()->orderBy('nama_wilayah')->get(),
            'cari' => $cari,
            'idKategori' => $idKategori,
            'idKecamatan' => $idKecamatan,
        ]);
    }

    public function show(Laporan $laporan)
    {
        $laporan->load(['pelapor', 'kategori', 'wilayah.induk', 'fasilitas', 'status', 'fotoKerusakan']);

        $riwayatStatus = RiwayatLaporan::query()
            ->with(['status', 'user'])
            ->where('id_laporan', $laporan->id_laporan)
            ->orderByDesc('created_at')
            ->get();

        $laporanPelaporLain = Laporan::query()
            ->with('status')
            ->where('id_pelapor', $laporan->id_pelapor)
            ->where('id_laporan', '!=', $laporan->id_laporan)
            ->latest('created_at')
            ->limit(5)
            ->get();

        $laporanSerupaWilayah = Laporan::query()
            ->with(['status', 'kategori'])
            ->where('id_wilayah', $laporan->id_wilayah)
            ->where('id_laporan', '!=', $laporan->id_laporan)
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('admin.verifikasi.show', [
            'laporan' => $laporan,
            'menunggu' => (int) $laporan->id_status === StatusLaporan::MENUNGGU_VERIFIKASI,
            'daftarKategori' => KategoriMasalah::orderBy('nama_kategori')->get(),
            'daftarPrioritas' => Prioritas::orderBy('id_prioritas')->get(),
            'daftarUnit' => UnitPenanganan::orderBy('nama_unit')->get(),
            'riwayatStatus' => $riwayatStatus,
            'laporanPelaporLain' => $laporanPelaporLain,
            'laporanSerupaWilayah' => $laporanSerupaWilayah,
        ]);
    }

    public function terima(TerimaLaporanRequest $request, Laporan $laporan, StatusLaporanService $service)
    {
        try {
            $service->verifikasi(
                $laporan,
                $request->user(),
                (int) $request->validated('id_kategori'),
                (int) $request->validated('id_prioritas'),
                (int) $request->validated('id_unit'),
            );
        } catch (TransisiStatusTidakValid $e) {
            return redirect()->route('admin.verifikasi.show', $laporan)
                ->with('gagal', $e->getMessage());
        }

        return redirect()->route('admin.verifikasi.index')
            ->with('sukses', "Laporan {$laporan->nomor_tiket} berhasil diverifikasi.");
    }

    public function tolak(TolakLaporanRequest $request, Laporan $laporan, StatusLaporanService $service)
    {
        try {
            $service->tolak($laporan, $request->user(), $request->validated('alasan_penolakan'));
        } catch (TransisiStatusTidakValid $e) {
            return redirect()->route('admin.verifikasi.show', $laporan)
                ->with('gagal', $e->getMessage());
        }

        return redirect()->route('admin.verifikasi.index')
            ->with('sukses', "Laporan {$laporan->nomor_tiket} ditolak.");
    }
}
