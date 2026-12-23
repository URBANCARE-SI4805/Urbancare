@extends('layouts.app')

@section('title', 'Inventaris Material')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Inventaris Material</h1>
            <p class="mt-0.5 text-sm text-gray-600">Pantau ketersediaan stok material perbaikan fasilitas kota.</p>
        </div>
        <x-button :href="route('admin.inventaris.create')" class="font-semibold">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            Tambah Material
        </x-button>
    </div>

    <form method="GET" action="{{ route('admin.inventaris.index') }}" class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="relative min-w-[220px] flex-1">
            <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
            </svg>
            <input type="text" name="cari" value="{{ $cari }}" aria-label="Cari nama material atau satuan"
                   placeholder="Cari nama material atau satuan..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2 pr-3 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>

        <select name="status" aria-label="Filter status stok"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">— Semua status stok —</option>
            <option value="tersedia" @selected($statusStok === 'tersedia')>Tersedia (&gt; {{ \App\Models\InventarisMaterial::BATAS_STOK_MENIPIS }})</option>
            <option value="menipis" @selected($statusStok === 'menipis')>Menipis (1–{{ \App\Models\InventarisMaterial::BATAS_STOK_MENIPIS }})</option>
            <option value="habis" @selected($statusStok === 'habis')>Habis (0)</option>
        </select>

        <x-button type="submit" size="sm">Cari</x-button>
        @if ($cari !== '' || $statusStok !== '' || $hanyaMenipis)
            <x-button :href="route('admin.inventaris.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold text-slate-500">
                <tr>
                    <th class="w-14 p-3.5 text-center">No</th>
                    <th class="p-3.5">Nama Material</th>
                    <th class="p-3.5">Satuan</th>
                    <th class="p-3.5">Stok</th>
                    <th class="p-3.5">Status</th>
                    <th class="p-3.5">Keterangan</th>
                    <th class="p-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarMaterial as $material)
                    @php($status = $material->statusStok())
                    <tr class="transition-colors hover:bg-gray-50/70">
                        <td class="p-3.5 text-center tabular-nums text-slate-400">{{ $daftarMaterial->firstItem() + $loop->index }}</td>
                        <td class="p-3.5 font-medium text-gray-900">{{ $material->nama_material }}</td>
                        <td class="p-3.5 text-gray-700">{{ $material->satuan }}</td>
                        <td class="p-3.5 font-semibold text-gray-900">{{ $material->stok }}</td>
                        <td class="p-3.5">
                            @if ($status === 'habis')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-red-600" aria-hidden="true"></span>
                                    Habis
                                </span>
                            @elseif ($status === 'menipis')
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                    <span class="h-1.5 w-1.5 rounded-full bg-amber-600" aria-hidden="true"></span>
                                    Menipis
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">
                                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-600" aria-hidden="true"></span>
                                    Tersedia
                                </span>
                            @endif
                        </td>
                        <td class="p-3.5 text-gray-600">{{ \Illuminate\Support\Str::limit($material->keterangan, 80) ?: '-' }}</td>
                        <td class="p-3.5">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.inventaris.edit', $material) }}"
                                   class="rounded-md px-2.5 py-1.5 text-xs font-medium text-brand-700 transition-colors hover:bg-brand-50">
                                    Ubah
                                </a>
                                <button type="button"
                                        data-modal-hapus="modal-hapus-material"
                                        data-hapus-url="{{ route('admin.inventaris.destroy', $material) }}"
                                        data-hapus-nama="{{ $material->nama_material }}"
                                        class="cursor-pointer rounded-md px-2.5 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 hover:text-red-700">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-gray-500">
                            @if ($cari !== '' || $statusStok !== '' || $hanyaMenipis)
                                Tidak ada material yang cocok dengan filter pencarian Anda.
                            @else
                                Belum ada material inventaris.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$daftarMaterial" />

    <x-modal-hapus id="modal-hapus-material" judul="Hapus Material Inventaris" />
@endsection
