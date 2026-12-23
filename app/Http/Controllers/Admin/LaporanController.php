<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KategoriMasalah;
use App\Models\Laporan;
use App\Models\StatusLaporan;
use App\Models\Wilayah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public const HEADER_CSV = [
        'Nomor Tiket',
        'Tanggal Lapor',
        'Judul Laporan',
        'Kategori',
        'Kecamatan',
        'Kelurahan',
        'Alamat Lokasi',
        'Pelapor',
        'Prioritas',
        'Unit Penanganan',
        'Petugas',
        'Status',
        'Keterangan / Alasan Penolakan',
    ];

    public function index(Request $request)
    {
        $daftarStatus = StatusLaporan::orderBy('id_status')->get();
        $daftarKategori = KategoriMasalah::orderBy('nama_kategori')->get();
        $daftarKecamatan = Wilayah::kecamatan()->orderBy('nama_wilayah')->get();
        $daftarKelurahan = Wilayah::query()->kelurahan()->with('induk')->orderBy('nama_wilayah')->get();

        $filter = $this->ambilFilter($request, $daftarStatus, $daftarKategori, $daftarKecamatan, $daftarKelurahan);

        $kueriDasar = $this->terapkanFilter(Laporan::query(), $filter);

        $ringkasan = [
            'total' => (clone $kueriDasar)->count(),
            'menunggu' => (clone $kueriDasar)->where('id_status', StatusLaporan::MENUNGGU_VERIFIKASI)->count(),
            'berjalan' => (clone $kueriDasar)->whereIn('id_status', [
                StatusLaporan::DIVERIFIKASI,
                StatusLaporan::DITUGASKAN,
                StatusLaporan::DIPROSES,
            ])->count(),
            'selesai' => (clone $kueriDasar)->where('id_status', StatusLaporan::SELESAI)->count(),
            'ditolak' => (clone $kueriDasar)->where('id_status', StatusLaporan::DITOLAK)->count(),
        ];

        $daftarLaporan = (clone $kueriDasar)
            ->with(['pelapor', 'petugas', 'kategori', 'wilayah.induk', 'status', 'prioritas', 'unit'])
            ->orderByDesc('created_at')
            ->orderByDesc('id_laporan')
            ->paginate(10)
            ->withQueryString();

        return view('admin.laporan.index', [
            'daftarLaporan' => $daftarLaporan,
            'daftarStatus' => $daftarStatus,
            'daftarKategori' => $daftarKategori,
            'daftarKecamatan' => $daftarKecamatan,
            'daftarKelurahan' => $daftarKelurahan,
            'filter' => $filter,
            'ringkasan' => $ringkasan,
        ]);
    }

    public function show(Laporan $laporan)
    {
        $laporan->load([
            'pelapor',
            'petugas',
            'kategori',
            'wilayah.induk',
            'fasilitas',
            'status',
            'prioritas',
            'unit',
            'fotoKerusakan',
            'progresPenanganan' => fn ($q) => $q->with(['petugas', 'status', 'fotoBukti'])->orderBy('created_at')->orderBy('id_progres'),
            'riwayatLaporan' => fn ($q) => $q->with(['user', 'status'])->orderBy('created_at')->orderBy('id_riwayat'),
        ]);

        return view('admin.laporan.show', [
            'laporan' => $laporan,
        ]);
    }

    public function ekspor(Request $request): StreamedResponse
    {
        $daftarStatus = StatusLaporan::orderBy('id_status')->get();
        $daftarKategori = KategoriMasalah::orderBy('nama_kategori')->get();
        $daftarKecamatan = Wilayah::kecamatan()->orderBy('nama_wilayah')->get();
        $daftarKelurahan = Wilayah::query()->kelurahan()->orderBy('nama_wilayah')->get();

        $filter = $this->ambilFilter($request, $daftarStatus, $daftarKategori, $daftarKecamatan, $daftarKelurahan);

        $daftarLaporan = $this->terapkanFilter(Laporan::query(), $filter)
            ->with(['pelapor', 'petugas', 'kategori', 'wilayah.induk', 'status', 'prioritas', 'unit'])
            ->orderByDesc('created_at')
            ->orderByDesc('id_laporan')
            ->get();

        $namaBerkas = 'rekap-laporan-urbancare-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($daftarLaporan) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // BOM UTF-8 agar karakter Bahasa Indonesia terbaca rapi saat dibuka di Microsoft Excel.
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::HEADER_CSV);

            foreach ($daftarLaporan as $laporan) {
                fputcsv($handle, self::formatBarisCsv($laporan));
            }

            fclose($handle);
        }, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Memformat satu entitas Laporan menjadi baris array untuk ekspor CSV.
     *
     * @return array<int, string>
     */
    public static function formatBarisCsv(Laporan $laporan): array
    {
        return array_map(self::amankanSelCsv(...), [
            $laporan->nomor_tiket,
            $laporan->created_at?->format('Y-m-d H:i') ?? '-',
            $laporan->judul,
            $laporan->kategori?->nama_kategori ?? '-',
            $laporan->wilayah?->induk?->nama_wilayah ?? '-',
            $laporan->wilayah?->nama_wilayah ?? '-',
            $laporan->alamat_lokasi,
            $laporan->pelapor?->name ?? '-',
            $laporan->prioritas?->nama_prioritas ?? '-',
            $laporan->unit?->nama_unit ?? '-',
            $laporan->petugas?->name ?? '-',
            $laporan->status?->nama_status ?? '-',
            $laporan->alasan_penolakan ?? '-',
        ]);
    }

    /**
     * Mencegah isian pengguna dijalankan sebagai rumus saat CSV dibuka di aplikasi spreadsheet.
     */
    private static function amankanSelCsv(string $nilai): string
    {
        return $nilai !== '-' && preg_match('/^\s*[=+\-@\t\r]/', $nilai) === 1 ? "'".$nilai : $nilai;
    }

    private function ambilFilter(
        Request $request,
        mixed $daftarStatus,
        mixed $daftarKategori,
        mixed $daftarKecamatan,
        mixed $daftarKelurahan
    ): array {
        $cari = trim((string) $request->query('cari', ''));
        $status = trim((string) $request->query('status', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $kecamatan = trim((string) $request->query('kecamatan', ''));
        $kelurahan = trim((string) $request->query('kelurahan', ''));
        $tanggalMulai = $this->validasiTanggal((string) $request->query('tanggal_mulai', ''));
        $tanggalSelesai = $this->validasiTanggal((string) $request->query('tanggal_selesai', ''));

        if ($status !== '' && ! $daftarStatus->contains('id_status', (int) $status)) {
            $status = '';
        }

        if ($kategori !== '' && ! $daftarKategori->contains('id_kategori', (int) $kategori)) {
            $kategori = '';
        }

        if ($kecamatan !== '' && ! $daftarKecamatan->contains('id_wilayah', (int) $kecamatan)) {
            $kecamatan = '';
        }

        if ($kelurahan !== '' && ! $daftarKelurahan->contains('id_wilayah', (int) $kelurahan)) {
            $kelurahan = '';
        }

        return [
            'cari' => $cari,
            'status' => $status,
            'kategori' => $kategori,
            'kecamatan' => $kecamatan,
            'kelurahan' => $kelurahan,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ];
    }

    private function terapkanFilter(Builder $query, array $filter): Builder
    {
        return $query
            ->when($filter['status'] !== '', fn ($q) => $q->where('id_status', (int) $filter['status']))
            ->when($filter['kategori'] !== '', fn ($q) => $q->where('id_kategori', (int) $filter['kategori']))
            ->when($filter['kelurahan'] !== '', fn ($q) => $q->where('id_wilayah', (int) $filter['kelurahan']))
            ->when($filter['kecamatan'] !== '', fn ($q) => $q->whereHas('wilayah', fn ($w) => $w->where('id_induk', (int) $filter['kecamatan'])))
            ->when($filter['tanggal_mulai'] !== '', fn ($q) => $q->whereDate('created_at', '>=', $filter['tanggal_mulai']))
            ->when($filter['tanggal_selesai'] !== '', fn ($q) => $q->whereDate('created_at', '<=', $filter['tanggal_selesai']))
            ->when($filter['cari'] !== '', function ($q) use ($filter) {
                $cari = $filter['cari'];

                if (preg_match('/^URB-\d{4}-(\d+)$/i', $cari, $cocok) === 1) {
                    $q->where('id_laporan', (int) $cocok[1]);
                } else {
                    $q->where(function ($sub) use ($cari) {
                        $sub->where('judul', 'like', '%'.$cari.'%')
                            ->orWhere('alamat_lokasi', 'like', '%'.$cari.'%')
                            ->orWhereHas('pelapor', fn ($p) => $p->where('name', 'like', '%'.$cari.'%'))
                            ->orWhereHas('petugas', fn ($p) => $p->where('name', 'like', '%'.$cari.'%'));
                    });
                }
            });
    }

    private function validasiTanggal(string $nilai): string
    {
        $nilai = trim($nilai);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) === 1 ? $nilai : '';
    }
}
