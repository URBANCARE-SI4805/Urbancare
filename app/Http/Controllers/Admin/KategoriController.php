<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriRequest;
use App\Models\KategoriMasalah;
use Illuminate\Http\Request;

class KategoriController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));

        $daftarKategori = KategoriMasalah::query()
            ->when($cari !== '', fn ($q) => $q->where('nama_kategori', 'like', '%'.$cari.'%'))
            ->orderBy('nama_kategori')
            ->paginate(10)
            ->withQueryString();

        return view('admin.kategori.index', compact('daftarKategori', 'cari'));
    }

    public function create()
    {
        return view('admin.kategori.create', ['kategori' => new KategoriMasalah]);
    }

    public function store(KategoriRequest $request)
    {
        KategoriMasalah::create($request->validated());

        return redirect()->route('admin.kategori.index')
            ->with('sukses', 'Kategori berhasil ditambahkan.');
    }

    public function edit(KategoriMasalah $kategori)
    {
        return view('admin.kategori.edit', compact('kategori'));
    }

    public function update(KategoriRequest $request, KategoriMasalah $kategori)
    {
        $kategori->update($request->validated());

        return redirect()->route('admin.kategori.index')
            ->with('sukses', 'Kategori berhasil diperbarui.');
    }

    public function destroy(KategoriMasalah $kategori)
    {
        $jumlahLaporan = $kategori->laporan()->count();
        $jumlahUnit = $kategori->unitPenanganan()->count();

        if ($jumlahLaporan > 0 || $jumlahUnit > 0) {
            return redirect()->route('admin.kategori.index')->with('gagal',
                "Kategori tidak dapat dihapus karena masih digunakan oleh {$jumlahLaporan} laporan dan {$jumlahUnit} unit penanganan.");
        }

        $kategori->delete();

        return redirect()->route('admin.kategori.index')
            ->with('sukses', 'Kategori berhasil dihapus.');
    }
}
