<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\WilayahRequest;
use App\Models\Wilayah;
use Illuminate\Http\Request;

class WilayahController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari', ''));

        $daftarKecamatan = Wilayah::query()
            ->kecamatan()
            ->withCount('kelurahan')
            ->with(['kelurahan' => fn ($q) => $q->orderBy('nama_wilayah')])
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($q) use ($cari) {
                    $q->where('nama_wilayah', 'like', '%'.$cari.'%')
                        ->orWhereHas('kelurahan', fn ($k) => $k->where('nama_wilayah', 'like', '%'.$cari.'%'));
                });
            })
            ->orderBy('nama_wilayah')
            ->get();

        return view('admin.wilayah.index', compact('daftarKecamatan', 'cari'));
    }

    public function create(Request $request)
    {
        $induk = Wilayah::kecamatan()->find($request->query('induk'));

        $wilayah = new Wilayah([
            'tingkat' => $induk ? Wilayah::TINGKAT_KELURAHAN : Wilayah::TINGKAT_KECAMATAN,
            'id_induk' => $induk?->id_wilayah,
        ]);

        return view('admin.wilayah.create', [
            'wilayah' => $wilayah,
            'daftarKecamatan' => Wilayah::kecamatan()->orderBy('nama_wilayah')->get(),
            'kunciTingkat' => false,
        ]);
    }

    public function store(WilayahRequest $request)
    {
        Wilayah::create($request->validated());

        return redirect()->route('admin.wilayah.index')
            ->with('sukses', 'Wilayah berhasil ditambahkan.');
    }

    public function edit(Wilayah $wilayah)
    {
        return view('admin.wilayah.edit', [
            'wilayah' => $wilayah,
            'daftarKecamatan' => Wilayah::kecamatan()->orderBy('nama_wilayah')->get(),
            'kunciTingkat' => $wilayah->isKecamatan() && $wilayah->kelurahan()->exists(),
        ]);
    }

    public function update(WilayahRequest $request, Wilayah $wilayah)
    {
        $wilayah->update($request->validated());

        return redirect()->route('admin.wilayah.index')
            ->with('sukses', 'Wilayah berhasil diperbarui.');
    }

    public function destroy(Wilayah $wilayah)
    {
        $jumlahKelurahan = $wilayah->kelurahan()->count();

        if ($jumlahKelurahan > 0) {
            return redirect()->route('admin.wilayah.index')
                ->with('gagal', "Hapus atau pindahkan dulu {$jumlahKelurahan} kelurahan di kecamatan ini.");
        }

        $jumlahLaporan = $wilayah->laporan()->count();
        $jumlahFasilitas = $wilayah->fasilitasKota()->count();

        if ($jumlahLaporan > 0 || $jumlahFasilitas > 0) {
            return redirect()->route('admin.wilayah.index')->with('gagal',
                "Wilayah tidak dapat dihapus karena masih digunakan oleh {$jumlahLaporan} laporan dan {$jumlahFasilitas} fasilitas kota.");
        }

        $wilayah->delete();

        return redirect()->route('admin.wilayah.index')
            ->with('sukses', 'Wilayah berhasil dihapus.');
    }
}
