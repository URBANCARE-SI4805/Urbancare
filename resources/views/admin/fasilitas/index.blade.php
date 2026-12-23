@extends('layouts.app')

@section('title', 'Fasilitas Kota')

@section('content')
    <?php $sedangDisaring = $cari !== '' || $idKecamatan !== '' || $jenis !== ''; ?>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Fasilitas Kota</h1>
            <p class="mt-0.5 text-base text-slate-500">Kelola data fasilitas publik kota beserta jenis, wilayah, dan alamatnya.</p>
        </div>
        <x-button :href="route('admin.fasilitas.create')">+ Tambah Fasilitas</x-button>
    </div>

    <form method="GET" action="{{ route('admin.fasilitas.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari nama fasilitas</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama fasilitas..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>

        <select name="kecamatan" aria-label="Filter kecamatan"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua kecamatan</option>
            @foreach ($daftarKecamatan as $kecamatan)
                <option value="{{ $kecamatan->id_wilayah }}" @selected($idKecamatan === (string) $kecamatan->id_wilayah)>{{ $kecamatan->nama_wilayah }}</option>
            @endforeach
        </select>

        <select name="jenis" aria-label="Filter jenis"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua jenis</option>
            @foreach ($daftarJenis as $namaJenis)
                <option value="{{ $namaJenis }}" @selected($jenis === $namaJenis)>{{ $namaJenis }}</option>
            @endforeach
        </select>

        <x-button type="submit" size="sm">Cari</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('admin.fasilitas.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    @if ($daftarFasilitas->isEmpty())
        <x-empty-state judul="Belum ada fasilitas kota." deskripsi="{{ $sedangDisaring ? 'Tidak ada fasilitas yang cocok dengan filter tersebut.' : 'Tambahkan data fasilitas publik pertama untuk mulai memantau kondisinya.' }}">
            @if ($sedangDisaring)
                <x-button :href="route('admin.fasilitas.index')" variant="neutral" size="sm">Reset</x-button>
            @else
                <x-button :href="route('admin.fasilitas.create')">+ Tambah Fasilitas</x-button>
            @endif
        </x-empty-state>
    @else
        {{-- Mobile Stacked Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($daftarFasilitas as $fasilitas)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900">{{ $fasilitas->nama_fasilitas }}</h3>
                        <span class="shrink-0 rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold text-teal-800">{{ $fasilitas->jenis }}</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $fasilitas->wilayah?->nama_wilayah ?? '–' }}@if ($fasilitas->wilayah?->induk), {{ $fasilitas->wilayah->induk->nama_wilayah }}@endif
                    </p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $fasilitas->alamat }}</p>
                    <div class="mt-3 flex items-center justify-end gap-4 border-t border-slate-100 pt-2.5 text-xs font-semibold">
                        <a href="{{ route('admin.fasilitas.edit', $fasilitas) }}" class="text-teal-700">Ubah</a>
                        <button type="button"
                                data-modal-hapus="modal-hapus-fasilitas"
                                data-hapus-url="{{ route('admin.fasilitas.destroy', $fasilitas) }}"
                                data-hapus-nama="{{ $fasilitas->nama_fasilitas }}"
                                class="text-rose-600">Hapus</button>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block">
            <x-table :headers="['No', 'Nama Fasilitas', 'Jenis', 'Kelurahan', 'Kecamatan', 'Alamat', 'Aksi']">
                @foreach ($daftarFasilitas as $fasilitas)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $daftarFasilitas->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $fasilitas->nama_fasilitas }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $fasilitas->jenis }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $fasilitas->wilayah?->nama_wilayah ?? '–' }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $fasilitas->wilayah?->induk?->nama_wilayah ?? '–' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $fasilitas->alamat }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4 text-xs font-semibold">
                                <a href="{{ route('admin.fasilitas.edit', $fasilitas) }}" class="text-teal-700 hover:underline">Ubah</a>
                                <button type="button"
                                        data-modal-hapus="modal-hapus-fasilitas"
                                        data-hapus-url="{{ route('admin.fasilitas.destroy', $fasilitas) }}"
                                        data-hapus-nama="{{ $fasilitas->nama_fasilitas }}"
                                        class="text-rose-600 hover:underline">Hapus</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        <x-pagination :paginator="$daftarFasilitas" />
    @endif

    <x-modal-hapus id="modal-hapus-fasilitas" judul="Hapus Fasilitas Kota" />
@endsection
