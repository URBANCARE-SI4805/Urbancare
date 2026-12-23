@extends('layouts.app')

@section('title', 'Inspeksi Fasilitas Kota')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Inspeksi Fasilitas Kota</h1>
            <p class="mt-1 text-sm text-slate-500 sm:text-base">Catat dan pantau hasil pemeriksaan berkala kondisi fasilitas publik di lapangan.</p>
        </div>
        <x-button :href="route('petugas.inspeksi.create')" variant="primary">
            + Tambah Inspeksi
        </x-button>
    </div>

    <search>
        <form method="GET" action="{{ route('petugas.inspeksi.index') }}"
              class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <div class="relative min-w-[220px] flex-1">
                <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input type="search" name="cari" value="{{ $cari }}" aria-label="Cari fasilitas atau catatan inspeksi"
                       placeholder="Cari fasilitas atau catatan..."
                       class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2 pr-3.5 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
            </div>

            <select name="fasilitas" aria-label="Filter fasilitas kota"
                    class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
                <option value="">Semua fasilitas</option>
                @foreach ($daftarFasilitas as $fasilitas)
                    <option value="{{ $fasilitas->id_fasilitas }}" @selected($idFasilitas === (string) $fasilitas->id_fasilitas)>
                        {{ $fasilitas->nama_fasilitas }}
                    </option>
                @endforeach
            </select>

            <select name="kondisi" aria-label="Filter kondisi fasilitas"
                    class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
                <option value="">Semua kondisi</option>
                @foreach ($daftarKondisi as $opsiKondisi)
                    <option value="{{ $opsiKondisi }}" @selected($kondisi === $opsiKondisi)>{{ $opsiKondisi }}</option>
                @endforeach
            </select>

            <x-button type="submit" variant="primary">Cari</x-button>

            @if ($cari !== '' || $kondisi !== '' || $idFasilitas !== '')
                <x-button :href="route('petugas.inspeksi.index')" variant="neutral">Reset</x-button>
            @endif
        </form>
    </search>

    @php($idPenggunaLogin = (int) auth()->user()->id_user)

    {{-- Mobile: Stacked Cards (< md) --}}
    <div class="space-y-3 md:hidden">
        @forelse ($daftarInspeksi as $item)
            @php($tugasFasilitas = $tugasAktifPerFasilitas->get($item->id_fasilitas, collect()))
            <article class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-medium tabular-nums text-slate-500">{{ $item->tanggal_inspeksi?->format('d M Y') ?? '–' }}</span>
                    <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\InspeksiFasilitas::warnaKondisi($item->kondisi) }}">
                        {{ $item->kondisi }}
                    </span>
                </div>
                <h2 class="mt-1.5 text-sm font-bold text-slate-900">{{ $item->fasilitas?->nama_fasilitas ?? '–' }}</h2>
                <p class="mt-0.5 text-xs text-slate-500">
                    {{ $item->fasilitas?->jenis ?? '–' }}{{ $item->fasilitas?->wilayah ? ' · '.$item->fasilitas->wilayah->nama_wilayah : '' }} &middot; {{ $item->petugas?->name ?? '–' }}
                </p>
                <p class="mt-2 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($item->catatan, 100) }}</p>
                <div class="mt-3 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3 text-xs font-semibold">
                    <a href="{{ route('petugas.inspeksi.show', $item) }}" class="rounded-lg px-2.5 py-1.5 text-slate-700 hover:bg-slate-100">Detail</a>
                    @if ($tugasFasilitas->count() === 1)
                        <x-petugas.tombol-selesaikan :laporan="$tugasFasilitas->first()" />
                    @endif
                    @if ((int) $item->id_petugas === $idPenggunaLogin)
                        <a href="{{ route('petugas.inspeksi.edit', $item) }}" class="rounded-lg px-2.5 py-1.5 text-teal-700 hover:bg-teal-50">Ubah</a>
                        <button type="button"
                                data-modal-hapus="modal-hapus-inspeksi"
                                data-hapus-url="{{ route('petugas.inspeksi.destroy', $item) }}"
                                data-hapus-nama="catatan inspeksi {{ $item->fasilitas?->nama_fasilitas ?? '' }} ({{ $item->tanggal_inspeksi?->format('d M Y') }})"
                                class="cursor-pointer rounded-lg px-2.5 py-1.5 text-rose-600 hover:bg-rose-50">
                            Hapus
                        </button>
                    @endif
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-gray-200/80 bg-white p-8 text-center text-sm text-slate-500">
                {{ ($cari !== '' || $kondisi !== '' || $idFasilitas !== '') ? 'Tidak ada catatan inspeksi yang cocok dengan filter pencarian Anda.' : 'Belum ada catatan inspeksi fasilitas kota.' }}
            </div>
        @endforelse
    </div>

    {{-- Desktop: Table (>= md) --}}
    <div tabindex="0" role="region" aria-label="Daftar catatan inspeksi fasilitas kota"
         class="hidden overflow-x-auto rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] md:block">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50/70 text-xs font-semibold text-slate-500">
                <tr>
                    <th scope="col" class="w-12 px-4 py-3">No</th>
                    <th scope="col" class="px-4 py-3">Tanggal</th>
                    <th scope="col" class="px-4 py-3">Fasilitas Kota</th>
                    <th scope="col" class="px-4 py-3">Kondisi</th>
                    <th scope="col" class="px-4 py-3">Petugas</th>
                    <th scope="col" class="px-4 py-3">Catatan Lapangan</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @php($idPenggunaLogin = (int) auth()->user()->id_user)
                @forelse ($daftarInspeksi as $item)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-slate-400">{{ $daftarInspeksi->firstItem() + $loop->index }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5 tabular-nums text-slate-700">
                            {{ $item->tanggal_inspeksi?->format('d M Y') ?? '–' }}
                        </td>
                        <td class="px-4 py-3.5">
                            <div class="font-semibold text-slate-900">{{ $item->fasilitas?->nama_fasilitas ?? '–' }}</div>
                            <div class="mt-0.5 text-xs text-slate-500">
                                {{ $item->fasilitas?->jenis ?? '–' }}{{ $item->fasilitas?->wilayah ? ' · '.$item->fasilitas->wilayah->nama_wilayah : '' }}
                            </div>
                            @php($tugasFasilitas = $tugasAktifPerFasilitas->get($item->id_fasilitas, collect()))
                            @if ($tugasFasilitas->isNotEmpty())
                                <div class="mt-1 text-xs font-medium text-amber-700">{{ $tugasFasilitas->count() }} tugas aktif Anda di fasilitas ini</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\InspeksiFasilitas::warnaKondisi($item->kondisi) }}">
                                {{ $item->kondisi }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">{{ $item->petugas?->name ?? '–' }}</td>
                        <td class="px-4 py-3.5 text-slate-600">{{ \Illuminate\Support\Str::limit($item->catatan, 75) }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('petugas.inspeksi.show', $item) }}"
                                   class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                                    Detail
                                </a>
                                @if ($tugasFasilitas->count() === 1)
                                    <x-petugas.tombol-selesaikan :laporan="$tugasFasilitas->first()" />
                                @endif
                                @if ((int) $item->id_petugas === $idPenggunaLogin)
                                    <a href="{{ route('petugas.inspeksi.edit', $item) }}"
                                       class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-teal-700 transition hover:bg-teal-50">
                                        Ubah
                                    </a>
                                    <button type="button"
                                            data-modal-hapus="modal-hapus-inspeksi"
                                            data-hapus-url="{{ route('petugas.inspeksi.destroy', $item) }}"
                                            data-hapus-nama="catatan inspeksi {{ $item->fasilitas?->nama_fasilitas ?? '' }} ({{ $item->tanggal_inspeksi?->format('d M Y') }})"
                                            class="cursor-pointer rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 hover:text-rose-700">
                                        Hapus
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-gray-500">
                            @if ($cari !== '' || $kondisi !== '' || $idFasilitas !== '')
                                Tidak ada catatan inspeksi yang cocok dengan filter pencarian Anda.
                            @else
                                Belum ada catatan inspeksi fasilitas kota.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftarInspeksi->links() }}</div>

    <x-modal-hapus id="modal-hapus-inspeksi" judul="Hapus Catatan Inspeksi" />
@endsection
