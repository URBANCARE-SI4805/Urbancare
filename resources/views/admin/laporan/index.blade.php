@extends('layouts.app')

@section('title', 'Rekap & Semua Laporan')

@section('content')
    <?php
        $queryAktif = array_filter($filter, fn ($nilai) => $nilai !== '');
        $sedangDisaring = $queryAktif !== [];
        $filterLanjutanAktif = $filter['kategori'] !== ''
            || $filter['kecamatan'] !== ''
            || $filter['kelurahan'] !== ''
            || $filter['tanggal_mulai'] !== ''
            || $filter['tanggal_selesai'] !== '';
    ?>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Rekap &amp; Semua Laporan</h1>
            <p class="mt-0.5 text-base text-slate-500">Saring laporan berdasarkan periode, status, kategori, dan wilayah, lalu ekspor hasilnya ke berkas CSV.</p>
        </div>

        <x-button :href="route('admin.laporan.ekspor', $queryAktif)" variant="primary">
            Ekspor CSV ({{ $ringkasan['total'] }})
        </x-button>
    </div>

    {{-- Strip Ringkasan 5 Kolom --}}
    <div class="mb-5 grid grid-cols-2 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:grid-cols-5 sm:divide-x sm:divide-y-0">
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Total Rekap</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-teal-700">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Menunggu Verifikasi</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['menunggu'] }}</div>
        </div>
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Dalam Penanganan</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['berjalan'] }}</div>
        </div>
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Selesai</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['selesai'] }}</div>
        </div>
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Ditolak</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['ditolak'] }}</div>
        </div>
    </div>

    {{-- Filter Bar (Utama selalu tampil + Filter Lanjutan dilipat) --}}
    <form method="GET" action="{{ route('admin.laporan.index') }}"
          class="mb-4 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="flex flex-wrap items-center gap-2.5">
            <div class="min-w-[220px] flex-1">
                <label for="cari" class="sr-only">Cari Tiket / Judul / Lokasi / Nama</label>
                <input id="cari" type="text" name="cari" value="{{ $filter['cari'] }}"
                       placeholder="Cari tiket (URB-...), judul, lokasi, atau pelapor..."
                       class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
            </div>

            <div>
                <label for="status" class="sr-only">Status Laporan</label>
                <select id="status" name="status" class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
                    <option value="">Semua status</option>
                    @foreach ($daftarStatus as $opsiStatus)
                        <option value="{{ $opsiStatus->id_status }}" @selected($filter['status'] === (string) $opsiStatus->id_status)>{{ $opsiStatus->nama_status }}</option>
                    @endforeach
                </select>
            </div>

            <x-button type="submit" variant="primary">Terapkan Filter</x-button>

            @if ($sedangDisaring)
                <x-button :href="route('admin.laporan.index')" variant="neutral">Reset</x-button>
            @endif
        </div>

        <details class="group mt-3 border-t border-slate-100 pt-2.5" @if ($filterLanjutanAktif) open @endif>
            <summary class="inline-flex cursor-pointer list-none items-center gap-1.5 text-xs font-semibold text-teal-700 hover:text-teal-800">
                <svg class="h-3.5 w-3.5 transition-transform group-open:rotate-90" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" />
                </svg>
                <span>Filter Lanjutan (Kategori, Wilayah, Periode)</span>
            </summary>
            <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="kategori" class="mb-1 block text-xs font-medium text-slate-600">Kategori Masalah</label>
                    <select id="kategori" name="kategori" class="min-h-[40px] w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
                        <option value="">Semua kategori</option>
                        @foreach ($daftarKategori as $opsiKategori)
                            <option value="{{ $opsiKategori->id_kategori }}" @selected($filter['kategori'] === (string) $opsiKategori->id_kategori)>{{ $opsiKategori->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kecamatan" class="mb-1 block text-xs font-medium text-slate-600">Kecamatan</label>
                    <select id="kecamatan" name="kecamatan" class="min-h-[40px] w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
                        <option value="">Semua kecamatan</option>
                        @foreach ($daftarKecamatan as $opsiKecamatan)
                            <option value="{{ $opsiKecamatan->id_wilayah }}" @selected($filter['kecamatan'] === (string) $opsiKecamatan->id_wilayah)>{{ $opsiKecamatan->nama_wilayah }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="kelurahan" class="mb-1 block text-xs font-medium text-slate-600">Kelurahan</label>
                    <select id="kelurahan" name="kelurahan" class="min-h-[40px] w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
                        <option value="">Semua kelurahan</option>
                        @foreach ($daftarKelurahan as $opsiKelurahan)
                            <option value="{{ $opsiKelurahan->id_wilayah }}" @selected($filter['kelurahan'] === (string) $opsiKelurahan->id_wilayah)>
                                {{ $opsiKelurahan->nama_wilayah }}@if ($opsiKelurahan->induk) ({{ $opsiKelurahan->induk->nama_wilayah }})@endif
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="tanggal_mulai" class="mb-1 block text-xs font-medium text-slate-600">Periode Dari</label>
                    <input id="tanggal_mulai" type="date" name="tanggal_mulai" value="{{ $filter['tanggal_mulai'] }}"
                           class="min-h-[40px] w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
                </div>
                <div>
                    <label for="tanggal_selesai" class="mb-1 block text-xs font-medium text-slate-600">Periode Sampai</label>
                    <input id="tanggal_selesai" type="date" name="tanggal_selesai" value="{{ $filter['tanggal_selesai'] }}"
                           class="min-h-[40px] w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm focus:border-teal-600 focus:outline-none">
                </div>
            </div>
        </details>
    </form>

    @if ($daftarLaporan->isEmpty())
        <x-empty-state
            judul="{{ $sedangDisaring ? 'Tidak ada laporan yang cocok' : 'Belum ada data laporan yang tercatat.' }}"
            deskripsi="{{ $sedangDisaring ? 'Tidak ada laporan yang cocok dengan filter periode, status, kategori, atau wilayah tersebut.' : 'Laporan yang dikirim warga akan tampil di sini.' }}"
        >
            @if ($sedangDisaring)
                <x-button :href="route('admin.laporan.index')" variant="neutral" size="sm">Reset</x-button>
            @endif
        </x-empty-state>
    @else
        {{-- Info Jumlah Hasil (Bahasa Indonesia) --}}
        <div class="mb-2.5 flex items-center justify-between px-1 text-xs font-medium tabular-nums text-slate-500">
            <span>Menampilkan <strong class="text-slate-800">{{ $daftarLaporan->firstItem() }}&ndash;{{ $daftarLaporan->lastItem() }}</strong> dari <strong class="text-slate-800">{{ $daftarLaporan->total() }}</strong> laporan</span>
        </div>

        {{-- Mobile: Stacked Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($daftarLaporan as $laporan)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('admin.laporan.show', $laporan) }}" class="font-mono text-xs font-bold text-teal-700">{{ $laporan->nomor_tiket }}</a>
                        <x-badge-status :status="$laporan->status?->nama_status ?? '-'" />
                    </div>
                    <h3 class="mt-1 text-sm font-semibold text-slate-900">{{ $laporan->judul }}</h3>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $laporan->kategori?->nama_kategori ?? '-' }} &middot; {{ $laporan->wilayah?->nama_wilayah ?? '-' }}</p>
                    <div class="mt-2.5 flex items-center justify-between text-xs text-slate-500">
                        <span>{{ $laporan->pelapor?->name ?? '-' }}</span>
                        <a href="{{ route('admin.laporan.show', $laporan) }}" class="font-semibold text-teal-700">Detail &rarr;</a>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop: Compact Sticky-Header Table (x-table + x-badge-status) --}}
        <div class="hidden md:block">
            <x-table :headers="['No', 'Tiket & Judul', 'Kategori & Wilayah', 'Pelapor / Petugas', 'Prioritas', 'Status', 'Tanggal', 'Aksi']">
                @foreach ($daftarLaporan as $laporan)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="w-12 whitespace-nowrap px-4 py-2.5 text-xs tabular-nums text-slate-400">
                            {{ $daftarLaporan->firstItem() + $loop->index }}
                        </td>
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-2">
                                <a href="{{ route('admin.laporan.show', $laporan) }}" class="font-mono text-xs font-semibold text-teal-700 tabular-nums hover:underline">{{ $laporan->nomor_tiket }}</a>
                                <span class="truncate font-semibold text-slate-900">{{ \Illuminate\Support\Str::limit($laporan->judul, 52) }}</span>
                            </div>
                            <div class="truncate text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($laporan->alamat_lokasi, 60) }}</div>
                        </td>
                        <td class="px-4 py-2.5">
                            <div class="font-medium text-slate-800">{{ $laporan->kategori?->nama_kategori ?? '–' }}</div>
                            <div class="text-xs text-slate-500">{{ $laporan->wilayah?->nama_wilayah ?? '–' }}@if ($laporan->wilayah?->induk), {{ $laporan->wilayah->induk->nama_wilayah }}@endif</div>
                        </td>
                        <td class="px-4 py-2.5">
                            <div class="text-slate-900">{{ $laporan->pelapor?->name ?? '–' }}</div>
                            <div class="text-xs text-slate-500">
                                @if ($laporan->petugas)
                                    {{ $laporan->petugas->name }}
                                @else
                                    <span class="text-slate-400">&ndash;</span>
                                @endif
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-xs font-medium text-slate-700">
                            @if ($laporan->prioritas)
                                {{ $laporan->prioritas->nama_prioritas }}
                            @else
                                <span class="text-slate-400">&ndash;</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5">
                            <x-badge-status :status="$laporan->status?->nama_status ?? '-'" />
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-xs tabular-nums text-slate-500">
                            {{ $laporan->created_at?->format('d-m-Y') ?? '–' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-2.5 text-right text-xs font-semibold">
                            <a href="{{ route('admin.laporan.show', $laporan) }}" class="text-teal-700 hover:underline">Detail</a>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        <x-pagination :paginator="$daftarLaporan" />
    @endif
@endsection
