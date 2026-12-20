@extends('layouts.app')

@section('title', 'Inspeksi Fasilitas Kota')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Inspeksi Fasilitas Kota</h1>
            <p class="mt-0.5 text-sm text-gray-600">Catat dan pantau hasil pemeriksaan berkala kondisi fasilitas publik di lapangan.</p>
        </div>
        <a href="{{ route('petugas.inspeksi.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-brand-700">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            Tambah Inspeksi
        </a>
    </div>

    <search>
        <form method="GET" action="{{ route('petugas.inspeksi.index') }}" class="mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-white p-3.5 shadow-xs">
            <div class="relative w-full sm:max-w-xs">
                <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input type="search" name="cari" value="{{ $cari }}" aria-label="Cari fasilitas atau catatan inspeksi"
                       placeholder="Cari fasilitas atau catatan..."
                       class="w-full rounded-lg border border-gray-300 py-2 pr-3 pl-9 text-sm focus:border-brand-600 focus:outline-none">
            </div>

            <select name="fasilitas" aria-label="Filter fasilitas kota"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                <option value="">— Semua fasilitas —</option>
                @foreach ($daftarFasilitas as $fasilitas)
                    <option value="{{ $fasilitas->id_fasilitas }}" @selected($idFasilitas === (string) $fasilitas->id_fasilitas)>
                        {{ $fasilitas->nama_fasilitas }}
                    </option>
                @endforeach
            </select>

            <select name="kondisi" aria-label="Filter kondisi fasilitas"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                <option value="">— Semua kondisi —</option>
                @foreach ($daftarKondisi as $opsiKondisi)
                    <option value="{{ $opsiKondisi }}" @selected($kondisi === $opsiKondisi)>{{ $opsiKondisi }}</option>
                @endforeach
            </select>

            <button type="submit" class="cursor-pointer rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-gray-900">
                Cari
            </button>

            @if ($cari !== '' || $kondisi !== '' || $idFasilitas !== '')
                <a href="{{ route('petugas.inspeksi.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">
                    Reset
                </a>
            @endif
        </form>
    </search>

    <div tabindex="0" role="region" aria-label="Daftar catatan inspeksi fasilitas kota" class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold tracking-wide text-gray-600 uppercase">
                <tr>
                    <th scope="col" class="p-3.5">No</th>
                    <th scope="col" class="p-3.5">Tanggal</th>
                    <th scope="col" class="p-3.5">Fasilitas Kota</th>
                    <th scope="col" class="p-3.5">Kondisi</th>
                    <th scope="col" class="p-3.5">Petugas</th>
                    <th scope="col" class="p-3.5">Catatan Lapangan</th>
                    <th scope="col" class="p-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @php($idPenggunaLogin = (int) auth()->user()->id_user)
                @forelse ($daftarInspeksi as $item)
                    <tr class="transition-colors hover:bg-gray-50/70">
                        <td class="p-3.5 text-gray-500">{{ $daftarInspeksi->firstItem() + $loop->index }}</td>
                        <td class="p-3.5 whitespace-nowrap text-gray-700">
                            {{ $item->tanggal_inspeksi?->format('d M Y') ?? '-' }}
                        </td>
                        <td class="p-3.5">
                            <div class="font-medium text-gray-900">{{ $item->fasilitas?->nama_fasilitas ?? '-' }}</div>
                            <div class="mt-0.5 text-xs text-gray-500">
                                {{ $item->fasilitas?->jenis ?? '-' }}{{ $item->fasilitas?->wilayah ? ' • '.$item->fasilitas->wilayah->nama_wilayah : '' }}
                            </div>
                            @php($tugasFasilitas = $tugasAktifPerFasilitas->get($item->id_fasilitas, collect()))
                            @if ($tugasFasilitas->isNotEmpty())
                                <div class="mt-1 text-xs font-medium text-amber-700">{{ $tugasFasilitas->count() }} tugas aktif Anda di fasilitas ini</div>
                            @endif
                        </td>
                        <td class="p-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\InspeksiFasilitas::warnaKondisi($item->kondisi) }}">
                                {{ $item->kondisi }}
                            </span>
                        </td>
                        <td class="p-3.5 text-gray-700">{{ $item->petugas?->name ?? '-' }}</td>
                        <td class="p-3.5 text-gray-600">{{ \Illuminate\Support\Str::limit($item->catatan, 75) }}</td>
                        <td class="p-3.5">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('petugas.inspeksi.show', $item) }}"
                                   class="rounded-md px-2.5 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-100">
                                    Detail
                                </a>
                                @if ($tugasFasilitas->count() === 1)
                                    <x-petugas.tombol-selesaikan :laporan="$tugasFasilitas->first()" />
                                @endif
                                @if ((int) $item->id_petugas === $idPenggunaLogin)
                                    <a href="{{ route('petugas.inspeksi.edit', $item) }}"
                                       class="rounded-md px-2.5 py-1.5 text-xs font-medium text-brand-700 transition-colors hover:bg-brand-50">
                                        Ubah
                                    </a>
                                    <button type="button"
                                            data-modal-hapus="modal-hapus-inspeksi"
                                            data-hapus-url="{{ route('petugas.inspeksi.destroy', $item) }}"
                                            data-hapus-nama="catatan inspeksi {{ $item->fasilitas?->nama_fasilitas ?? '' }} ({{ $item->tanggal_inspeksi?->format('d M Y') }})"
                                            class="cursor-pointer rounded-md px-2.5 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 hover:text-red-700">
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
