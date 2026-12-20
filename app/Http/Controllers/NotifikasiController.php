<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $pengguna = $request->user();
        $cari = trim((string) $request->query('cari', ''));
        $statusBaca = trim((string) $request->query('status_baca', ''));
        $tipe = trim((string) $request->query('tipe', ''));

        if (! in_array($statusBaca, ['belum_dibaca', 'sudah_dibaca'], true)) {
            $statusBaca = '';
        }

        if ($tipe !== '' && ! in_array($tipe, Notifikasi::DAFTAR_TIPE, true)) {
            $tipe = '';
        }

        $kueriDasar = Notifikasi::query()->milik($pengguna);
        $totalNotifikasi = (clone $kueriDasar)->count();
        $jumlahBelumDibaca = (clone $kueriDasar)->belumDibaca()->count();

        $ringkasan = [
            'total' => $totalNotifikasi,
            'belum_dibaca' => $jumlahBelumDibaca,
            'sudah_dibaca' => $totalNotifikasi - $jumlahBelumDibaca,
        ];

        $daftarNotifikasi = Notifikasi::query()
            ->milik($pengguna)
            ->with(['laporan.status'])
            ->filter($statusBaca, $tipe, $cari)
            ->orderByDesc('created_at')
            ->orderByDesc('id_notifikasi')
            ->paginate(10)
            ->withQueryString();

        return view('notifikasi.index', [
            'daftarNotifikasi' => $daftarNotifikasi,
            'ringkasan' => $ringkasan,
            'cari' => $cari,
            'statusBaca' => $statusBaca,
            'tipe' => $tipe,
            'daftarTipe' => Notifikasi::DAFTAR_TIPE,
        ]);
    }

    public function baca(Request $request, Notifikasi $notifikasi)
    {
        abort_unless((int) $notifikasi->id_user === (int) $request->user()->id_user, 403);

        $notifikasi->tandaiDibaca();

        if ($request->boolean('buka') && $notifikasi->url_tujuan && str_starts_with($notifikasi->url_tujuan, '/')) {
            return redirect($notifikasi->url_tujuan);
        }

        return redirect()->route('notifikasi.index')
            ->with('sukses', 'Notifikasi ditandai sebagai sudah dibaca.');
    }

    public function bacaSemua(Request $request)
    {
        $diperbarui = Notifikasi::query()
            ->milik($request->user())
            ->belumDibaca()
            ->update([
                'is_dibaca' => true,
                'dibaca_pada' => now(),
            ]);

        $pesan = $diperbarui > 0
            ? 'Semua notifikasi berhasil ditandai sebagai sudah dibaca.'
            : 'Tidak ada notifikasi yang belum dibaca.';

        return redirect()->route('notifikasi.index')->with('sukses', $pesan);
    }

    public function destroy(Request $request, Notifikasi $notifikasi)
    {
        abort_unless((int) $notifikasi->id_user === (int) $request->user()->id_user, 403);

        $notifikasi->delete();

        return redirect()->route('notifikasi.index')
            ->with('sukses', 'Notifikasi berhasil dihapus.');
    }
}
