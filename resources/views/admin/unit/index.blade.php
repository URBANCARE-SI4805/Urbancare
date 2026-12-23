@extends('layouts.app')

@section('title', 'Unit Penanganan')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Unit Penanganan</h1>
            <p class="mt-0.5 text-sm text-gray-600">Kelola instansi atau tim teknis yang menangani laporan fasilitas kota.</p>
        </div>
        <x-button :href="route('admin.unit.create')" class="font-semibold">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            Tambah Unit
        </x-button>
    </div>

    <form method="GET" action="{{ route('admin.unit.index') }}" class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="relative min-w-[220px] flex-1">
            <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
            </svg>
            <input type="text" name="cari" value="{{ $cari }}" aria-label="Cari nama unit atau kontak"
                   placeholder="Cari nama unit atau kontak..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2 pr-3 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>

        <select name="kategori" aria-label="Filter kategori"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">— Semua kategori —</option>
            @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->id_kategori }}" @selected($idKategori === (string) $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
            @endforeach
        </select>

        <x-button type="submit" size="sm">Cari</x-button>
        @if ($cari !== '' || $idKategori !== '')
            <x-button :href="route('admin.unit.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    <div class="overflow-x-auto rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50/80 text-xs font-semibold text-slate-500">
                <tr>
                    <th class="w-14 p-3.5 text-center">No</th>
                    <th class="p-3.5">Nama Unit</th>
                    <th class="p-3.5">Kategori</th>
                    <th class="p-3.5">Kontak</th>
                    <th class="p-3.5">Keterangan</th>
                    <th class="p-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarUnit as $unit)
                    <tr class="transition-colors hover:bg-gray-50/70">
                        <td class="p-3.5 text-center tabular-nums text-slate-400">{{ $daftarUnit->firstItem() + $loop->index }}</td>
                        <td class="p-3.5 font-medium text-gray-900">{{ $unit->nama_unit }}</td>
                        <td class="whitespace-nowrap p-3.5">
                            @if ($unit->kategori)
                                <span class="inline-flex items-center whitespace-nowrap rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-800">
                                    {{ $unit->kategori->nama_kategori }}
                                </span>
                            @else
                                <span class="text-slate-400">&ndash;</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap p-3.5 tabular-nums text-slate-700">{{ $unit->kontak ?: '–' }}</td>
                        <td class="p-3.5 text-gray-600">{{ \Illuminate\Support\Str::limit($unit->keterangan, 80) ?: '-' }}</td>
                        <td class="p-3.5">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('admin.unit.edit', $unit) }}"
                                   class="rounded-md px-2.5 py-1.5 text-xs font-medium text-brand-700 transition-colors hover:bg-brand-50">
                                    Ubah
                                </a>
                                <button type="button"
                                        data-modal-hapus="modal-hapus-unit"
                                        data-hapus-url="{{ route('admin.unit.destroy', $unit) }}"
                                        data-hapus-nama="{{ $unit->nama_unit }}"
                                        class="cursor-pointer rounded-md px-2.5 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 hover:text-red-700">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-8 text-center text-gray-500">
                            @if ($cari !== '' || $idKategori !== '')
                                Tidak ada unit penanganan yang cocok dengan pencarian Anda.
                            @else
                                Belum ada unit penanganan.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$daftarUnit" />

    <x-modal-hapus id="modal-hapus-unit" judul="Hapus Unit Penanganan" />
@endsection
