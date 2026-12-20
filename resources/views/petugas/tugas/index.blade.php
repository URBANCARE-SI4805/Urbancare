@extends('layouts.app')

@section('title', 'Tugas Saya')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Tugas Saya</h1>
        <p class="mt-1 text-sm text-gray-600">Daftar laporan yang ditugaskan kepada Anda beserta riwayat penanganan.</p>
    </div>

    {{-- Ringkasan status tugas --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <a href="{{ route('petugas.tugas.index', ['status' => \App\Models\StatusLaporan::DITUGASKAN]) }}"
           class="rounded-lg border border-gray-200 bg-white p-5 transition hover:border-brand-300">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-600">Ditugaskan</span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna(\App\Models\StatusLaporan::DITUGASKAN) }}">Ditugaskan</span>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900">{{ $ringkasan['ditugaskan'] }}</p>
        </a>

        <a href="{{ route('petugas.tugas.index', ['status' => \App\Models\StatusLaporan::DIPROSES]) }}"
           class="rounded-lg border border-gray-200 bg-white p-5 transition hover:border-brand-300">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-600">Diproses</span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna(\App\Models\StatusLaporan::DIPROSES) }}">Diproses</span>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900">{{ $ringkasan['diproses'] }}</p>
        </a>

        <a href="{{ route('petugas.tugas.index', ['status' => \App\Models\StatusLaporan::SELESAI]) }}"
           class="rounded-lg border border-gray-200 bg-white p-5 transition hover:border-brand-300">
            <div class="flex items-center justify-between">
                <span class="text-sm font-medium text-gray-600">Selesai</span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna(\App\Models\StatusLaporan::SELESAI) }}">Selesai</span>
            </div>
            <p class="mt-3 text-3xl font-bold text-gray-900">{{ $ringkasan['selesai'] }}</p>
        </a>
    </div>

    {{-- Filter dan pencarian --}}
    <form method="GET" action="{{ route('petugas.tugas.index') }}" class="mb-6 rounded-lg border border-gray-200 bg-white p-4">
        <div class="grid gap-3 md:grid-cols-12">
            <div class="md:col-span-6">
                <label for="cari" class="mb-1 block text-xs font-medium text-gray-700">Cari Tugas</label>
                <input type="text"
                       id="cari"
                       name="cari"
                       value="{{ $filter['cari'] }}"
                       placeholder="Nomor tiket (URB-2026-0001), judul, atau lokasi..."
                       class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            </div>

            <div class="md:col-span-3">
                <label for="status" class="mb-1 block text-xs font-medium text-gray-700">Status</label>
                <select id="status"
                        name="status"
                        class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                    <option value="">Semua Status</option>
                    @foreach ($daftarStatus as $status)
                        <option value="{{ $status->id_status }}" @selected((string) $filter['status'] === (string) $status->id_status)>
                            {{ $status->nama_status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end gap-2 md:col-span-3">
                <button type="submit"
                        class="rounded-md bg-brand-700 px-4 py-2 text-sm font-medium text-white hover:bg-brand-800">
                    Filter
                </button>
                @if ($filter['cari'] !== '' || $filter['status'] !== '')
                    <a href="{{ route('petugas.tugas.index') }}"
                       class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    {{-- Tabel daftar tugas --}}
    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    <th class="p-3">No. Tiket</th>
                    <th class="p-3">Judul &amp; Lokasi</th>
                    <th class="p-3">Kategori</th>
                    <th class="p-3">Wilayah</th>
                    <th class="p-3">Prioritas</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Terakhir Diperbarui</th>
                    <th class="p-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarTugas as $laporan)
                    @php
                        $namaPrioritas = $laporan->prioritas?->nama_prioritas;
                        $warnaPrioritas = match ($namaPrioritas) {
                            'Tinggi' => 'bg-red-100 text-red-700',
                            'Sedang' => 'bg-yellow-100 text-yellow-700',
                            'Rendah' => 'bg-green-100 text-green-700',
                            default => 'bg-gray-100 text-gray-700',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="p-3 font-mono text-xs text-gray-700">{{ $laporan->nomor_tiket }}</td>
                        <td class="p-3">
                            <a href="{{ route('petugas.tugas.show', $laporan) }}" class="font-medium text-brand-700 hover:underline">
                                {{ $laporan->judul }}
                            </a>
                            <p class="mt-0.5 text-xs text-gray-500">{{ $laporan->alamat_lokasi }}</p>
                        </td>
                        <td class="p-3 text-gray-700">{{ $laporan->kategori?->nama_kategori ?? '-' }}</td>
                        <td class="p-3 text-gray-700">
                            {{ $laporan->wilayah?->nama_wilayah ?? '-' }}
                            @if ($laporan->wilayah?->induk)
                                <span class="block text-xs text-gray-500">{{ $laporan->wilayah->induk->nama_wilayah }}</span>
                            @endif
                        </td>
                        <td class="p-3">
                            @if ($namaPrioritas)
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaPrioritas }}">{{ $namaPrioritas }}</span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="p-3">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $laporan->id_status) }}">
                                {{ $laporan->status?->nama_status }}
                            </span>
                        </td>
                        <td class="p-3 text-gray-600">{{ $laporan->updated_at?->diffForHumans() ?? '-' }}</td>
                        <td class="p-3">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('petugas.tugas.show', $laporan) }}"
                                   class="inline-block rounded-lg border border-brand-600 px-3 py-1.5 text-xs font-medium text-brand-700 hover:bg-brand-50">
                                    Detail
                                </a>
                                <x-petugas.tombol-selesaikan :laporan="$laporan" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-6 text-center text-gray-500">
                            Belum ada tugas yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($daftarTugas->hasPages())
        <div class="mt-4">
            {{ $daftarTugas->links() }}
        </div>
    @endif
@endsection
