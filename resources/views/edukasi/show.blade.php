@extends('layouts.warga')

@section('title', $edukasi->judul)

@section('content')
    <div class="mb-4">
        <a href="{{ route('edukasi.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Daftar Edukasi</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <article class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 lg:col-span-2">
            <div>
                <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-semibold text-brand-700">{{ $edukasi->kategori }}</span>
                <h1 class="mt-3 text-2xl font-bold text-gray-900">{{ $edukasi->judul }}</h1>
                <p class="mt-2 text-xs text-gray-500">
                    Diterbitkan pada {{ ($edukasi->diterbitkan_pada ?? $edukasi->created_at)?->format('d M Y H:i') ?? '-' }}
                    @if ($edukasi->penulis)
                        &middot; Oleh {{ $edukasi->penulis->name }}
                    @endif
                </p>
            </div>

            @if ($edukasi->gambar_path)
                <img src="{{ asset('storage/'.$edukasi->gambar_path) }}" alt="{{ $edukasi->judul }}" class="max-h-96 w-full rounded-lg object-cover">
            @endif

            @if ($edukasi->ringkasan)
                <p class="rounded-lg border border-brand-100 bg-brand-50/50 p-4 text-sm font-medium text-gray-800">
                    {{ $edukasi->ringkasan }}
                </p>
            @endif

            <div class="whitespace-pre-line text-sm leading-relaxed text-gray-800">{{ $edukasi->isi }}</div>
        </article>

        <aside class="space-y-4">
            <div class="rounded-xl border border-gray-200 bg-white p-5">
                <h2 class="text-base font-semibold text-gray-900">Artikel Terkait</h2>
                @if ($artikelTerkait->isEmpty())
                    <p class="mt-2 text-sm text-gray-500">Belum ada artikel terkait lainnya.</p>
                @else
                    <ul class="mt-3 divide-y divide-gray-100 text-sm">
                        @foreach ($artikelTerkait as $terkait)
                            <li class="py-3 first:pt-0 last:pb-0">
                                <a href="{{ route('edukasi.show', $terkait) }}" class="font-medium text-gray-900 hover:text-brand-700 hover:underline">
                                    {{ $terkait->judul }}
                                </a>
                                <div class="mt-0.5 text-xs text-gray-500">
                                    {{ ($terkait->diterbitkan_pada ?? $terkait->created_at)?->format('d M Y') ?? '-' }}
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </aside>
    </div>
@endsection
