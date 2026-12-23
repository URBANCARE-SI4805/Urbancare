@extends('layouts.app')

@section('title', 'Kategori Masalah')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Kategori Masalah</h1>
            <p class="mt-0.5 text-base text-slate-500">Kelola kategori permasalahan fasilitas kota yang dapat dipilih warga saat melapor.</p>
        </div>
        <x-button :href="route('admin.kategori.create')">+ Tambah Kategori</x-button>
    </div>

    <form method="GET" action="{{ route('admin.kategori.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari nama kategori</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama kategori..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>
        <x-button type="submit" size="sm">Cari</x-button>
        @if ($cari !== '')
            <x-button :href="route('admin.kategori.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    @if ($daftarKategori->isEmpty())
        <x-empty-state judul="Belum ada kategori masalah." deskripsi="{{ $cari !== '' ? 'Tidak ada kategori yang cocok dengan pencarian tersebut.' : 'Tambahkan kategori masalah pertama untuk klasifikasi laporan warga.' }}">
            @if ($cari !== '')
                <x-button :href="route('admin.kategori.index')" variant="neutral" size="sm">Reset</x-button>
            @else
                <x-button :href="route('admin.kategori.create')">+ Tambah Kategori</x-button>
            @endif
        </x-empty-state>
    @else
        {{-- Mobile Stacked Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($daftarKategori as $kategori)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4">
                    <h3 class="text-sm font-bold text-slate-900">{{ $kategori->nama_kategori }}</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($kategori->deskripsi, 100) ?: '–' }}</p>
                    <div class="mt-3 flex items-center justify-end gap-4 border-t border-slate-100 pt-2.5 text-xs font-semibold">
                        <a href="{{ route('admin.kategori.edit', $kategori) }}" class="text-teal-700">Ubah</a>
                        <button type="button"
                                data-modal-hapus="modal-hapus-kategori"
                                data-hapus-url="{{ route('admin.kategori.destroy', $kategori) }}"
                                data-hapus-nama="{{ $kategori->nama_kategori }}"
                                class="text-rose-600">Hapus</button>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block">
            <x-table :headers="['No', 'Nama Kategori', 'Deskripsi', 'Aksi']">
                @foreach ($daftarKategori as $kategori)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $daftarKategori->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $kategori->nama_kategori }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($kategori->deskripsi, 80) ?: '–' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4 text-xs font-semibold">
                                <a href="{{ route('admin.kategori.edit', $kategori) }}" class="text-teal-700 hover:underline">Ubah</a>
                                <button type="button"
                                        data-modal-hapus="modal-hapus-kategori"
                                        data-hapus-url="{{ route('admin.kategori.destroy', $kategori) }}"
                                        data-hapus-nama="{{ $kategori->nama_kategori }}"
                                        class="text-rose-600 hover:underline">Hapus</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        <x-pagination :paginator="$daftarKategori" />
    @endif

    <x-modal-hapus id="modal-hapus-kategori" judul="Hapus Kategori Masalah" />
@endsection
