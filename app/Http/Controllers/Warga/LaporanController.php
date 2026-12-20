<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLaporanRequest;
use App\Http\Requests\UpdateLaporanRequest;
use App\Models\FasilitasKota;
use App\Models\KategoriMasalah;
use App\Models\Lampiran;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\Wilayah;
use App\Services\StatusLaporanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $daftarStatus = StatusLaporan::orderBy('id_status')->get();
        $status = trim((string) $request->query('status', ''));
        $cari = trim((string) $request->query('cari', ''));

        if ($status !== '' && ! $daftarStatus->contains('id_status', (int) $status)) {
            $status = '';
        }

        $daftarLaporan = Laporan::query()
            ->milik($request->user())
            ->with(['kategori', 'wilayah', 'status', 'ulasan'])
            ->withCount('progresPenanganan')
            ->when($status !== '', fn ($q) => $q->where('id_status', (int) $status))
            ->when($cari !== '', function ($q) use ($cari) {
                if (preg_match('/^URB-\d{4}-(\d+)$/i', $cari, $cocok)) {
                    $q->where('id_laporan', (int) $cocok[1]);
                } else {
                    $q->where(function ($sub) use ($cari) {
                        $sub->where('judul', 'like', '%'.$cari.'%')
                            ->orWhere('alamat_lokasi', 'like', '%'.$cari.'%');
                    });
                }
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_laporan')
            ->paginate(10)
            ->withQueryString();

        return view('warga.laporan.index', [
            'daftarLaporan' => $daftarLaporan,
            'daftarStatus' => $daftarStatus,
            'status' => $status,
            'cari' => $cari,
        ]);
    }

    public function show(Request $request, Laporan $laporan)
    {
        abort_unless((int) $laporan->id_pelapor === (int) $request->user()->id_user, 403);

        $laporan->load([
            'kategori',
            'wilayah.induk',
            'fasilitas',
            'status',
            'prioritas',
            'unit',
            'petugas',
            'fotoKerusakan',
            'ulasan',
            'progresPenanganan' => fn ($query) => $query
                ->with(['petugas', 'status', 'fotoBukti'])
                ->orderBy('created_at')
                ->orderBy('id_progres'),
        ]);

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

        return view('warga.laporan.show', [
            'laporan' => $laporan,
            'tahapanStatus' => $tahapanStatus,
        ]);
    }

    public function create()
    {
        return view('warga.laporan.create', $this->dataForm(new Laporan));
    }

    public function store(StoreLaporanRequest $request, StatusLaporanService $statusService)
    {
        $pengguna = $request->user();
        $tersimpan = [];

        try {
            $laporan = DB::transaction(function () use ($request, $pengguna, $statusService, &$tersimpan) {
                $laporan = Laporan::create([
                    ...$request->safe()->only([
                        'id_kategori',
                        'id_wilayah',
                        'id_fasilitas',
                        'judul',
                        'deskripsi',
                        'alamat_lokasi',
                        'latitude',
                        'longitude',
                    ]),
                    'id_pelapor' => $pengguna->id_user,
                    'id_status' => StatusLaporan::MENUNGGU_VERIFIKASI,
                ]);

                foreach ($request->file('foto', []) as $foto) {
                    $path = $foto->store('laporan/'.$laporan->id_laporan, 'public');
                    $tersimpan[] = $path;

                    $laporan->lampiran()->create([
                        'jenis' => Lampiran::JENIS_KERUSAKAN,
                        'file_path' => $path,
                        'uploaded_at' => now(),
                    ]);
                }

                $statusService->catatPembuatan($laporan, $pengguna);
                $statusService->kirimNotifikasiLaporanBaru($laporan);

                return $laporan;
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($tersimpan);

            throw $e;
        }

        return redirect()->route('warga.laporan.index')
            ->with('sukses', 'Laporan '.$laporan->nomor_tiket.' berhasil dikirim dan menunggu verifikasi admin.');
    }

    public function edit(Request $request, Laporan $laporan)
    {
        if ($penolakan = $this->tolak($request, $laporan)) {
            return $penolakan;
        }

        return view('warga.laporan.edit', $this->dataForm($laporan->load('wilayah')));
    }

    public function update(UpdateLaporanRequest $request, Laporan $laporan)
    {
        $baru = [];
        $pathDihapus = [];

        try {
            DB::transaction(function () use ($request, $laporan, &$baru, &$pathDihapus) {
                $laporan->update($request->safe()->only([
                    'id_kategori',
                    'id_wilayah',
                    'id_fasilitas',
                    'judul',
                    'deskripsi',
                    'alamat_lokasi',
                    'latitude',
                    'longitude',
                ]));

                $idDihapus = array_map('intval', (array) $request->input('hapus_foto', []));

                if ($idDihapus !== []) {
                    $fotoDihapus = $laporan->fotoKerusakan()->whereIn('id_lampiran', $idDihapus)->get();
                    $pathDihapus = $fotoDihapus->pluck('file_path')->all();
                    $laporan->fotoKerusakan()->whereIn('id_lampiran', $fotoDihapus->pluck('id_lampiran'))->delete();
                }

                foreach ($request->file('foto', []) ?? [] as $foto) {
                    $path = $foto->store('laporan/'.$laporan->id_laporan, 'public');
                    $baru[] = $path;

                    $laporan->lampiran()->create([
                        'jenis' => Lampiran::JENIS_KERUSAKAN,
                        'file_path' => $path,
                        'uploaded_at' => now(),
                    ]);
                }
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($baru);

            throw $e;
        }

        // File lama baru dihapus dari disk setelah database berhasil diperbarui.
        Storage::disk('public')->delete($pathDihapus);

        return redirect()->route('warga.laporan.index')
            ->with('sukses', 'Laporan '.$laporan->nomor_tiket.' berhasil diperbarui.');
    }

    public function destroy(Request $request, Laporan $laporan)
    {
        if ($penolakan = $this->tolak($request, $laporan)) {
            return $penolakan;
        }

        $nomorTiket = $laporan->nomor_tiket;
        $idLaporan = $laporan->id_laporan;

        // Lampiran ikut terhapus lewat cascade.
        DB::transaction(fn () => $laporan->delete());

        Storage::disk('public')->deleteDirectory('laporan/'.$idLaporan);

        return redirect()->route('warga.laporan.index')
            ->with('sukses', 'Laporan '.$nomorTiket.' berhasil dihapus.');
    }

    /**
     * 403 jika bukan pemilik; redirect dengan pesan jika laporan sudah diproses admin.
     */
    private function tolak(Request $request, Laporan $laporan)
    {
        abort_unless((int) $laporan->id_pelapor === (int) $request->user()->id_user, 403);

        if (! $laporan->bisaDiubahWarga()) {
            return redirect()->route('warga.laporan.index')
                ->with('gagal', Laporan::PESAN_TIDAK_BISA_DIUBAH);
        }

        return null;
    }

    private function dataForm(Laporan $laporan): array
    {
        return [
            'laporan' => $laporan,
            'fotoLama' => $laporan->exists ? $laporan->fotoKerusakan()->get() : collect(),
            'daftarKecamatan' => Wilayah::kecamatan()->orderBy('nama_wilayah')->get(),
            'daftarKategori' => KategoriMasalah::orderBy('nama_kategori')->get(),
            'daftarFasilitas' => FasilitasKota::orderBy('nama_fasilitas')->get(['id_fasilitas', 'id_wilayah', 'nama_fasilitas']),
        ];
    }
}
