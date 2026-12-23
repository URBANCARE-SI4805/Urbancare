@extends('layouts.app')

@section('title', 'Petugas Lapangan')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Petugas Lapangan</h1>
            <p class="mt-1 text-sm text-slate-500 sm:text-base">Kelola akun petugas lapangan yang menangani perbaikan fasilitas kota.</p>
        </div>

        <x-button :href="route('admin.petugas.create')" variant="primary">+ Tambah Petugas</x-button>
    </div>

    <form method="GET" action="{{ route('admin.petugas.index') }}"
          class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari nama, email, atau nomor HP petugas..."
            class="min-h-[44px] min-w-[220px] flex-1 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none"
        >
        <x-button type="submit" variant="primary">Cari</x-button>
        @if ($cari !== '')
            <x-button :href="route('admin.petugas.index')" variant="neutral">Reset</x-button>
        @endif
    </form>

    @if ($daftarPetugas->isEmpty())
        <x-empty-state
            :judul="$cari !== '' ? 'Tidak ada petugas yang cocok' : 'Belum ada akun petugas'"
            :deskripsi="$cari !== '' ? 'Coba ubah kata kunci pencarian atau reset filter.' : 'Tambahkan akun petugas lapangan pertama untuk mulai menerima penugasan.'"
        >
            @if ($cari === '')
                <x-button :href="route('admin.petugas.create')" variant="primary">+ Tambah Petugas</x-button>
            @endif
        </x-empty-state>
    @else
        <x-table :headers="['No', 'Nama Petugas', 'Email', 'No. HP', 'Terdaftar', 'Aksi']">
            @foreach ($daftarPetugas as $item)
                <tr class="transition hover:bg-slate-50/70">
                    <td class="w-12 whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-slate-400">{{ $daftarPetugas->firstItem() + $loop->index }}</td>
                    <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $item->name }}</td>
                    <td class="px-4 py-3.5 text-slate-700">{{ $item->email }}</td>
                    <td class="whitespace-nowrap px-4 py-3.5 tabular-nums text-slate-700">{{ $item->no_hp ?? '–' }}</td>
                    <td class="whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-slate-500">{{ $item->created_at?->format('d-m-Y') ?? '–' }}</td>
                    <td class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-semibold">
                        <div class="flex items-center justify-end gap-3">
                            <a href="{{ route('admin.petugas.edit', $item) }}" class="text-teal-700 hover:underline">Ubah</a>
                            <button type="button"
                                    data-modal-hapus="modal-hapus-petugas"
                                    data-hapus-url="{{ route('admin.petugas.destroy', $item) }}"
                                    data-hapus-nama="akun petugas {{ $item->name }}"
                                    class="cursor-pointer text-rose-600 hover:underline">
                                Hapus
                            </button>
                        </div>
                    </td>
                </tr>
            @endforeach
        </x-table>

        <x-pagination :paginator="$daftarPetugas" />
    @endif

    <x-modal-hapus id="modal-hapus-petugas" judul="Hapus Akun Petugas" />
@endsection
