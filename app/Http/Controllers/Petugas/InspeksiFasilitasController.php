<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInspeksiFasilitasRequest;
use App\Http\Requests\UpdateInspeksiFasilitasRequest;
use App\Models\FasilitasKota;
use App\Models\InspeksiFasilitas;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class InspeksiFasilitasController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) ($request->filled('cari') ? $request->query('cari') : $request->query('search', '')));
        $kondisiInput = trim((string) $request->query('kondisi', ''));
        $kondisi = in_array($kondisiInput, InspeksiFasilitas::DAFTAR_KONDISI, true) ? $kondisiInput : '';
        $idFasilitas = trim((string) $request->query('fasilitas', ''));

        $daftarInspeksi = InspeksiFasilitas::query()
            ->with(['fasilitas.wilayah', 'petugas'])
            ->where('id_petugas', $request->user()->id_user)
            ->filter([
                'cari' => $cari,
                'kondisi' => $kondisi,
                'fasilitas' => $idFasilitas,
            ])
            ->orderByDesc('tanggal_inspeksi')
            ->orderByDesc('id_inspeksi')
            ->paginate(10)
            ->withQueryString();

        $tugasAktifPerFasilitas = $this->tugasAktifPetugas(
            $request,
            $daftarInspeksi->getCollection()->pluck('id_fasilitas')->filter()->unique()->all(),
        )->groupBy('id_fasilitas');

        return view('petugas.inspeksi.index', [
            'daftarInspeksi' => $daftarInspeksi,
            'tugasAktifPerFasilitas' => $tugasAktifPerFasilitas,
            'daftarFasilitas' => $this->daftarFasilitas(),
            'daftarKondisi' => InspeksiFasilitas::DAFTAR_KONDISI,
            'cari' => $cari,
            'kondisi' => $kondisi,
            'idFasilitas' => $idFasilitas,
        ]);
    }

    public function create(Request $request): View
    {
        $inspeksi = new InspeksiFasilitas([
            'id_fasilitas' => $request->query('fasilitas'),
            'tanggal_inspeksi' => now()->toDateString(),
            'kondisi' => InspeksiFasilitas::KONDISI_BAIK,
        ]);

        return view('petugas.inspeksi.create', [
            'inspeksi' => $inspeksi,
            'daftarFasilitas' => $this->daftarFasilitas(),
            'daftarKondisi' => InspeksiFasilitas::DAFTAR_KONDISI,
        ]);
    }

    public function store(StoreInspeksiFasilitasRequest $request): RedirectResponse
    {
        InspeksiFasilitas::create(array_merge(
            $request->validated(),
            ['id_petugas' => $request->user()->id_user],
        ));

        return redirect()->route('petugas.inspeksi.index')
            ->with('sukses', 'Catatan inspeksi fasilitas berhasil ditambahkan.');
    }

    public function show(Request $request, InspeksiFasilitas $inspeksi): View
    {
        $inspeksi->load(['fasilitas.wilayah.induk', 'petugas']);

        return view('petugas.inspeksi.show', [
            'inspeksi' => $inspeksi,
            'tugasAktifFasilitas' => $this->tugasAktifPetugas($request, [$inspeksi->id_fasilitas]),
        ]);
    }

    /**
     * Laporan aktif (Ditugaskan/Diproses) milik petugas login pada fasilitas tertentu,
     * agar petugas dapat langsung menyelesaikan penanganan dari halaman inspeksi.
     *
     * @param  array<int, int|string|null>  $idFasilitas
     */
    private function tugasAktifPetugas(Request $request, array $idFasilitas): Collection
    {
        $idFasilitas = array_values(array_filter($idFasilitas));

        if ($idFasilitas === []) {
            return collect();
        }

        return Laporan::query()
            ->with('status')
            ->where('id_petugas', $request->user()->id_user)
            ->whereIn('id_fasilitas', $idFasilitas)
            ->whereIn('id_status', [StatusLaporan::DITUGASKAN, StatusLaporan::DIPROSES])
            ->orderBy('created_at')
            ->get();
    }

    public function edit(Request $request, InspeksiFasilitas $inspeksi): View
    {
        $this->pastikanMilikPetugas($request, $inspeksi);

        return view('petugas.inspeksi.edit', [
            'inspeksi' => $inspeksi,
            'daftarFasilitas' => $this->daftarFasilitas(),
            'daftarKondisi' => InspeksiFasilitas::DAFTAR_KONDISI,
        ]);
    }

    public function update(UpdateInspeksiFasilitasRequest $request, InspeksiFasilitas $inspeksi): RedirectResponse
    {
        $this->pastikanMilikPetugas($request, $inspeksi);

        $inspeksi->update($request->validated());

        return redirect()->route('petugas.inspeksi.index')
            ->with('sukses', 'Catatan inspeksi fasilitas berhasil diperbarui.');
    }

    public function destroy(Request $request, InspeksiFasilitas $inspeksi): RedirectResponse
    {
        $this->pastikanMilikPetugas($request, $inspeksi);

        $inspeksi->delete();

        return redirect()->route('petugas.inspeksi.index')
            ->with('sukses', 'Catatan inspeksi fasilitas berhasil dihapus.');
    }

    private function daftarFasilitas()
    {
        return FasilitasKota::query()
            ->with('wilayah')
            ->select(['id_fasilitas', 'id_wilayah', 'nama_fasilitas', 'jenis', 'alamat'])
            ->orderBy('nama_fasilitas')
            ->get();
    }

    private function pastikanMilikPetugas(Request $request, InspeksiFasilitas $inspeksi): void
    {
        if ((int) $inspeksi->id_petugas !== (int) $request->user()->id_user) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah catatan inspeksi petugas lain.');
        }
    }
}
