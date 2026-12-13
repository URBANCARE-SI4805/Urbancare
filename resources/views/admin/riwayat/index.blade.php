@extends('layouts.app')

@section('title', 'Riwayat Aktivitas Sistem')

@section('content')
    @php
        $sedangDisaring = $cari !== '' || $status !== '' || $peran !== '' || $tanggalMulai !== '' || $tanggalSelesai !== '';
    @endphp

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Riwayat Aktivitas Sistem</h1>
        <p class="mt-0.5 text-sm text-gray-600">Pantau jejak kronologis setiap perubahan status dan aktivitas penanganan laporan fasilitas kota.</p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Total Aktivitas Tercatat</div>
            <div class="mt-2 text-2xl font-bold text-gray-900">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Aktivitas Hari Ini</div>
            <div class="mt-2 text-2xl font-bold text-brand-700">{{ $ringkasan['hari_ini'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Laporan Memiliki Riwayat</div>
            <div class="mt-2 text-2xl font-bold text-indigo-700">{{ $ringkasan['laporan_tercatat'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Catatan Penyelesaian</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $ringkasan['status_selesai'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.riwayat.index') }}" class="mb-4 flex flex-wrap items-end gap-2 rounded-lg border border-gray-200 bg-white p-4">
        <div class="min-w-[200px] flex-1">
            <label for="cari" class="mb-1 block text-xs font-medium text-gray-600">Cari Tiket / Judul / Pelaku / Catatan</label>
            <input
                id="cari"
                type="text"
                name="cari"
                value="{{ $cari }}"
                placeholder="Contoh: URB-2026-0001 atau nama pelaku..."
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
        </div>

        <div>
            <label for="status" class="mb-1 block text-xs font-medium text-gray-600">Status</label>
            <select id="status" name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                <option value="">Semua status</option>
                @foreach ($daftarStatus as $opsiStatus)
                    <option value="{{ $opsiStatus->id_status }}" @selected($status === (string) $opsiStatus->id_status)>
                        {{ $opsiStatus->nama_status }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="peran" class="mb-1 block text-xs font-medium text-gray-600">Peran Pelaku</label>
            <select id="peran" name="peran" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                <option value="">Semua peran</option>
                @foreach ($daftarPeran as $kodePeran => $labelPeran)
                    <option value="{{ $kodePeran }}" @selected($peran === $kodePeran)>{{ $labelPeran }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="tanggal_mulai" class="mb-1 block text-xs font-medium text-gray-600">Dari Tanggal</label>
            <input
                id="tanggal_mulai"
                type="date"
                name="tanggal_mulai"
                value="{{ $tanggalMulai }}"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
        </div>

        <div>
            <label for="tanggal_selesai" class="mb-1 block text-xs font-medium text-gray-600">Sampai Tanggal</label>
            <input
                id="tanggal_selesai"
                type="date"
                name="tanggal_selesai"
                value="{{ $tanggalSelesai }}"
                class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
        </div>

        <div class="flex items-center gap-2">
            <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900">Filter</button>
            @if ($sedangDisaring)
                <a href="{{ route('admin.riwayat.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    Reset
                </a>
            @endif
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    <th class="p-3">No</th>
                    <th class="p-3">Waktu</th>
                    <th class="p-3">Laporan</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Pelaku</th>
                    <th class="p-3">Catatan Aktivitas</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarRiwayat as $riwayat)
                    <tr>
                        <td class="p-3 text-gray-600">{{ $daftarRiwayat->firstItem() + $loop->index }}</td>
                        <td class="whitespace-nowrap p-3 text-xs text-gray-600">
                            {{ $riwayat->created_at?->format('d-m-Y H:i') ?? '-' }}
                        </td>
                        <td class="p-3">
                            @if ($riwayat->laporan)
                                <a href="{{ route('admin.riwayat.show', $riwayat->laporan) }}" class="font-mono text-xs font-semibold text-brand-700 hover:underline">
                                    {{ $riwayat->laporan->nomor_tiket }}
                                </a>
                                <div class="mt-0.5 font-medium text-gray-900">{{ $riwayat->laporan->judul }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $riwayat->laporan->kategori?->nama_kategori ?? '-' }}
                                    @if ($riwayat->laporan->wilayah)
                                        &middot; {{ $riwayat->laporan->wilayah->nama_wilayah }}
                                    @endif
                                </div>
                            @else
                                <span class="text-gray-400">Laporan tidak tersedia</span>
                            @endif
                        </td>
                        <td class="p-3">
                            <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $riwayat->id_status) }}">
                                {{ $riwayat->status?->nama_status ?? '-' }}
                            </span>
                        </td>
                        <td class="p-3">
                            <div class="font-medium text-gray-900">{{ $riwayat->user?->name ?? '-' }}</div>
                            <span class="mt-0.5 inline-block rounded-full px-2 py-0.5 text-[11px] font-semibold {{ \App\Models\RiwayatLaporan::warnaPeran($riwayat->user?->role) }}">
                                {{ $riwayat->labelPeranPelaku() }}
                            </span>
                        </td>
                        <td class="p-3 text-gray-700">
                            {{ $riwayat->catatan ?: '-' }}
                        </td>
                        <td class="p-3 text-center">
                            @if ($riwayat->laporan)
                                <a href="{{ route('admin.riwayat.show', $riwayat->laporan) }}" class="font-medium text-brand-700 hover:underline">
                                    Timeline
                                </a>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-gray-500">
                            @if ($sedangDisaring)
                                Tidak ada riwayat aktivitas yang cocok dengan filter atau pencarian tersebut.
                            @else
                                Belum ada riwayat aktivitas sistem yang tercatat.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftarRiwayat->links() }}</div>
@endsection
