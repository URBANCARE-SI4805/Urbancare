@extends('layouts.warga')

@section('title', 'Edukasi Fasilitas Kota')

@section('content')
    @php($sedangDisaring = $cari !== '' || $kategori !== '')

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Edukasi Fasilitas Kota</h1>
        <p class="mt-1 text-sm text-gray-600">
            Baca panduan dan tips menjaga kebersihan, keamanan, serta keawetan fasilitas publik di lingkungan kota.
        </p>
    </div>

    <form method="GET" action="{{ route('edukasi.index') }}" class="mb-6 flex flex-wrap items-center gap-2">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari judul atau topik edukasi..."
            class="w-full max-w-sm rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >

        <select name="kategori" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">Semua kategori</option>
            @foreach ($daftarKategori as $opsiKategori)
                <option value="{{ $opsiKategori }}" @selected($kategori === $opsiKategori)>{{ $opsiKategori }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Cari</button>
        @if ($sedangDisaring)
            <a href="{{ route('edukasi.index') }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                Reset
            </a>
        @endif
    </form>

    @if ($daftarEdukasi->isEmpty())
        <div class="rounded-xl border border-gray-200 bg-white p-10 text-center text-sm text-gray-500">
            @if ($sedangDisaring)
                Tidak ada konten edukasi yang cocok dengan kata kunci atau kategori tersebut.
            @else
                Belum ada konten edukasi yang diterbitkan.
            @endif
        </div>
    @else
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($daftarEdukasi as $edukasi)
                <article class="flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white transition hover:border-brand-300">
                    @if ($edukasi->gambar_path)
                        <img src="{{ asset('storage/'.$edukasi->gambar_path) }}" alt="{{ $edukasi->judul }}" class="h-44 w-full object-cover">
                    @endif
                    <div class="flex flex-1 flex-col p-5">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-semibold text-brand-700">{{ $edukasi->kategori }}</span>
                            <span class="text-gray-500">{{ ($edukasi->diterbitkan_pada ?? $edukasi->created_at)?->format('d M Y') ?? '-' }}</span>
                        </div>
                        <h2 class="mt-3 text-lg font-bold text-gray-900">
                            <a href="{{ route('edukasi.show', $edukasi) }}" class="hover:text-brand-700 hover:underline">
                                {{ $edukasi->judul }}
                            </a>
                        </h2>
                        <p class="mt-2 flex-1 text-sm text-gray-600">
                            {{ \Illuminate\Support\Str::limit($edukasi->ringkasan ?: $edukasi->isi, 130) }}
                        </p>
                        <div class="mt-4 pt-3 border-t border-gray-100">
                            <a href="{{ route('edukasi.show', $edukasi) }}" class="text-sm font-semibold text-brand-700 hover:underline">
                                Baca selengkapnya &rarr;
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $daftarEdukasi->links() }}</div>
    @endif
@endsection
