@extends('layouts.app')

@section('title', 'Jadwal Penanganan')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Jadwal Penanganan</h1>
            <p class="mt-1 text-sm text-slate-500 sm:text-base">Susun dan kelola jadwal kunjungan perbaikan lapangan untuk tugas laporan Anda.</p>
        </div>
        <x-button :href="route('petugas.jadwal.create')" variant="primary">
            + Buat Jadwal
        </x-button>
    </div>

    <search>
        <form method="GET" action="{{ route('petugas.jadwal.index') }}"
              class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <div class="relative min-w-[220px] flex-1">
                <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11ZM2 9a7 7 0 1 1 12.452 4.391l3.328 3.329a.75.75 0 1 1-1.06 1.06l-3.329-3.328A7 7 0 0 1 2 9Z" clip-rule="evenodd" />
                </svg>
                <input type="search" name="cari" value="{{ $cari }}" aria-label="Cari tiket, judul laporan, atau rencana tindakan"
                       placeholder="Cari tiket, laporan, atau rencana..."
                       class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2 pr-3.5 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
            </div>

            <select name="status" aria-label="Filter status jadwal"
                    class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
                <option value="">Semua status</option>
                @foreach ($daftarStatus as $opsiStatus)
                    <option value="{{ $opsiStatus }}" @selected($status === $opsiStatus)>{{ $opsiStatus }}</option>
                @endforeach
            </select>

            <input type="date" name="tanggal" value="{{ $tanggal }}" aria-label="Filter tanggal kunjungan"
                   class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">

            <x-button type="submit" variant="primary">Cari</x-button>

            @if ($cari !== '' || $status !== '' || $tanggal !== '')
                <x-button :href="route('petugas.jadwal.index')" variant="neutral">Reset</x-button>
            @endif
        </form>
    </search>

    {{-- Mobile: Stacked Cards (< md) --}}
    <div class="space-y-3 md:hidden">
        @forelse ($daftarJadwal as $item)
            <article class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold tabular-nums text-slate-900">
                        {{ $item->tanggal_kunjungan?->format('d M Y') ?? '–' }}@if ($item->waktu_mulai) &middot; {{ substr((string) $item->waktu_mulai, 0, 5) }} WIB @endif
                    </span>
                    <x-status-badge :status="$item->status" />
                </div>
                @if ($item->laporan)
                    <div class="mt-2 font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $item->laporan->nomor_tiket }}</div>
                    <h2 class="mt-0.5 text-sm font-bold text-slate-900">{{ $item->laporan->judul }}</h2>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $item->laporan->wilayah?->nama_wilayah ?? '–' }} &middot; Est. selesai {{ $item->estimasi_selesai?->format('d M Y') ?? '–' }}</p>
                @endif
                <p class="mt-2 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($item->rencana_tindakan, 100) }}</p>
                <div class="mt-3 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3 text-xs font-semibold">
                    <a href="{{ route('petugas.jadwal.show', $item) }}" class="rounded-lg px-2.5 py-1.5 text-slate-700 hover:bg-slate-100">Detail</a>
                    <a href="{{ route('petugas.jadwal.edit', $item) }}" class="rounded-lg px-2.5 py-1.5 text-teal-700 hover:bg-teal-50">Ubah</a>
                    <x-petugas.tombol-selesaikan :laporan="$item->laporan" />
                    <button type="button"
                            data-modal-hapus="modal-hapus-jadwal"
                            data-hapus-url="{{ route('petugas.jadwal.destroy', $item) }}"
                            data-hapus-nama="jadwal {{ $item->laporan?->nomor_tiket ?? '' }} ({{ $item->tanggal_kunjungan?->format('d M Y') }})"
                            class="cursor-pointer rounded-lg px-2.5 py-1.5 text-rose-600 hover:bg-rose-50">
                        Hapus
                    </button>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-gray-200/80 bg-white p-8 text-center text-sm text-slate-500">
                {{ ($cari !== '' || $status !== '' || $tanggal !== '') ? 'Tidak ada jadwal penanganan yang cocok dengan filter pencarian Anda.' : 'Belum ada jadwal penanganan yang dibuat.' }}
            </div>
        @endforelse
    </div>

    {{-- Desktop: Table (>= md) --}}
    <div tabindex="0" role="region" aria-label="Daftar jadwal penanganan lapangan"
         class="hidden overflow-x-auto rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] md:block">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50/70 text-xs font-semibold text-slate-500">
                <tr>
                    <th scope="col" class="w-12 px-4 py-3">No</th>
                    <th scope="col" class="px-4 py-3">Tanggal Kunjungan</th>
                    <th scope="col" class="px-4 py-3">Estimasi Selesai</th>
                    <th scope="col" class="px-4 py-3">Laporan Terkait</th>
                    <th scope="col" class="px-4 py-3">Status Jadwal</th>
                    <th scope="col" class="px-4 py-3">Rencana Tindakan</th>
                    <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftarJadwal as $item)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-slate-400">{{ $daftarJadwal->firstItem() + $loop->index }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            <div class="font-semibold tabular-nums text-slate-900">{{ $item->tanggal_kunjungan?->format('d M Y') ?? '–' }}</div>
                            @if ($item->waktu_mulai)
                                <div class="mt-0.5 text-xs tabular-nums text-slate-500">Pukul {{ substr((string) $item->waktu_mulai, 0, 5) }} WIB</div>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 tabular-nums text-slate-700">
                            {{ $item->estimasi_selesai?->format('d M Y') ?? '–' }}
                        </td>
                        <td class="px-4 py-3.5">
                            @if ($item->laporan)
                                <div class="font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $item->laporan->nomor_tiket }}</div>
                                <div class="font-semibold text-slate-900">{{ $item->laporan->judul }}</div>
                                <div class="mt-0.5 text-xs text-slate-500">{{ $item->laporan->wilayah?->nama_wilayah ?? '–' }}</div>
                            @else
                                <span class="text-slate-400">&ndash;</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            <x-status-badge :status="$item->status" />
                        </td>
                        <td class="px-4 py-3.5 text-slate-600">{{ \Illuminate\Support\Str::limit($item->rencana_tindakan, 70) }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('petugas.jadwal.show', $item) }}"
                                   class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                                    Detail
                                </a>
                                <a href="{{ route('petugas.jadwal.edit', $item) }}"
                                   class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-teal-700 transition hover:bg-teal-50">
                                    Ubah
                                </a>
                                <x-petugas.tombol-selesaikan :laporan="$item->laporan" />
                                <button type="button"
                                        data-modal-hapus="modal-hapus-jadwal"
                                        data-hapus-url="{{ route('petugas.jadwal.destroy', $item) }}"
                                        data-hapus-nama="jadwal {{ $item->laporan?->nomor_tiket ?? '' }} ({{ $item->tanggal_kunjungan?->format('d M Y') }})"
                                        class="cursor-pointer rounded-lg px-2.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50 hover:text-rose-700">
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
