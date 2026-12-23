@extends('layouts.warga')

@section('title', 'Detail Aspirasi & Saran')

@section('content')
    <div class="mb-6">
        <a href="{{ route('warga.aspirasi.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke Aspirasi Saya</a>
        <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $aspirasi->judul }}</h1>
            <span class="rounded-full bg-white px-2.5 py-0.5 text-xs font-semibold text-slate-700 ring-1 ring-slate-200">{{ $aspirasi->jenis }}</span>
            <x-status-badge :status="$aspirasi->status" />
        </div>
        <p class="mt-1 text-xs tabular-nums text-slate-500">Dikirim pada {{ $aspirasi->created_at?->format('d M Y H:i') ?? '–' }}</p>
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        {{-- Kiri (7 kolom): Isi aspirasi warga --}}
        <section class="min-w-0 rounded-2xl border border-gray-200/80 bg-white p-6 text-sm shadow-[0_1px_2px_rgba(0,0,0,0.04)] xl:col-span-7">
            <dl class="mb-5 grid gap-4 border-b border-slate-100 pb-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium text-slate-400">Jenis Masukan</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $aspirasi->jenis }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Wilayah</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">
                        {{ $aspirasi->wilayah?->nama_wilayah ?? 'Umum / Seluruh Kota' }}
                        @if ($aspirasi->wilayah?->induk)
                            ({{ $aspirasi->wilayah->induk->nama_wilayah }})
                        @endif
                    </dd>
                </div>
            </dl>

            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Isi Aspirasi / Saran</div>
                <p class="mt-2 max-w-[75ch] whitespace-pre-line leading-relaxed text-slate-800">{{ $aspirasi->isi }}</p>
            </div>
        </section>

        {{-- Kanan (5 kolom): Tanggapan resmi admin --}}
        <section class="min-w-0 rounded-2xl border border-gray-200/80 bg-white p-6 text-sm shadow-[0_1px_2px_rgba(0,0,0,0.04)] xl:col-span-5 xl:self-start">
            <h2 class="text-base font-bold text-slate-900">Tanggapan Resmi Admin</h2>

            @if ($aspirasi->tanggapan_admin)
                <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-800">
                        <span class="font-semibold">{{ $aspirasi->adminPenanggap?->name ?? 'Admin UrbanCare' }}</span>
                        <time class="tabular-nums">{{ $aspirasi->ditanggapi_pada?->format('d M Y H:i') ?? '–' }}</time>
                    </div>
                    <p class="whitespace-pre-line leading-relaxed text-emerald-950">{{ $aspirasi->tanggapan_admin }}</p>
                </div>
            @else
                <p class="mt-3 text-slate-500">Aspirasi Anda sedang menunggu peninjauan dan tanggapan resmi dari admin.</p>
            @endif
        </section>
    </div>
@endsection
