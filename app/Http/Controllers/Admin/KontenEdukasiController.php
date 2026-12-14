<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKontenEdukasiRequest;
use App\Http\Requests\UpdateKontenEdukasiRequest;
use App\Models\KontenEdukasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Throwable;

class KontenEdukasiController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $status = trim((string) $request->query('status', ''));

        if ($kategori !== '' && ! in_array($kategori, KontenEdukasi::DAFTAR_KATEGORI, true)) {
            $kategori = '';
        }

        if (! in_array($status, ['tayang', 'draf'], true)) {
            $status = '';
        }

        $totalKonten = KontenEdukasi::count();
        $jumlahTayang = KontenEdukasi::terbit()->count();

        $ringkasan = [
            'total' => $totalKonten,
            'tayang' => $jumlahTayang,
            'draf' => $totalKonten - $jumlahTayang,
        ];

        $daftarEdukasi = KontenEdukasi::query()
            ->with('penulis')
            ->when($kategori !== '', fn ($q) => $q->where('kategori', $kategori))
            ->when($status === 'tayang', fn ($q) => $q->where('is_terbit', true))
            ->when($status === 'draf', fn ($q) => $q->where('is_terbit', false))
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('judul', 'like', '%'.$cari.'%')
                        ->orWhere('ringkasan', 'like', '%'.$cari.'%')
                        ->orWhere('isi', 'like', '%'.$cari.'%')
                        ->orWhere('kategori', 'like', '%'.$cari.'%');
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id_edukasi')
            ->paginate(10)
            ->withQueryString();

        return view('admin.edukasi.index', [
            'daftarEdukasi' => $daftarEdukasi,
            'daftarKategori' => KontenEdukasi::DAFTAR_KATEGORI,
            'ringkasan' => $ringkasan,
            'cari' => $cari,
            'kategori' => $kategori,
            'status' => $status,
        ]);
    }

    public function create()
    {
        return view('admin.edukasi.create', [
            'edukasi' => new KontenEdukasi,
            'daftarKategori' => KontenEdukasi::DAFTAR_KATEGORI,
        ]);
    }

    public function store(StoreKontenEdukasiRequest $request)
    {
        $data = $request->validated();
        $isTerbit = (bool) $data['is_terbit'];
        $gambarBaru = null;

        try {
            if ($request->hasFile('gambar')) {
                $gambarBaru = $request->file('gambar')->store('edukasi', 'public');
            }

            KontenEdukasi::create([
                'id_penulis' => $request->user()->id_user,
                'judul' => $data['judul'],
                'slug' => KontenEdukasi::buatSlugUnik($data['judul']),
                'kategori' => $data['kategori'],
                'ringkasan' => $data['ringkasan'] ?? null,
                'isi' => $data['isi'],
                'gambar_path' => $gambarBaru,
                'is_terbit' => $isTerbit,
                'diterbitkan_pada' => $isTerbit ? now() : null,
            ]);
        } catch (Throwable $e) {
            if ($gambarBaru !== null) {
                Storage::disk('public')->delete($gambarBaru);
            }

            throw $e;
        }

        return redirect()->route('admin.edukasi.index')
            ->with('sukses', 'Konten edukasi berhasil ditambahkan.');
    }

    public function show(KontenEdukasi $edukasi)
    {
        $edukasi->load('penulis');

        return view('admin.edukasi.show', [
            'edukasi' => $edukasi,
        ]);
    }

    public function edit(KontenEdukasi $edukasi)
    {
        return view('admin.edukasi.edit', [
            'edukasi' => $edukasi,
            'daftarKategori' => KontenEdukasi::DAFTAR_KATEGORI,
        ]);
    }

    public function update(UpdateKontenEdukasiRequest $request, KontenEdukasi $edukasi)
    {
        $data = $request->validated();
        $isTerbit = (bool) $data['is_terbit'];
        $gambarLama = $edukasi->gambar_path;
        $gambarBaru = null;
        $hapusGambarLama = false;

        try {
            $gambarPath = $gambarLama;

            if ($request->hasFile('gambar')) {
                $gambarBaru = $request->file('gambar')->store('edukasi', 'public');
                $gambarPath = $gambarBaru;
                $hapusGambarLama = $gambarLama !== null;
            } elseif ($request->boolean('hapus_gambar') && $gambarLama !== null) {
                $gambarPath = null;
                $hapusGambarLama = true;
            }

            $slug = $edukasi->judul !== $data['judul']
                ? KontenEdukasi::buatSlugUnik($data['judul'], $edukasi->id_edukasi)
                : $edukasi->slug;

            $diterbitkanPada = $isTerbit
                ? ($edukasi->diterbitkan_pada ?? now())
                : null;

            $edukasi->update([
                'judul' => $data['judul'],
                'slug' => $slug,
                'kategori' => $data['kategori'],
                'ringkasan' => $data['ringkasan'] ?? null,
                'isi' => $data['isi'],
                'gambar_path' => $gambarPath,
                'is_terbit' => $isTerbit,
                'diterbitkan_pada' => $diterbitkanPada,
            ]);
        } catch (Throwable $e) {
            if ($gambarBaru !== null) {
                Storage::disk('public')->delete($gambarBaru);
            }

            throw $e;
        }

        if ($hapusGambarLama && $gambarLama !== null) {
            Storage::disk('public')->delete($gambarLama);
        }

        return redirect()->route('admin.edukasi.index')
            ->with('sukses', 'Konten edukasi berhasil diperbarui.');
    }

    public function destroy(KontenEdukasi $edukasi)
    {
        $gambarLama = $edukasi->gambar_path;

        $edukasi->delete();

        if ($gambarLama !== null) {
            Storage::disk('public')->delete($gambarLama);
        }

        return redirect()->route('admin.edukasi.index')
            ->with('sukses', 'Konten edukasi berhasil dihapus.');
    }
}
