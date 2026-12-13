<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Laporan;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Illuminate\Http\Request;

class RiwayatLaporanController extends Controller
{
    public function index(Request $request)
    {
        $daftarStatus = StatusLaporan::orderBy('id_status')->get();
        $daftarPeran = [
            User::ROLE_ADMIN => 'Admin',
            User::ROLE_PETUGAS => 'Petugas',
            User::ROLE_WARGA => 'Warga',
        ];

        $cari = trim((string) $request->query('cari', ''));
        $status = trim((string) $request->query('status', ''));
        $peran = trim((string) $request->query('peran', ''));
        $tanggalMulai = $this->validasiTanggal((string) $request->query('tanggal_mulai', ''));
        $tanggalSelesai = $this->validasiTanggal((string) $request->query('tanggal_selesai', ''));

        if ($status !== '' && ! $daftarStatus->contains('id_status', (int) $status)) {
            $status = '';
        }

        if ($peran !== '' && ! array_key_exists($peran, $daftarPeran)) {
            $peran = '';
        }

        $ringkasan = [
            'total' => RiwayatLaporan::count(),
            'hari_ini' => RiwayatLaporan::whereDate('created_at', today())->count(),
            'laporan_tercatat' => RiwayatLaporan::distinct('id_laporan')->count('id_laporan'),
            'status_selesai' => RiwayatLaporan::where('id_status', StatusLaporan::SELESAI)->count(),
        ];

        $daftarRiwayat = RiwayatLaporan::query()
            ->with(['laporan.kategori', 'laporan.wilayah', 'user', 'status'])
            ->when($status !== '', fn ($q) => $q->where('id_status', (int) $status))
            ->when($peran !== '', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $peran)))
            ->when($tanggalMulai !== '', fn ($q) => $q->whereDate('created_at', '>=', $tanggalMulai))
            ->when($tanggalSelesai !== '', fn ($q) => $q->whereDate('created_at', '<=', $tanggalSelesai))
            ->when($cari !== '', function ($q) use ($cari) {
                if (preg_match('/^URB-\d{4}-(\d+)$/i', $cari, $cocok)) {
                    $q->where('id_laporan', (int) $cocok[1]);
                } else {
                    $q->where(function ($sub) use ($cari) {
                        $sub->where('catatan', 'like', '%'.$cari.'%')
                            ->orWhereHas('laporan', fn ($l) => $l
                                ->where('judul', 'like', '%'.$cari.'%')
                                ->orWhere('alamat_lokasi', 'like', '%'.$cari.'%'))
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$cari.'%'));
                    });
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_riwayat')
            ->paginate(10)
            ->withQueryString();

        return view('admin.riwayat.index', [
            'daftarRiwayat' => $daftarRiwayat,
            'daftarStatus' => $daftarStatus,
            'daftarPeran' => $daftarPeran,
            'ringkasan' => $ringkasan,
            'cari' => $cari,
            'status' => $status,
            'peran' => $peran,
            'tanggalMulai' => $tanggalMulai,
            'tanggalSelesai' => $tanggalSelesai,
        ]);
    }

    public function show(Laporan $laporan)
    {
        $laporan->load([
            'pelapor',
            'petugas',
            'kategori',
            'wilayah.induk',
            'status',
            'prioritas',
            'unit',
            'riwayatLaporan' => fn ($q) => $q
                ->with(['user', 'status'])
                ->orderBy('created_at')
                ->orderBy('id_riwayat'),
        ]);

        return view('admin.riwayat.show', [
            'laporan' => $laporan,
        ]);
    }

    private function validasiTanggal(string $nilai): string
    {
        $nilai = trim($nilai);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) === 1 ? $nilai : '';
    }
}
