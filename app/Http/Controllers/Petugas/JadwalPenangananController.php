<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJadwalPenangananRequest;
use App\Http\Requests\UpdateJadwalPenangananRequest;
use App\Models\JadwalPenanganan;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JadwalPenangananController extends Controller
{
    public function index(Request $request): View
    {
        $idPetugas = $request->user()->id_user;
        $cari = trim((string) ($request->filled('cari') ? $request->query('cari') : $request->query('search', '')));
        $statusInput = trim((string) $request->query('status', ''));
        $status = in_array($statusInput, JadwalPenanganan::DAFTAR_STATUS, true) ? $statusInput : '';
        $tanggal = trim((string) $request->query('tanggal', ''));

        $daftarJadwal = JadwalPenanganan::query()
            ->with(['laporan.wilayah', 'laporan.prioritas', 'laporan.status', 'petugas'])
            ->where('id_petugas', $idPetugas)
            ->filter([
                'cari' => $cari,
                'status' => $status,
                'tanggal' => $tanggal,
            ])
            ->orderByDesc('tanggal_kunjungan')
            ->orderByDesc('id_jadwal')
            ->paginate(10)
            ->withQueryString();

        return view('petugas.jadwal.index', [
            'daftarJadwal' => $daftarJadwal,
            'daftarStatus' => JadwalPenanganan::DAFTAR_STATUS,
            'cari' => $cari,
            'status' => $status,
            'tanggal' => $tanggal,
        ]);
    }

    public function create(Request $request): View
    {
        $idPetugas = (int) $request->user()->id_user;

        $jadwal = new JadwalPenanganan([
            'id_laporan' => $request->query('laporan'),
            'tanggal_kunjungan' => now()->toDateString(),
            'status' => JadwalPenanganan::STATUS_TERJADWAL,
        ]);

        return view('petugas.jadwal.create', [
            'jadwal' => $jadwal,
            'daftarLaporan' => $this->daftarLaporanPetugas($idPetugas),
            'daftarStatus' => JadwalPenanganan::DAFTAR_STATUS,
        ]);
    }

    public function store(StoreJadwalPenangananRequest $request): RedirectResponse
    {
        JadwalPenanganan::create(array_merge(
            $request->validated(),
            ['id_petugas' => $request->user()->id_user],
        ));

        return redirect()->route('petugas.jadwal.index')
            ->with('sukses', 'Jadwal penanganan berhasil ditambahkan.');
    }

    public function show(Request $request, JadwalPenanganan $jadwal): View
    {
        $this->pastikanMilikPetugas($request, $jadwal);

        $jadwal->load([
            'laporan.kategori',
            'laporan.wilayah.induk',
            'laporan.fasilitas',
            'laporan.prioritas',
            'laporan.status',
            'petugas',
        ]);

        return view('petugas.jadwal.show', [
            'jadwal' => $jadwal,
        ]);
    }

    public function edit(Request $request, JadwalPenanganan $jadwal): View
    {
        $this->pastikanMilikPetugas($request, $jadwal);

        $idPetugas = (int) $request->user()->id_user;

        return view('petugas.jadwal.edit', [
            'jadwal' => $jadwal,
            'daftarLaporan' => $this->daftarLaporanPetugas($idPetugas, (int) $jadwal->id_laporan),
            'daftarStatus' => JadwalPenanganan::DAFTAR_STATUS,
        ]);
    }

    public function update(UpdateJadwalPenangananRequest $request, JadwalPenanganan $jadwal): RedirectResponse
    {
        $this->pastikanMilikPetugas($request, $jadwal);

        $jadwal->update($request->validated());

        return redirect()->route('petugas.jadwal.index')
            ->with('sukses', 'Jadwal penanganan berhasil diperbarui.');
    }

    public function destroy(Request $request, JadwalPenanganan $jadwal): RedirectResponse
    {
        $this->pastikanMilikPetugas($request, $jadwal);

        $jadwal->delete();

        return redirect()->route('petugas.jadwal.index')
            ->with('sukses', 'Jadwal penanganan berhasil dihapus.');
    }

    private function daftarLaporanPetugas(int $idPetugas, ?int $idLaporanSertakan = null)
    {
        return Laporan::query()
            ->with(['wilayah', 'prioritas', 'status'])
            ->select([
                'id_laporan',
                'id_wilayah',
                'id_prioritas',
                'id_status',
                'id_petugas',
                'judul',
                'alamat_lokasi',
                'created_at',
            ])
            ->where('id_petugas', $idPetugas)
            ->where(function ($query) use ($idLaporanSertakan) {
                $query->whereIn('id_status', [
                    StatusLaporan::DITUGASKAN,
                    StatusLaporan::DIPROSES,
                ]);

                if ($idLaporanSertakan !== null) {
                    $query->orWhere('id_laporan', $idLaporanSertakan);
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_laporan')
            ->get();
    }

    private function pastikanMilikPetugas(Request $request, JadwalPenanganan $jadwal): void
    {
        if ((int) $jadwal->id_petugas !== (int) $request->user()->id_user) {
            abort(403, 'Anda tidak memiliki akses ke jadwal penanganan ini.');
        }
    }
}
