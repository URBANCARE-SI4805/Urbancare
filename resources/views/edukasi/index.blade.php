@extends('layouts.warga')

@section('title', 'Edukasi Fasilitas Kota')

@section('content')
    @php($sedangDisaring = $cari !== '' || $kategori !== '')

    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Edukasi Fasilitas Kota</h1>
        <p class="mt-1 text-sm text-slate-500 sm:text-base">
            Baca panduan dan tips menjaga kebersihan, keamanan, serta keawetan fasilitas publik di lingkungan kota.
        </p>
    </div>

    <form method="GET" action="{{ route('edukasi.index') }}"
          class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari judul atau topik edukasi..."
            class="min-h-[44px] min-w-[220px] flex-1 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none"
        >

        <select name="kategori" class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua kategori</option>
            @foreach ($daftarKategori as $opsiKategori)
                <option value="{{ $opsiKategori }}" @selected($kategori === $opsiKategori)>{{ $opsiKategori }}</option>
            @endforeach
        </select>

        <x-button type="submit" variant="primary">Cari</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('edukasi.index')" variant="neutral">Reset</x-button>
        @endif
    </form>

    @if ($daftarEdukasi->isEmpty())
        @if ($sedangDisaring)
            <x-empty-state judul="Tidak ada konten edukasi yang cocok dengan kata kunci atau kategori tersebut." />
        @else
            <x-empty-state judul="Belum ada konten edukasi yang diterbitkan." />
        @endif
    @else
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($daftarEdukasi as $edukasi)
                <article class="flex flex-col overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition hover:border-teal-300">
                    @if ($edukasi->gambar_path)
                        <img src="{{ asset('storage/'.$edukasi->gambar_path) }}" alt="{{ $edukasi->judul }}" class="h-44 w-full object-cover">
                    @endif
                    <div class="flex flex-1 flex-col p-6">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="rounded-full bg-teal-50 px-2.5 py-0.5 font-semibold text-teal-700">{{ $edukasi->kategori }}</span>
                            <span class="tabular-nums text-slate-400">{{ ($edukasi->diterbitkan_pada ?? $edukasi->created_at)?->format('d M Y') ?? '-' }}</span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold leading-snug text-slate-900">
                            <a href="{{ route('edukasi.show', $edukasi) }}" class="hover:text-teal-700 hover:underline">
                                {{ $edukasi->judul }}
                            </a>
                        </h2>
                        <p class="mt-2 flex-1 text-sm leading-relaxed text-slate-600">
                            {{ \Illuminate\Support\Str::limit($edukasi->ringkasan ?: $edukasi->isi, 130) }}
                        </p>
                        <div class="mt-4 border-t border-slate-100 pt-3">
                            <a href="{{ route('edukasi.show', $edukasi) }}" class="text-sm font-semibold text-teal-700 hover:underline">
                                Baca selengkapnya &rarr;
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <x-pagination :paginator="$daftarEdukasi" />
    @endif
@endsection
