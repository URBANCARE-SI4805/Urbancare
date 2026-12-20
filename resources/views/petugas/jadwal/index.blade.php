@extends('layouts.app')

@section('title', 'Jadwal Penanganan')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Jadwal Penanganan</h1>
            <p class="mt-0.5 text-sm text-gray-600">Susun dan kelola jadwal kunjungan perbaikan lapangan untuk tugas laporan Anda.</p>
        </div>
        <a href="{{ route('petugas.jadwal.create') }}"
           class="inline-flex items-center gap-1.5 rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-brand-700">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 0 0-1.5 0v4.5h-4.5a.75.75 0 0 0 0 1.5h4.5v4.5a.75.75 0 0 0 1.5 0v-4.5h4.5a.75.75 0 0 0 0-1.5h-4.5v-4.5Z" />
            </svg>
            Buat Jadwal
        </a>
    </div>

    <search>
        <form method="GET" action="{{ route('petugas.jadwal.index') }}" class="mb-4 flex flex-wrap items-center gap-2 rounded-xl border border-gray-200 bg-white p-3.5 shadow-xs">
            <div class="relative w-full sm:max-w-xs">
                <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input type="search" name="cari" value="{{ $cari }}" aria-label="Cari tiket, judul laporan, atau rencana tindakan"
                       placeholder="Cari tiket, laporan, atau rencana..."
                       class="w-full rounded-lg border border-gray-300 py-2 pr-3 pl-9 text-sm focus:border-brand-600 focus:outline-none">
            </div>

            <select name="status" aria-label="Filter status jadwal"
                    class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                <option value="">— Semua status —</option>
                @foreach ($daftarStatus as $opsiStatus)
                    <option value="{{ $opsiStatus }}" @selected($status === $opsiStatus)>{{ $opsiStatus }}</option>
                @endforeach
            </select>

            <input type="date" name="tanggal" value="{{ $tanggal }}" aria-label="Filter tanggal kunjungan"
                   class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">

            <button type="submit" class="cursor-pointer rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-gray-900">
                Cari
            </button>

            @if ($cari !== '' || $status !== '' || $tanggal !== '')
                <a href="{{ route('petugas.jadwal.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">
                    Reset
                </a>
            @endif
        </form>
    </search>

    <div tabindex="0" role="region" aria-label="Daftar jadwal penanganan lapangan" class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-xs">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-xs font-semibold tracking-wide text-gray-600 uppercase">
                <tr>
                    <th scope="col" class="p-3.5">No</th>
                    <th scope="col" class="p-3.5">Tanggal Kunjungan</th>
                    <th scope="col" class="p-3.5">Estimasi Selesai</th>
                    <th scope="col" class="p-3.5">Laporan Terkait</th>
                    <th scope="col" class="p-3.5">Status Jadwal</th>
                    <th scope="col" class="p-3.5">Rencana Tindakan</th>
                    <th scope="col" class="p-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarJadwal as $item)
                    <tr class="transition-colors hover:bg-gray-50/70">
                        <td class="p-3.5 text-gray-500">{{ $daftarJadwal->firstItem() + $loop->index }}</td>
                        <td class="p-3.5 whitespace-nowrap">
                            <div class="font-medium text-gray-900">{{ $item->tanggal_kunjungan?->format('d M Y') ?? '-' }}</div>
                            @if ($item->waktu_mulai)
                                <div class="mt-0.5 text-xs text-gray-500">Pukul {{ substr((string) $item->waktu_mulai, 0, 5) }} WIB</div>
                            @endif
                        </td>
                        <td class="p-3.5 whitespace-nowrap text-gray-700">
                            {{ $item->estimasi_selesai?->format('d M Y') ?? '-' }}
                        </td>
                        <td class="p-3.5">
                            @if ($item->laporan)
                                <div class="font-mono text-xs text-gray-500">{{ $item->laporan->nomor_tiket }}</div>
                                <div class="font-medium text-gray-900">{{ $item->laporan->judul }}</div>
                                <div class="mt-0.5 text-xs text-gray-500">{{ $item->laporan->wilayah?->nama_wilayah ?? '-' }}</div>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="p-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\JadwalPenanganan::warnaStatus($item->status) }}">
                                {{ $item->status }}
                            </span>
                        </td>
                        <td class="p-3.5 text-gray-600">{{ \Illuminate\Support\Str::limit($item->rencana_tindakan, 70) }}</td>
                        <td class="p-3.5">
                            <div class="flex items-center justify-center gap-1.5">
                                <a href="{{ route('petugas.jadwal.show', $item) }}"
                                   class="rounded-md px-2.5 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-100">
                                    Detail
                                </a>
                                <a href="{{ route('petugas.jadwal.edit', $item) }}"
                                   class="rounded-md px-2.5 py-1.5 text-xs font-medium text-brand-700 transition-colors hover:bg-brand-50">
                                    Ubah
                                </a>
                                <x-petugas.tombol-selesaikan :laporan="$item->laporan" />
                                <button type="button"
                                        data-modal-hapus="modal-hapus-jadwal"
                                        data-hapus-url="{{ route('petugas.jadwal.destroy', $item) }}"
                                        data-hapus-nama="jadwal {{ $item->laporan?->nomor_tiket ?? '' }} ({{ $item->tanggal_kunjungan?->format('d M Y') }})"
                                        class="cursor-pointer rounded-md px-2.5 py-1.5 text-xs font-medium text-red-600 transition-colors hover:bg-red-50 hover:text-red-700">
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-gray-500">
                            @if ($cari !== '' || $status !== '' || $tanggal !== '')
                                Tidak ada jadwal penanganan yang cocok dengan filter pencarian Anda.
                            @else
                                Belum ada jadwal penanganan yang dibuat.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftarJadwal->links() }}</div>

    <x-modal-hapus id="modal-hapus-jadwal" judul="Hapus Jadwal Penanganan" />
@endsection
