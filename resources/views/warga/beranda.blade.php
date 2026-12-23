@extends('layouts.warga')

@section('title', 'Beranda')

@section('content')
    <?php
        $langkah = [
            ['Lapor', 'Warga mengisi laporan kerusakan lengkap dengan lokasi dan foto.'],
            ['Diverifikasi Admin', 'Admin memeriksa laporan dan menentukan prioritasnya.'],
            ['Ditangani Petugas', 'Petugas lapangan ditugaskan untuk memperbaiki fasilitas.'],
            ['Selesai', 'Laporan ditutup dan kamu bisa memantau hasilnya.'],
        ];
    ?>

    @auth
        <p class="mb-4 text-sm font-semibold text-teal-700">Halo, {{ auth()->user()->name }}</p>
    @endauth

    {{-- Curved Teal Civic Banner + Floating Pill Search Bar --}}
    <section class="relative">
        <div class="rounded-3xl rounded-b-[2rem] bg-teal-700 px-6 py-8 text-white shadow-[0_12px_32px_rgba(15,118,110,0.2)] sm:px-9 sm:py-10">
            <div class="grid items-center gap-8 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <h1 class="text-2xl font-extrabold leading-tight tracking-tight sm:text-4xl">
                        Laporkan Kerusakan Fasilitas Kota dengan Mudah
                    </h1>
                    <p class="mt-3 max-w-xl text-sm leading-relaxed text-teal-50/90 sm:text-base">
                        UrbanCare menghubungkan warga, admin, dan petugas untuk mewujudkan kota yang lebih layak huni
                        sejalan dengan SDG 11: Kota dan Permukiman yang Berkelanjutan.
                    </p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        @if (\Illuminate\Support\Facades\Route::has('warga.laporan.create'))
                            <a href="{{ route('warga.laporan.create') }}"
                               class="inline-flex min-h-[44px] items-center justify-center rounded-full bg-white px-6 py-2.5 text-sm font-bold text-teal-800 shadow-xs transition hover:bg-teal-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                                Buat Laporan
                            </a>
                        @endif
                    </div>
                </div>

                <div class="rounded-2xl bg-teal-800/70 p-5 ring-1 ring-white/15 lg:col-span-5">
                    <h2 class="text-xs font-bold tracking-wider text-teal-200 uppercase">Cara Kerja</h2>
                    <ol class="mt-3.5 space-y-3">
                        @foreach ($langkah as $i => [$judul, $isi])
                            <li class="flex items-start gap-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-teal-800">
                                    {{ $i + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <h3 class="text-sm font-semibold text-white">{{ $judul }}</h3>
                                    <p class="text-xs leading-relaxed text-teal-100/90">{{ $isi }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>

        {{-- Clean Pill Search Bar --}}
        @if (\Illuminate\Support\Facades\Route::has('warga.lacak'))
            <form method="GET" action="{{ route('warga.lacak') }}"
                  class="mx-auto mt-5 flex max-w-2xl items-center gap-2 rounded-full border border-slate-200 bg-white p-2 shadow-[0_4px_16px_rgba(15,23,42,0.06)] transition focus-within:border-teal-600 focus-within:ring-2 focus-within:ring-teal-600/15">
                <svg class="ml-3 h-5 w-5 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
                </svg>
                <label for="beranda-tiket" class="sr-only">Lacak nomor tiket laporan</label>
                <input
                    id="beranda-tiket"
                    type="text"
                    name="tiket"
                    placeholder="Lacak nomor tiket laporan (mis. URB-2026-0001)..."
                    autocomplete="off"
                    class="min-w-0 flex-1 bg-transparent py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none"
                >
                <button type="submit"
                        class="shrink-0 rounded-full bg-teal-700 px-5 py-2 text-sm font-semibold text-white transition hover:bg-teal-800 active:scale-[0.98]">
                    Cek Status
                </button>
            </form>
        @endif
    </section>

    {{-- Mobile-only Quick Service Grid (desktop sudah punya top navbar lengkap) --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-4 shadow-[0_1px_2px_rgba(15,23,42,0.04)] lg:hidden">
        <div class="grid grid-cols-4 gap-3 text-center sm:gap-5">
            @if (\Illuminate\Support\Facades\Route::has('warga.laporan.create'))
                <a href="{{ route('warga.laporan.create') }}" class="group flex flex-col items-center gap-2 rounded-xl p-2 transition hover:bg-teal-50/60">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-700 transition group-hover:bg-teal-700 group-hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
                    </span>
                    <span class="text-xs font-medium text-slate-700">Lapor</span>
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('warga.laporan.index'))
                <a href="{{ route('warga.laporan.index') }}" class="group flex flex-col items-center gap-2 rounded-xl p-2 transition hover:bg-teal-50/60">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-700 transition group-hover:bg-teal-700 group-hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2" /></svg>
                    </span>
                    <span class="text-xs font-medium text-slate-700">Laporan Saya</span>
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('warga.lacak'))
                <a href="{{ route('warga.lacak') }}" class="group flex flex-col items-center gap-2 rounded-xl p-2 transition hover:bg-teal-50/60">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-700 transition group-hover:bg-teal-700 group-hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" /></svg>
                    </span>
                    <span class="text-xs font-medium text-slate-700">Lacak Tiket</span>
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('edukasi.index'))
                <a href="{{ route('edukasi.index') }}" class="group flex flex-col items-center gap-2 rounded-xl p-2 transition hover:bg-teal-50/60">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-700 transition group-hover:bg-teal-700 group-hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" /></svg>
                    </span>
                    <span class="text-xs font-medium text-slate-700">Edukasi</span>
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('warga.aspirasi.index'))
                <a href="{{ route('warga.aspirasi.index') }}" class="group flex flex-col items-center gap-2 rounded-xl p-2 transition hover:bg-teal-50/60">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-700 transition group-hover:bg-teal-700 group-hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" /></svg>
                    </span>
                    <span class="text-xs font-medium text-slate-700">Aspirasi</span>
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('warga.ulasan.index'))
                <a href="{{ route('warga.ulasan.index') }}" class="group flex flex-col items-center gap-2 rounded-xl p-2 transition hover:bg-teal-50/60">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-700 transition group-hover:bg-teal-700 group-hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z" /></svg>
                    </span>
                    <span class="text-xs font-medium text-slate-700">Ulasan</span>
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('warga.percakapan.index'))
                <a href="{{ route('warga.percakapan.index') }}" class="group flex flex-col items-center gap-2 rounded-xl p-2 transition hover:bg-teal-50/60">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-700 transition group-hover:bg-teal-700 group-hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" /></svg>
                    </span>
                    <span class="text-xs font-medium text-slate-700">Chat Bantuan</span>
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('notifikasi.index'))
                <a href="{{ route('notifikasi.index') }}" class="group flex flex-col items-center gap-2 rounded-xl p-2 transition hover:bg-teal-50/60">
                    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-teal-50 text-teal-700 transition group-hover:bg-teal-700 group-hover:text-white">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" /></svg>
                    </span>
                    <span class="text-xs font-medium text-slate-700">Notifikasi</span>
                </a>
            @endif
        </div>
    </section>

    {{-- Jenis masalah --}}
    <section class="mt-10">
        <h2 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Jenis Masalah yang Bisa Dilaporkan</h2>

        @if ($daftarKategori->isEmpty())
            <div class="mt-4">
                <x-empty-state judul="Kategori belum tersedia." />
            </div>
        @else
            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($daftarKategori as $kategori)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 transition hover:border-teal-300 hover:shadow-sm">
                        <h3 class="font-semibold text-teal-800">{{ $kategori->nama_kategori }}</h3>
                        @if ($kategori->deskripsi)
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $kategori->deskripsi }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
