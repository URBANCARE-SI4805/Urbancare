@extends('layouts.app')

@section('title', 'Rekap & Semua Laporan')

@section('content')
    @php
        $queryAktif = array_filter($filter, fn ($nilai) => $nilai !== '');
        $sedangDisaring = $queryAktif !== [];
    @endphp

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Rekap &amp; Semua Laporan</h1>
            <p class="mt-0.5 text-sm text-gray-600">Saring laporan berdasarkan periode, status, kategori, dan wilayah, lalu ekspor hasilnya ke berkas CSV.</p>
        </div>

        <a href="{{ route('admin.laporan.ekspor', $queryAktif) }}"
           class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
            Ekspor CSV ({{ $ringkasan['total'] }})
        </a>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Total Rekap</div>
            <div class="mt-2 text-2xl font-bold text-gray-900">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Menunggu Verifikasi</div>
            <div class="mt-2 text-2xl font-bold text-gray-700">{{ $ringkasan['menunggu'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Dalam Penanganan</div>
            <div class="mt-2 text-2xl font-bold text-blue-700">{{ $ringkasan['berjalan'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Selesai</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $ringkasan['selesai'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Ditolak</div>
            <div class="mt-2 text-2xl font-bold text-red-700">{{ $ringkasan['ditolak'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.laporan.index') }}" class="mb-4 space-y-3 rounded-lg border border-gray-200 bg-white p-4">
        <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="cari" class="mb-1 block text-xs font-medium text-gray-600">Cari Tiket / Judul / Lokasi / Nama</label>
                <input
                    id="cari"
                    type="text"
                    name="cari"
                    value="{{ $filter['cari'] }}"
                    placeholder="Contoh: URB-2026-0001 atau Jl. Dago"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                >
            </div>

            <div>
                <label for="status" class="mb-1 block text-xs font-medium text-gray-600">Status Laporan</label>
                <select id="status" name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                    <option value="">Semua status</option>
                    @foreach ($daftarStatus as $opsiStatus)
                        <option value="{{ $opsiStatus->id_status }}" @selected($filter['status'] === (string) $opsiStatus->id_status)>
                            {{ $opsiStatus->nama_status }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="kategori" class="mb-1 block text-xs font-medium text-gray-600">Kategori Masalah</label>
                <select id="kategori" name="kategori" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                    <option value="">Semua kategori</option>
                    @foreach ($daftarKategori as $opsiKategori)
                        <option value="{{ $opsiKategori->id_kategori }}" @selected($filter['kategori'] === (string) $opsiKategori->id_kategori)>
                            {{ $opsiKategori->nama_kategori }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="kecamatan" class="mb-1 block text-xs font-medium text-gray-600">Kecamatan</label>
                <select id="kecamatan" name="kecamatan" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                    <option value="">Semua kecamatan</option>
                    @foreach ($daftarKecamatan as $opsiKecamatan)
                        <option value="{{ $opsiKecamatan->id_wilayah }}" @selected($filter['kecamatan'] === (string) $opsiKecamatan->id_wilayah)>
                            {{ $opsiKecamatan->nama_wilayah }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="kelurahan" class="mb-1 block text-xs font-medium text-gray-600">Kelurahan</label>
                <select id="kelurahan" name="kelurahan" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                    <option value="">Semua kelurahan</option>
                    @foreach ($daftarKelurahan as $opsiKelurahan)
                        <option value="{{ $opsiKelurahan->id_wilayah }}" @selected($filter['kelurahan'] === (string) $opsiKelurahan->id_wilayah)>
                            {{ $opsiKelurahan->nama_wilayah }}@if ($opsiKelurahan->induk) ({{ $opsiKelurahan->induk->nama_wilayah }})@endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="tanggal_mulai" class="mb-1 block text-xs font-medium text-gray-600">Periode Dari</label>
                <input
                    id="tanggal_mulai"
                    type="date"
                    name="tanggal_mulai"
                    value="{{ $filter['tanggal_mulai'] }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                >
            </div>

            <div>
                <label for="tanggal_selesai" class="mb-1 block text-xs font-medium text-gray-600">Periode Sampai</label>
                <input
                    id="tanggal_selesai"
                    type="date"
                    name="tanggal_selesai"
                    value="{{ $filter['tanggal_selesai'] }}"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                >
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900">
                    Terapkan Filter
                </button>
                @if ($sedangDisaring)
                    <a href="{{ route('admin.laporan.index') }}"
                       class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        Reset
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    <th class="p-3">No</th>
                    <th class="p-3">Tiket &amp; Judul</th>
                    <th class="p-3">Kategori &amp; Wilayah</th>
                    <th class="p-3">Pelapor / Petugas</th>
                    <th class="p-3">Status &amp; Prioritas</th>
                    <th class="p-3">Tanggal</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarLaporan as $laporan)
                    <tr>
                        <td class="p-3 text-gray-600">{{ $daftarLaporan->firstItem() + $loop->index }}</td>
                        <td class="p-3">
                            <a href="{{ route('admin.laporan.show', $laporan) }}" class="font-mono text-xs font-semibold text-brand-700 hover:underline">
                                {{ $laporan->nomor_tiket }}
                            </a>
                            <div class="mt-0.5 font-medium text-gray-900">{{ $laporan->judul }}</div>
                            <div class="text-xs text-gray-500">{{ \Illuminate\Support\Str::limit($laporan->alamat_lokasi, 60) }}</div>
                        </td>
                        <td class="p-3">
                            <div class="font-medium text-gray-800">{{ $laporan->kategori?->nama_kategori ?? '-' }}</div>
                            <div class="text-xs text-gray-500">
                                {{ $laporan->wilayah?->nama_wilayah ?? '-' }}@if ($laporan->wilayah?->induk), {{ $laporan->wilayah->induk->nama_wilayah }}@endif
                            </div>
                        </td>
                        <td class="p-3">
                            <div class="text-gray-900">{{ $laporan->pelapor?->name ?? '-' }}</div>
                            <div class="text-xs text-gray-500">Petugas: {{ $laporan->petugas?->name ?? 'Belum ditugaskan' }}</div>
                        </td>
                        <td class="p-3">
                            <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $laporan->id_status) }}">
                                {{ $laporan->status?->nama_status ?? '-' }}
                            </span>
                            <div class="mt-1 text-xs text-gray-500">
                                Prioritas: {{ $laporan->prioritas?->nama_prioritas ?? '-' }}
                            </div>
                        </td>
                        <td class="whitespace-nowrap p-3 text-xs text-gray-600">
                            {{ $laporan->created_at?->format('d-m-Y') ?? '-' }}
                        </td>
                        <td class="p-3 text-center">
                            <a href="{{ route('admin.laporan.show', $laporan) }}" class="font-medium text-brand-700 hover:underline">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-gray-500">
                            @if ($sedangDisaring)
                                Tidak ada laporan yang cocok dengan filter periode, status, kategori, atau wilayah tersebut.
                            @else
                                Belum ada data laporan yang tercatat.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftarLaporan->links() }}</div>
@endsection
