@extends('layouts.app')

@section('title', 'Verifikasi Laporan')

@section('content')
    <?php $sedangDisaring = $cari !== '' || $idKategori !== '' || $idKecamatan !== ''; ?>

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Verifikasi Laporan</h1>
            <p class="mt-1 text-sm text-slate-500">Laporan yang menunggu verifikasi, yang paling lama menunggu di atas.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 rounded-full bg-teal-50 px-3.5 py-1.5 text-xs font-bold tabular-nums text-teal-800 ring-1 ring-teal-200/70">
            <span class="h-1.5 w-1.5 rounded-full bg-teal-600" aria-hidden="true"></span>
            Menunggu Verifikasi &middot; {{ $daftarLaporan->total() }}
        </span>
    </div>

    {{-- Filter Toolbar --}}
    <form method="GET" action="{{ route('admin.verifikasi.index') }}"
          class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <input type="text" name="cari" value="{{ $cari }}" placeholder="Cari judul atau nomor tiket..."
               class="min-h-[44px] min-w-[240px] flex-1 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">

        <select name="kategori" class="min-h-[44px] rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm font-medium text-slate-700 focus:border-teal-600 focus:bg-white focus:outline-none">
            <option value="">Semua kategori</option>
            @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->id_kategori }}" @selected($idKategori === (string) $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
            @endforeach
        </select>

        <select name="kecamatan" class="min-h-[44px] rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm font-medium text-slate-700 focus:border-teal-600 focus:bg-white focus:outline-none">
            <option value="">Semua kecamatan</option>
            @foreach ($daftarKecamatan as $kecamatan)
                <option value="{{ $kecamatan->id_wilayah }}" @selected($idKecamatan === (string) $kecamatan->id_wilayah)>{{ $kecamatan->nama_wilayah }}</option>
            @endforeach
        </select>

        <x-button type="submit" variant="primary">Cari</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('admin.verifikasi.index')" variant="neutral">Reset</x-button>
        @endif
    </form>

    @if ($daftarLaporan->isEmpty())
        <x-empty-state
            :judul="$sedangDisaring ? 'Tidak ada laporan yang cocok dengan filter.' : 'Tidak ada laporan yang menunggu verifikasi.'"
            :deskripsi="$sedangDisaring ? 'Coba ubah kata kunci atau reset filter yang aktif.' : 'Semua laporan masuk sudah ditinjau.'" />
    @else
        {{-- 4-Column Validation Queue Card Grid --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($daftarLaporan as $laporan)
                <article class="flex flex-col justify-between rounded-2xl border border-gray-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition hover:border-teal-300">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold tabular-nums text-teal-700">{{ $laporan->nomor_tiket }}</span>
                            <span class="shrink-0 whitespace-nowrap rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                {{ $laporan->created_at?->diffForHumans() ?? '-' }}
                            </span>
                        </div>

                        <h2 class="mt-3 line-clamp-2 min-h-[2.75rem] text-[15px] font-bold leading-snug text-slate-900">
                            {{ $laporan->judul }}
                        </h2>

                        <dl class="mt-3 space-y-1.5 border-t border-slate-100 pt-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="shrink-0 text-slate-400">Pelapor</dt>
                                <dd class="truncate font-medium text-slate-700">{{ $laporan->pelapor?->name ?? '-' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="shrink-0 text-slate-400">Wilayah</dt>
                                <dd class="truncate text-slate-600">{{ $laporan->wilayah?->nama_wilayah ?? '-' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-slate-100 pt-3">
                        <span class="truncate text-xs font-medium text-slate-500">{{ $laporan->kategori?->nama_kategori ?? '-' }}</span>
                        <x-button :href="route('admin.verifikasi.show', $laporan)" size="sm">Periksa</x-button>
                    </div>
                </article>
            @endforeach
        </div>

        <x-pagination :paginator="$daftarLaporan" />
    @endif
@endsection
