@extends('layouts.app')

@section('title', 'Riwayat Aktivitas Sistem')

@section('content')
    <?php $sedangDisaring = $cari !== '' || $status !== '' || $peran !== '' || $tanggalMulai !== '' || $tanggalSelesai !== ''; ?>

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Riwayat Aktivitas Sistem</h1>
        <p class="mt-1 text-sm text-slate-500">Pantau jejak kronologis setiap perubahan status dan aktivitas penanganan laporan fasilitas kota.</p>
    </div>

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <x-kpi-card label="Total Aktivitas Tercatat" :value="$ringkasan['total']" />
        <x-kpi-card label="Aktivitas Hari Ini" :value="$ringkasan['hari_ini']" :accent="true" />
        <x-kpi-card label="Laporan Memiliki Riwayat" :value="$ringkasan['laporan_tercatat']" />
        <x-kpi-card label="Catatan Penyelesaian" :value="$ringkasan['status_selesai']" />
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
        <form method="GET" action="{{ route('admin.riwayat.index') }}" class="flex flex-wrap items-end gap-2.5 border-b border-slate-100 p-4">
            <div class="min-w-[200px] flex-1">
                <label for="cari" class="mb-1 block text-xs font-medium text-slate-600">Cari Tiket / Judul / Pelaku / Catatan</label>
                <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Contoh: URB-2026-0001 atau nama pelaku..."
                       class="w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm focus:border-teal-600 focus:bg-white focus:outline-none">
            </div>
            <div>
                <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                <select id="status" name="status" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    <option value="">Semua status</option>
                    @foreach ($daftarStatus as $opsiStatus)
                        <option value="{{ $opsiStatus->id_status }}" @selected($status === (string) $opsiStatus->id_status)>{{ $opsiStatus->nama_status }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="peran" class="mb-1 block text-xs font-medium text-slate-600">Peran Pelaku</label>
                <select id="peran" name="peran" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
                    <option value="">Semua peran</option>
                    @foreach ($daftarPeran as $kodePeran => $labelPeran)
                        <option value="{{ $kodePeran }}" @selected($peran === $kodePeran)>{{ $labelPeran }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tanggal_mulai" class="mb-1 block text-xs font-medium text-slate-600">Dari Tanggal</label>
                <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ $tanggalMulai }}"
                       class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
            </div>
            <div>
                <label for="tanggal_selesai" class="mb-1 block text-xs font-medium text-slate-600">Sampai Tanggal</label>
                <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ $tanggalSelesai }}"
                       class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm focus:border-teal-600 focus:outline-none">
            </div>
            <div class="flex items-center gap-2">
                <x-button type="submit" size="sm">Filter</x-button>
                @if ($sedangDisaring)
                    <x-button :href="route('admin.riwayat.index')" variant="neutral" size="sm">Reset</x-button>
                @endif
            </div>
        </form>

        @if ($daftarRiwayat->isEmpty())
            <div class="p-12 text-center text-sm text-slate-500">
                {{ $sedangDisaring ? 'Tidak ada riwayat aktivitas yang cocok dengan filter atau pencarian tersebut.' : 'Belum ada riwayat aktivitas sistem yang tercatat.' }}
            </div>
        @else
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($daftarRiwayat as $riwayat)
                    <article class="p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs tabular-nums text-slate-400">{{ $riwayat->created_at?->format('d-m-Y H:i') ?? '-' }}</span>
                            <x-status-badge :status="$riwayat->status?->nama_status ?? '-'" />
                        </div>
                        @if ($riwayat->laporan)
                            <a href="{{ route('admin.riwayat.show', $riwayat->laporan) }}" class="mt-1 block text-sm font-semibold text-slate-900 hover:text-teal-700">
                                {{ $riwayat->laporan->judul }}
                            </a>
                        @endif
                        <p class="mt-1 text-xs text-slate-600">{{ $riwayat->catatan ?: '-' }}</p>
                        <div class="mt-2 flex items-center justify-between text-xs text-slate-500">
                            <span>{{ $riwayat->user?->name ?? '-' }} ({{ $riwayat->labelPeranPelaku() }})</span>
                            @if ($riwayat->laporan)
                                <a href="{{ route('admin.riwayat.show', $riwayat->laporan) }}" class="font-semibold text-teal-700">Timeline &rarr;</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500">
                        <tr>
                            <th class="w-14 px-4 py-3.5 text-center">No</th>
                            <th class="px-4 py-3.5">Waktu</th>
                            <th class="px-4 py-3.5">Laporan</th>
                            <th class="px-4 py-3.5">Status</th>
                            <th class="px-4 py-3.5">Pelaku</th>
                            <th class="px-4 py-3.5">Catatan Aktivitas</th>
                            <th class="px-6 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($daftarRiwayat as $riwayat)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-4 text-center text-slate-400 tabular-nums">{{ $daftarRiwayat->firstItem() + $loop->index }}</td>
                                <td class="whitespace-nowrap px-4 py-4 text-xs tabular-nums text-slate-500">{{ $riwayat->created_at?->format('d-m-Y H:i') ?? '-' }}</td>
                                <td class="px-4 py-4">
                                    @if ($riwayat->laporan)
                                        <a href="{{ route('admin.riwayat.show', $riwayat->laporan) }}" class="font-mono text-xs font-semibold text-teal-700 hover:underline">{{ $riwayat->laporan->nomor_tiket }}</a>
                                        <div class="mt-0.5 font-semibold text-slate-900">{{ $riwayat->laporan->judul }}</div>
                                    @else
                                        <span class="text-slate-400">Laporan tidak tersedia</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4"><x-badge-status :status="$riwayat->status?->nama_status ?? '-'" /></td>
                                <td class="px-4 py-4">
                                    <div class="font-medium text-slate-900">{{ $riwayat->user?->name ?? '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $riwayat->labelPeranPelaku() }}</div>
                                </td>
                                <td class="px-4 py-4 text-slate-600">{{ $riwayat->catatan ?: '-' }}</td>
                                <td class="whitespace-nowrap px-6 py-4 text-center text-xs font-semibold">
                                    @if ($riwayat->laporan)
                                        <a href="{{ route('admin.riwayat.show', $riwayat->laporan) }}" class="text-teal-700 hover:underline">Timeline</a>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-pagination :paginator="$daftarRiwayat" />
@endsection
