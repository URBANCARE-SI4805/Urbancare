@extends('layouts.app')

@section('title', 'Detail Konten Edukasi')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.edukasi.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Daftar Konten Edukasi</a>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $edukasi->judul }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-gray-600">
                <span class="rounded-full bg-brand-50 px-2.5 py-0.5 font-semibold text-brand-700">{{ $edukasi->kategori }}</span>
                <span class="rounded-full px-2.5 py-0.5 font-semibold {{ \App\Models\KontenEdukasi::warnaStatus($edukasi->is_terbit) }}">
                    {{ $edukasi->labelStatus() }}
                </span>
                <span>Oleh {{ $edukasi->penulis?->name ?? '-' }}</span>
                <span>&middot;</span>
                <span>{{ ($edukasi->diterbitkan_pada ?? $edukasi->created_at)?->format('d M Y H:i') ?? '-' }}</span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if ($edukasi->is_terbit)
                <a href="{{ route('edukasi.show', $edukasi) }}"
                   class="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    Lihat Halaman Warga
                </a>
            @endif
            <a href="{{ route('admin.edukasi.edit', $edukasi) }}"
               class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                Ubah
            </a>
        </div>
    </div>

    <article class="max-w-4xl space-y-5 rounded-lg border border-gray-200 bg-white p-6">
        @if ($edukasi->gambar_path)
            <img src="{{ asset('storage/'.$edukasi->gambar_path) }}" alt="{{ $edukasi->judul }}" class="max-h-80 w-full rounded-lg object-cover">
        @endif

        @if ($edukasi->ringkasan)
            <p class="rounded-lg bg-gray-50 p-4 text-sm font-medium text-gray-700">{{ $edukasi->ringkasan }}</p>
        @endif

        <div class="whitespace-pre-line text-sm leading-relaxed text-gray-800">{{ $edukasi->isi }}</div>
    </article>
@endsection
