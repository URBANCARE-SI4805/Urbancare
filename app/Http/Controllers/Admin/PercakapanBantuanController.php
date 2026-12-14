<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePesanBantuanRequest;
use App\Http\Requests\UpdateStatusPercakapanRequest;
use App\Models\PercakapanBantuan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PercakapanBantuanController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $status = trim((string) $request->query('status', ''));

        if ($status !== '' && ! in_array($status, PercakapanBantuan::DAFTAR_STATUS, true)) {
            $status = '';
        }

        $ringkasan = [
            'total' => PercakapanBantuan::count(),
            'terbuka' => PercakapanBantuan::where('status', PercakapanBantuan::STATUS_TERBUKA)->count(),
            'selesai' => PercakapanBantuan::where('status', PercakapanBantuan::STATUS_SELESAI)->count(),
            'diarsipkan' => PercakapanBantuan::where('status', PercakapanBantuan::STATUS_DIARSIPKAN)->count(),
        ];

        $daftarPercakapan = PercakapanBantuan::query()
            ->with(['warga', 'pesanTerakhir.pengirim'])
            ->withCount('pesan')
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('subjek', 'like', '%'.$cari.'%')
                        ->orWhereHas('warga', fn ($w) => $w->where('name', 'like', '%'.$cari.'%'))
                        ->orWhereHas('pesan', fn ($p) => $p->where('isi_pesan', 'like', '%'.$cari.'%'));
                });
            })
            ->orderByDesc('pesan_terakhir_pada')
            ->orderByDesc('id_percakapan')
            ->paginate(10)
            ->withQueryString();

        return view('admin.percakapan.index', [
            'daftarPercakapan' => $daftarPercakapan,
            'daftarStatus' => PercakapanBantuan::DAFTAR_STATUS,
            'ringkasan' => $ringkasan,
            'cari' => $cari,
            'status' => $status,
        ]);
    }

    public function show(Request $request, PercakapanBantuan $percakapan)
    {
        $percakapan->pesan()
            ->where('id_pengirim', '!=', $request->user()->id_user)
            ->where('is_dibaca', false)
            ->update(['is_dibaca' => true]);

        $percakapan->load([
            'warga',
            'pesan' => fn ($q) => $q->with('pengirim')->orderBy('created_at')->orderBy('id_pesan'),
        ]);

        return view('admin.percakapan.show', [
            'percakapan' => $percakapan,
            'daftarStatus' => PercakapanBantuan::DAFTAR_STATUS,
        ]);
    }

    public function balas(StorePesanBantuanRequest $request, PercakapanBantuan $percakapan)
    {
        if (! $percakapan->bisaDibalas()) {
            return redirect()->route('admin.percakapan.show', $percakapan)
                ->with('gagal', 'Percakapan ini sudah ditutup atau diarsipkan. Ubah status ke Terbuka untuk membalas.');
        }

        DB::transaction(function () use ($request, $percakapan) {
            $percakapan->pesan()->create([
                'id_pengirim' => $request->user()->id_user,
                'isi_pesan' => $request->validated('isi_pesan'),
                'is_dibaca' => false,
            ]);

            $percakapan->update(['pesan_terakhir_pada' => now()]);
        });

        return redirect()->route('admin.percakapan.show', $percakapan)
            ->with('sukses', 'Balasan bantuan berhasil dikirim ke warga.');
    }

    public function ubahStatus(UpdateStatusPercakapanRequest $request, PercakapanBantuan $percakapan)
    {
        $statusBaru = $request->validated('status');
        $percakapan->update(['status' => $statusBaru]);

        return redirect()->route('admin.percakapan.show', $percakapan)
            ->with('sukses', "Status percakapan diperbarui menjadi {$statusBaru}.");
    }

    public function destroy(PercakapanBantuan $percakapan)
    {
        $percakapan->delete();

        return redirect()->route('admin.percakapan.index')
            ->with('sukses', 'Percakapan bantuan berhasil dihapus.');
    }
}
