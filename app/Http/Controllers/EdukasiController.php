<?php

namespace App\Http\Controllers;

use App\Models\KontenEdukasi;
use Illuminate\Http\Request;

class EdukasiController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        if ($kategori !== '' && ! in_array($kategori, KontenEdukasi::DAFTAR_KATEGORI, true)) {
            $kategori = '';
        }

        $daftarEdukasi = KontenEdukasi::query()
            ->terbit()
            ->with('penulis')
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('judul', 'like', '%'.$cari.'%')
                        ->orWhere('ringkasan', 'like', '%'.$cari.'%')
                        ->orWhere('isi', 'like', '%'.$cari.'%');
                });
            })
            ->orderByDesc('diterbitkan_pada')
            ->orderByDesc('id_edukasi')
            ->paginate(9)
            ->withQueryString();

        return view('edukasi.index', [
            'daftarEdukasi' => $daftarEdukasi,
            'daftarKategori' => KontenEdukasi::DAFTAR_KATEGORI,
            'cari' => $cari,
            'kategori' => $kategori,
        ]);
    }

    public function show(KontenEdukasi $edukasi)
    {
        abort_unless($edukasi->is_terbit, 404);

        $edukasi->load('penulis');

        $artikelTerkait = KontenEdukasi::query()
            ->terbit()
            ->where('id_edukasi', '!=', $edukasi->id_edukasi)
            ->where('kategori', $edukasi->kategori)
            ->orderByDesc('diterbitkan_pada')
            ->limit(3)
            ->get();

        return view('edukasi.show', [
            'edukasi' => $edukasi,
            'artikelTerkait' => $artikelTerkait,
        ]);
    }
}
