<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaterialRequest;
use App\Http\Requests\UpdateMaterialRequest;
use App\Models\InventarisMaterial;
use Illuminate\Http\Request;

class InventarisMaterialController extends Controller
{
    public function index(Request $request)
    {
        $cari = trim((string) ($request->filled('cari') ? $request->query('cari') : $request->query('search', '')));
        $statusInput = strtolower(trim((string) $request->query('status', '')));
        $statusStok = in_array($statusInput, ['tersedia', 'menipis', 'habis'], true) ? $statusInput : '';
        $hanyaMenipis = $request->boolean('menipis');

        $daftarMaterial = InventarisMaterial::query()
            ->filter($cari, $statusStok, $hanyaMenipis)
            ->orderBy('nama_material')
            ->paginate(10)
            ->withQueryString();

        $ringkasanStok = [
            'total' => InventarisMaterial::count(),
            'tersedia' => InventarisMaterial::where('stok', '>', InventarisMaterial::BATAS_STOK_MENIPIS)->count(),
            'menipis' => InventarisMaterial::whereBetween('stok', [1, InventarisMaterial::BATAS_STOK_MENIPIS])->count(),
            'habis' => InventarisMaterial::where('stok', 0)->count(),
        ];

        return view('admin.inventaris.index', [
            'daftarMaterial' => $daftarMaterial,
            'cari' => $cari,
            'statusStok' => $statusStok,
            'hanyaMenipis' => $hanyaMenipis,
            'ringkasanStok' => $ringkasanStok,
        ]);
    }

    public function create()
    {
        return view('admin.inventaris.create', ['inventaris' => new InventarisMaterial(['stok' => 0])]);
    }

    public function store(StoreMaterialRequest $request)
    {
        InventarisMaterial::create($request->validated());

        return redirect()->route('admin.inventaris.index')
            ->with('sukses', 'Material berhasil ditambahkan.');
    }

    public function edit(InventarisMaterial $inventaris)
    {
        return view('admin.inventaris.edit', compact('inventaris'));
    }

    public function update(UpdateMaterialRequest $request, InventarisMaterial $inventaris)
    {
        $inventaris->update($request->validated());

        return redirect()->route('admin.inventaris.index')
            ->with('sukses', 'Material berhasil diperbarui.');
    }

    public function destroy(InventarisMaterial $inventaris)
    {
        $inventaris->delete();

        return redirect()->route('admin.inventaris.index')
            ->with('sukses', 'Material berhasil dihapus.');
    }
}
