<?php

namespace App\Http\Controllers\Warga;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePercakapanBantuanRequest;
use App\Http\Requests\StorePesanBantuanRequest;
use App\Http\Requests\UpdateStatusPercakapanRequest;
use App\Models\PercakapanBantuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PercakapanBantuanController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = $request->user();
        $cari = trim((string) $request->query('cari', ''));
        $status = trim((string) $request->query('status', ''));

        if ($status !== '' && ! in_array($status, PercakapanBantuan::DAFTAR_STATUS, true)) {
            $status = '';
        }

        $kueriDasar = PercakapanBantuan::query()->milikWarga($pengguna);
        $ringkasan = [
            'total' => (clone $kueriDasar)->count(),
            'terbuka' => (clone $kueriDasar)->where('status', PercakapanBantuan::STATUS_TERBUKA)->count(),
            'selesai' => (clone $kueriDasar)->where('status', PercakapanBantuan::STATUS_SELESAI)->count(),
            'diarsipkan' => (clone $kueriDasar)->where('status', PercakapanBantuan::STATUS_DIARSIPKAN)->count(),
        ];

        $daftarPercakapan = PercakapanBantuan::query()
            ->milikWarga($pengguna)
            ->with(['pesanTerakhir.pengirim'])
            ->withCount('pesan')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('subjek', 'like', '%'.$cari.'%')
                        ->orWhereHas('pesan', fn ($p) => $p->where('isi_pesan', 'like', '%'.$cari.'%'));
                });
            })
            ->orderByDesc('pesan_terakhir_pada')
            ->orderByDesc('id_percakapan')
            ->paginate(10)
            ->withQueryString();

        return view('warga.percakapan.index', [
            'daftarPercakapan' => $daftarPercakapan,
            'daftarStatus' => PercakapanBantuan::DAFTAR_STATUS,
            'ringkasan' => $ringkasan,
            'cari' => $cari,
            'status' => $status,
        ]);
    }

    public function create()
    {
        return view('warga.percakapan.create');
    }

    public function store(StorePercakapanBantuanRequest $request)
    {
        $data = $request->validated();
        $pengguna = $request->user();
        $sekarang = now();

        $percakapan = DB::transaction(function () use ($data, $pengguna, $sekarang) {
            $percakapan = PercakapanBantuan::create([
                'id_warga' => $pengguna->id_user,
                'subjek' => $data['subjek'],
                'status' => PercakapanBantuan::STATUS_TERBUKA,
                'pesan_terakhir_pada' => $sekarang,
            ]);

            $percakapan->pesan()->create([
                'id_pengirim' => $pengguna->id_user,
                'isi_pesan' => $data['isi_pesan'],
                'is_dibaca' => false,
            ]);

            return $percakapan;
        });

        return redirect()->route('warga.percakapan.show', $percakapan)
            ->with('sukses', 'Percakapan bantuan berhasil dimulai. Admin akan segera menanggapi pesan Anda.');
    }

    public function show(Request $request, PercakapanBantuan $percakapan)
    {
        $this->pastikanMilikWarga($request, $percakapan);

        $percakapan->pesan()
            ->where('id_pengirim', '!=', $request->user()->id_user)
            ->where('is_dibaca', false)
            ->update(['is_dibaca' => true]);

        $percakapan->load([
            'warga',
            'pesan' => fn ($q) => $q->with('pengirim')->orderBy('created_at')->orderBy('id_pesan'),
        ]);

        return view('warga.percakapan.show', [
            'percakapan' => $percakapan,
            'daftarStatus' => PercakapanBantuan::DAFTAR_STATUS,
        ]);
    }

    public function balas(StorePesanBantuanRequest $request, PercakapanBantuan $percakapan)
    {
        $this->pastikanMilikWarga($request, $percakapan);

        if (! $percakapan->bisaDibalas()) {
            return redirect()->route('warga.percakapan.show', $percakapan)
                ->with('gagal', 'Percakapan ini sudah ditutup atau diarsipkan sehingga tidak dapat dibalas.');
        }

        DB::transaction(function () use ($request, $percakapan) {
            $percakapan->pesan()->create([
                'id_pengirim' => $request->user()->id_user,
                'isi_pesan' => $request->validated('isi_pesan'),
                'is_dibaca' => false,
            ]);

            $percakapan->update(['pesan_terakhir_pada' => now()]);
        });

        return redirect()->route('warga.percakapan.show', $percakapan)
            ->with('sukses', 'Pesan balasan berhasil dikirim.');
    }

    public function ubahStatus(UpdateStatusPercakapanRequest $request, PercakapanBantuan $percakapan)
    {
        $this->pastikanMilikWarga($request, $percakapan);

        $statusBaru = $request->validated('status');
        $percakapan->update(['status' => $statusBaru]);

        return redirect()->route('warga.percakapan.show', $percakapan)
            ->with('sukses', "Status percakapan diperbarui menjadi {$statusBaru}.");
    }

    public function destroy(Request $request, PercakapanBantuan $percakapan)
    {
        $this->pastikanMilikWarga($request, $percakapan);

        $percakapan->delete();

        return redirect()->route('warga.percakapan.index')
            ->with('sukses', 'Percakapan bantuan berhasil dihapus.');
    }

    private function pastikanMilikWarga(Request $request, PercakapanBantuan $percakapan): void
    {
        abort_unless((int) $percakapan->id_warga === (int) $request->user()->id_user, 403);
    }
}
