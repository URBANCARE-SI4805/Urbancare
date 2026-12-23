@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <?php
        $totalLap = max(1, (int) ($ringkasanLaporan['total'] ?? 0));
        $pctMenunggu = (int) round((($ringkasanLaporan['menunggu_verifikasi'] ?? 0) / $totalLap) * 100);
        $pctBerjalan = (int) round((($ringkasanLaporan['dalam_penanganan'] ?? 0) / $totalLap) * 100);
        $pctSelesai = (int) round((($ringkasanLaporan['selesai'] ?? 0) / $totalLap) * 100);

        $totalProg = max(1, (int) ($ringkasanProgram['total'] ?? 0));
        $pctRealisasiProg = (int) round((($ringkasanProgram['selesai'] ?? 0) / $totalProg) * 100);
        $circumference = 2 * 3.14159 * 44;
        $dashOffset = $circumference * (1 - ($pctRealisasiProg / 100));
    ?>

    {{-- Top Row: Title + Primary Teal CTA --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Dashboard Admin</h1>
            <p class="mt-0.5 text-base text-slate-500">Selamat datang, {{ auth()->user()->name }} &middot; Ringkasan operasional fasilitas kota.</p>
        </div>
        @if (\Illuminate\Support\Facades\Route::has('admin.program.create'))
            <x-button :href="route('admin.program.create')" variant="primary">
                + Tambah Program
            </x-button>
        @endif
    </div>

    {{-- Full-width KPI Row (4 cards) --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.verifikasi.index') ? route('admin.verifikasi.index') : '#' }}"
           class="group relative rounded-2xl border border-gray-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition hover:border-teal-300">
            <span class="absolute right-3.5 top-3.5 flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition group-hover:border-teal-300 group-hover:text-teal-700">&nearr;</span>
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-teal-50 text-teal-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
            </span>
            <div class="mt-4 text-sm font-semibold text-slate-600">Verifikasi</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasanLaporan['menunggu_verifikasi'] }} <span class="text-xs font-medium text-slate-500">menunggu</span></div>
        </a>

        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.penugasan.index') ? route('admin.penugasan.index') : '#' }}"
           class="group relative rounded-2xl border border-gray-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition hover:border-teal-300">
            <span class="absolute right-3.5 top-3.5 flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition group-hover:border-teal-300 group-hover:text-teal-700">&nearr;</span>
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0" /></svg>
            </span>
            <div class="mt-4 text-sm font-semibold text-slate-600">Penugasan</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasanLaporan['dalam_penanganan'] }} <span class="text-xs font-medium text-slate-500">aktif</span></div>
        </a>

        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.laporan.index') ? route('admin.laporan.index') : '#' }}"
           class="group relative rounded-2xl border border-gray-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition hover:border-teal-300">
            <span class="absolute right-3.5 top-3.5 flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition group-hover:border-teal-300 group-hover:text-teal-700">&nearr;</span>
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
            </span>
            <div class="mt-4 text-sm font-semibold text-slate-600">Semua Laporan</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasanLaporan['total'] }} <span class="text-xs font-medium text-slate-500">total tiket</span></div>
        </a>

        <a href="{{ \Illuminate\Support\Facades\Route::has('admin.program.index') ? route('admin.program.index') : '#' }}"
           class="group relative rounded-2xl border border-gray-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition hover:border-teal-300">
            <span class="absolute right-3.5 top-3.5 flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition group-hover:border-teal-300 group-hover:text-teal-700">&nearr;</span>
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25" /></svg>
            </span>
            <div class="mt-4 text-sm font-semibold text-slate-600">Program Kota</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasanProgram['total'] }} <span class="text-xs font-medium text-slate-500">program</span></div>
        </a>
    </div>

    {{-- 12-Column Main Grid: 9 Cols Left (Table + Category) / 3 Cols Sticky Right Panel --}}
    <div class="grid gap-6 xl:grid-cols-12">
        <div class="min-w-0 space-y-6 xl:col-span-9">
            {{-- Laporan Terbaru --}}
            <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">Laporan Terbaru</h2>
                    @if (\Illuminate\Support\Facades\Route::has('admin.laporan.index'))
                        <a href="{{ route('admin.laporan.index') }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                            Semua Laporan &nearr;
                        </a>
                    @endif
                </div>

                @if ($laporanTerbaru->isEmpty())
                    <p class="p-10 text-center text-sm text-slate-500">Belum ada laporan masuk.</p>
                @else
                    {{-- Mobile Stacked List --}}
                    <div class="divide-y divide-slate-100 md:hidden">
                        @foreach ($laporanTerbaru as $laporan)
                            <article class="p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-xs font-bold text-teal-700">{{ $laporan->nomor_tiket }}</span>
                                    <x-status-badge :status="$laporan->status?->nama_status ?? '-'" />
                                </div>
                                <h3 class="mt-1.5 text-sm font-semibold text-slate-900">{{ $laporan->judul }}</h3>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $laporan->pelapor?->name ?? '-' }} &middot; {{ $laporan->kategori?->nama_kategori ?? '-' }}</p>
                                <div class="mt-2.5 flex items-center justify-between text-xs">
                                    <span class="tabular-nums text-slate-400">{{ $laporan->created_at?->format('d-m-Y') ?? '-' }}</span>
                                    @if ((int) $laporan->id_status === \App\Models\StatusLaporan::MENUNGGU_VERIFIKASI && \Illuminate\Support\Facades\Route::has('admin.verifikasi.show'))
                                        <a href="{{ route('admin.verifikasi.show', $laporan) }}" class="font-semibold text-teal-700">Verifikasi &rarr;</a>
                                    @elseif (in_array((int) $laporan->id_status, [\App\Models\StatusLaporan::DIVERIFIKASI, \App\Models\StatusLaporan::DITUGASKAN], true) && \Illuminate\Support\Facades\Route::has('admin.penugasan.show'))
                                        <a href="{{ route('admin.penugasan.show', $laporan) }}" class="font-semibold text-teal-700">Penugasan &rarr;</a>
                                    @elseif (\Illuminate\Support\Facades\Route::has('admin.laporan.show'))
                                        <a href="{{ route('admin.laporan.show', $laporan) }}" class="font-semibold text-slate-600">Detail &rarr;</a>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>

                    {{-- Desktop Full-Width Table --}}
                    <div class="hidden overflow-x-auto md:block">
                        <table class="min-w-full divide-y divide-slate-100 text-left text-sm">
                            <thead class="bg-slate-50/70 text-xs font-semibold text-slate-500">
                                <tr>
                                    <th class="px-6 py-3.5">Tiket</th>
                                    <th class="px-4 py-3.5">Laporan &amp; Lokasi</th>
                                    <th class="px-4 py-3.5">Tanggal</th>
                                    <th class="px-4 py-3.5">Status</th>
                                    <th class="px-6 py-3.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($laporanTerbaru as $laporan)
                                    <tr class="transition hover:bg-slate-50/70">
                                        <td class="whitespace-nowrap px-6 py-4 font-mono text-xs font-semibold text-teal-700 tabular-nums">{{ $laporan->nomor_tiket }}</td>
                                        <td class="px-4 py-4">
                                            <div class="font-semibold text-slate-900">{{ $laporan->judul }}</div>
                                            <div class="text-xs text-slate-500">{{ $laporan->pelapor?->name ?? '-' }} &middot; {{ $laporan->kategori?->nama_kategori ?? '-' }}</div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-4 text-xs tabular-nums text-slate-500">{{ $laporan->created_at?->format('d-m-Y') ?? '-' }}</td>
                                        <td class="whitespace-nowrap px-4 py-4"><x-status-badge :status="$laporan->status?->nama_status ?? '-'" /></td>
                                        <td class="whitespace-nowrap px-6 py-4 text-right text-xs font-semibold">
                                            @if ((int) $laporan->id_status === \App\Models\StatusLaporan::MENUNGGU_VERIFIKASI && \Illuminate\Support\Facades\Route::has('admin.verifikasi.show'))
                                                <a href="{{ route('admin.verifikasi.show', $laporan) }}" class="text-teal-700 hover:underline">Verifikasi</a>
                                            @elseif (in_array((int) $laporan->id_status, [\App\Models\StatusLaporan::DIVERIFIKASI, \App\Models\StatusLaporan::DITUGASKAN], true) && \Illuminate\Support\Facades\Route::has('admin.penugasan.show'))
                                                <a href="{{ route('admin.penugasan.show', $laporan) }}" class="text-teal-700 hover:underline">Penugasan</a>
                                            @elseif (\Illuminate\Support\Facades\Route::has('admin.laporan.show'))
                                                <a href="{{ route('admin.laporan.show', $laporan) }}" class="text-slate-600 hover:underline">Detail</a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- Distribusi Laporan per Kategori (single instance, flat hairline list without nested cards) --}}
            @if (isset($distribusiKategori) && $distribusiKategori->isNotEmpty())
                <?php $maksKategori = max(1, (int) $distribusiKategori->max('total')); ?>
                <section class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="text-base font-bold text-slate-900">Distribusi Laporan per Kategori</h2>
                        <span class="text-xs text-slate-400">{{ $distribusiKategori->count() }} kategori</span>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @foreach ($distribusiKategori as $kategori)
                            <?php $lebarBar = (int) round(((int) $kategori->total / $maksKategori) * 100); ?>
                            <div class="grid items-center gap-3 py-3 sm:grid-cols-12">
                                <span class="text-sm font-medium text-slate-700 sm:col-span-4">{{ $kategori->nama_kategori }}</span>
                                <div class="h-2 overflow-hidden rounded-full bg-slate-100 sm:col-span-7">
                                    <div class="h-full rounded-full bg-teal-700" style="width: {{ max(4, $lebarBar) }}%"></div>
                                </div>
                                <span class="text-right text-sm font-bold tabular-nums text-slate-900 sm:col-span-1">{{ (int) $kategori->total }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Program Pemeliharaan Terdekat --}}
            <section class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">Program Pemeliharaan</h2>
                    <a href="{{ route('admin.program.index') }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Semua Program &nearr;
                    </a>
                </div>

                @if ($programTerbaru->isEmpty())
                    <p class="p-10 text-center text-sm text-slate-500">Belum ada program pemeliharaan.</p>
                @else
                    <ul class="divide-y divide-slate-100">
                        @foreach ($programTerbaru as $program)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-3.5">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.program.show', $program) }}" class="text-sm font-semibold text-slate-900 hover:text-teal-700 hover:underline">{{ $program->nama_program }}</a>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $program->unit?->nama_unit ?? '-' }} &middot; <span class="tabular-nums">{{ $program->tanggal_mulai?->format('d-m-Y') ?? '-' }}</span></p>
                                </div>
                                <x-status-badge :status="$program->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Sticky Right Panel (3 cols) --}}
        <aside class="min-w-0 space-y-6 xl:sticky xl:top-24 xl:col-span-3 xl:self-start">
            {{-- Statistik Laporan Warga --}}
            <section class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <h2 class="text-base font-bold text-slate-900">Statistik Laporan Warga</h2>

                <div class="mt-4">
                    <div class="mb-1.5 flex items-center justify-between text-xs font-semibold tabular-nums text-slate-600">
                        <span>{{ $pctMenunggu }}%</span>
                        <span>{{ $pctBerjalan }}%</span>
                        <span>{{ $pctSelesai }}%</span>
                    </div>
                    <div class="flex h-2.5 w-full gap-1 overflow-hidden rounded-full bg-slate-100">
                        <div class="rounded-full bg-amber-400" style="width: {{ max(4, $pctMenunggu) }}%"></div>
                        <div class="rounded-full bg-teal-500" style="width: {{ max(4, $pctBerjalan) }}%"></div>
                        <div class="rounded-full bg-emerald-500" style="width: {{ max(4, $pctSelesai) }}%"></div>
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-3 divide-x divide-slate-100 border-t border-slate-100 pt-4 text-center">
                    <div>
                        <dt class="text-[11px] text-slate-500">Menunggu</dt>
                        <dd class="mt-0.5 text-base font-bold tabular-nums text-slate-900">{{ $ringkasanLaporan['menunggu_verifikasi'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-slate-500">Ditangani</dt>
                        <dd class="mt-0.5 text-base font-bold tabular-nums text-slate-900">{{ $ringkasanLaporan['dalam_penanganan'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] text-slate-500">Ditolak</dt>
                        <dd class="mt-0.5 text-base font-bold tabular-nums text-slate-900">{{ $ringkasanLaporan['ditolak'] }}</dd>
                    </div>
                </dl>

                @if (($ringkasanLaporan['menunggu_verifikasi'] ?? 0) > 0)
                    <div data-callout class="mt-4 flex items-start justify-between gap-2 rounded-xl border border-amber-200/70 bg-amber-50/80 p-3 text-xs text-amber-900">
                        <p class="leading-relaxed">
                            Ada <strong>{{ $ringkasanLaporan['menunggu_verifikasi'] }}</strong> laporan menunggu verifikasi.
                        </p>
                        <button type="button" onclick="this.closest('[data-callout]').remove()" aria-label="Tutup peringatan"
                                class="shrink-0 rounded p-0.5 text-amber-700 hover:bg-amber-100">&times;</button>
                    </div>
                @endif
            </section>

            {{-- Hero Card: Realisasi Program Kota --}}
            <section class="rounded-2xl bg-gradient-to-br from-[#0F766E] to-[#115E59] p-5 text-white shadow-[0_10px_28px_rgba(15,118,110,0.22)]">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-white">Realisasi Program Kota</h2>
                    @if (\Illuminate\Support\Facades\Route::has('admin.program.index'))
                        <a href="{{ route('admin.program.index') }}" class="text-xs font-medium text-teal-100 hover:text-white">&nearr;</a>
                    @endif
                </div>

                <div class="mt-4 flex items-center gap-4">
                    <div class="relative flex shrink-0 items-center justify-center">
                        <svg class="h-24 w-24 -rotate-90" viewBox="0 0 100 100" aria-hidden="true">
                            <circle cx="50" cy="50" r="44" fill="none" stroke="rgba(255,255,255,0.18)" stroke-width="8" stroke-dasharray="3 3" />
                            <circle cx="50" cy="50" r="44" fill="none" stroke="#ffffff" stroke-width="8" stroke-linecap="round"
                                    stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $dashOffset }}" />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-lg font-extrabold tabular-nums">{{ $pctRealisasiProg }}%</span>
                            <span class="text-[10px] text-teal-100">{{ $ringkasanProgram['selesai'] }} / {{ $ringkasanProgram['total'] }}</span>
                        </div>
                    </div>

                    <dl class="min-w-0 flex-1 space-y-2 border-l border-white/15 pl-4 text-xs">
                        <div class="flex items-center justify-between">
                            <dt class="text-teal-100">Berjalan</dt>
                            <dd class="font-bold tabular-nums">{{ $ringkasanProgram['berjalan'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-teal-100">Terjadwal</dt>
                            <dd class="font-bold tabular-nums">{{ $ringkasanProgram['terjadwal'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-teal-100">Ditunda</dt>
                            <dd class="font-bold tabular-nums">{{ $ringkasanProgram['ditunda'] }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </aside>
    </div>
@endsection
