@extends('layouts.warga')

@section('title', 'Detail Laporan ' . $laporan->nomor_tiket)

@section('content')
    @php
        $statusSekarang = (int) $laporan->id_status;
        $ditolak = $statusSekarang === \App\Models\StatusLaporan::DITOLAK;
        $namaPrioritas = $laporan->prioritas?->nama_prioritas;
        $warnaPrioritas = match ($namaPrioritas) {
            'Tinggi' => 'bg-red-100 text-red-700',
            'Sedang' => 'bg-yellow-100 text-yellow-700',
            'Rendah' => 'bg-green-100 text-green-700',
            default => 'bg-gray-100 text-gray-700',
        };
    @endphp

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('warga.laporan.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke Laporan Saya</a>
            <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Pelacakan Laporan</h1>
                <span class="font-mono text-sm font-semibold tabular-nums text-slate-500">{{ $laporan->nomor_tiket }}</span>
                <x-badge-status :status="$laporan->status?->nama_status ?? '-'" />
                @if ($namaPrioritas)
                    <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaPrioritas }}">
                        Prioritas {{ $namaPrioritas }}
                    </span>
                @endif
            </div>
        </div>

        @if ($laporan->bisaDiubahWarga() && \Illuminate\Support\Facades\Route::has('warga.laporan.edit'))
            <x-button :href="route('warga.laporan.edit', $laporan)" variant="neutral">Ubah Laporan</x-button>
        @endif
    </div>

    {{-- Alur tahapan status laporan --}}
    <section class="mb-6 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <h2 class="text-base font-semibold text-gray-900">Status &amp; Alur Penanganan</h2>

        @if ($ditolak)
            <div class="mt-3 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <div class="font-semibold">Laporan Ditolak</div>
                <p class="mt-1 whitespace-pre-line">
                    {{ $laporan->alasan_penolakan ?: 'Laporan tidak dapat diproses lebih lanjut oleh admin.' }}
                </p>
            </div>
        @else
            <ol class="mt-4 grid gap-3 sm:grid-cols-5">
                @foreach ($tahapanStatus as $index => $tahap)
                    @php
                        $idTahap = (int) $tahap->id_status;
                        $selesai = $idTahap < $statusSekarang || ($idTahap === \App\Models\StatusLaporan::SELESAI && $statusSekarang === \App\Models\StatusLaporan::SELESAI);
                        $aktif = $idTahap === $statusSekarang && ! $selesai;
                    @endphp
                    <li class="rounded-lg border p-3 text-sm {{ $aktif ? 'border-brand-600 bg-brand-50' : ($selesai ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-gray-50') }}">
                        <div class="flex items-center gap-2">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $aktif ? 'bg-brand-700 text-white' : ($selesai ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-600') }}">
                                {{ $index + 1 }}
                            </span>
                            <span class="text-xs font-medium {{ $aktif ? 'text-brand-800' : ($selesai ? 'text-green-800' : 'text-gray-500') }}">
                                @if ($selesai)
                                    Selesai
                                @elseif ($aktif)
                                    Tahap Saat Ini
                                @else
                                    Menunggu
                                @endif
                            </span>
                        </div>
                        <div class="mt-2 font-semibold {{ $aktif ? 'text-brand-900' : ($selesai ? 'text-green-900' : 'text-gray-600') }}">
                            {{ $tahap->nama_status }}
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Kolom kiri: detail laporan & riwayat progres --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Ringkasan detail laporan --}}
            <section class="space-y-5 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $laporan->judul }}</h2>
                    <p class="mt-1 text-xs tabular-nums text-slate-400">
                        Dilaporkan pada {{ $laporan->created_at?->format('d M Y H:i') ?? '–' }}
                    </p>
                </div>

                <dl class="grid gap-x-6 gap-y-4 border-t border-slate-100 pt-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Kategori Masalah</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->kategori?->nama_kategori ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Fasilitas Kota</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->fasilitas?->nama_fasilitas ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Kelurahan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->wilayah?->nama_wilayah ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Kecamatan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->wilayah?->induk?->nama_wilayah ?? '–' }}</dd>
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4">
                        <dt class="text-xs font-medium text-slate-400">Alamat Lokasi</dt>
                        <dd class="mt-0.5 font-medium text-slate-800">{{ $laporan->alamat_lokasi }}</dd>
                    </div>
                    @if ($laporan->latitude !== null && $laporan->longitude !== null)
                        <div class="sm:col-span-2 lg:col-span-4">
                            <dt class="text-xs font-medium text-slate-400">Koordinat</dt>
                            <dd class="mt-0.5 font-medium tabular-nums text-slate-800">
                                {{ $laporan->latitude }}, {{ $laporan->longitude }}
                                &middot;
                                <a href="https://www.google.com/maps?q={{ $laporan->latitude }},{{ $laporan->longitude }}"
                                   target="_blank" rel="noopener" class="font-semibold text-teal-700 hover:underline">Buka di Google Maps</a>
                            </dd>
                        </div>
                    @endif
                </dl>

                <div class="border-t border-slate-100 pt-4 text-sm">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Deskripsi Laporan</div>
                    <p class="mt-2 max-w-[75ch] whitespace-pre-line leading-relaxed text-slate-800">{{ $laporan->deskripsi }}</p>
                </div>

                <div class="border-t border-slate-100 pt-4 text-sm">
                    <div class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-slate-400">Foto Bukti Kerusakan Awal</div>
                    @if ($laporan->fotoKerusakan->isEmpty())
                        <div class="flex items-center gap-3 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-3.5 text-sm text-slate-500">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-slate-400 ring-1 ring-slate-200">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                </svg>
                            </span>
                            <div>
                                <div class="font-medium text-slate-700">Tidak ada foto kerusakan yang dilampirkan</div>
                                <div class="text-xs text-slate-400">Laporan ini dikirim tanpa lampiran foto awal.</div>
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($laporan->fotoKerusakan as $foto)
                                <a href="{{ $foto->url }}" target="_blank" rel="noopener"
                                   class="block overflow-hidden rounded-lg border border-gray-200 hover:opacity-90">
                                    <img src="{{ $foto->url }}" alt="Foto kerusakan awal" class="h-32 w-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            {{-- Riwayat progres & hasil penanganan --}}
            <section class="space-y-4 rounded-lg border border-gray-200 bg-white p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold text-gray-900">Riwayat Progres &amp; Hasil Penanganan</h2>
                    <span class="text-xs text-gray-500">{{ $laporan->progresPenanganan->count() }} pembaruan</span>
                </div>

                @if ($laporan->progresPenanganan->isEmpty())
                    <p class="text-sm text-gray-500">Belum ada pembaruan progres penanganan dari petugas.</p>
                @else
                    <div class="space-y-4">
                        @foreach ($laporan->progresPenanganan as $progres)
                            <article class="rounded-lg border border-gray-200 p-4 text-sm">
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-badge-status :status="$progres->status?->nama_status ?? '-'" />
                                        <span class="font-medium text-gray-900">{{ $progres->petugas?->name ?? 'Petugas' }}</span>
                                        @if ($laporan->unit)
                                            <span class="text-xs text-gray-500">&middot; {{ $laporan->unit->nama_unit }}</span>
                                        @endif
                                    </div>
                                    <time class="text-xs text-gray-500">
                                        {{ $progres->created_at?->format('d M Y H:i') ?? '-' }}
                                    </time>
                                </div>

                                <p class="whitespace-pre-line text-gray-800">{{ $progres->catatan }}</p>

                                @if ($progres->hasil_penanganan)
                                    <div class="mt-3 rounded-lg border border-green-200 bg-green-50 p-3">
                                        <div class="text-xs font-semibold uppercase tracking-wide text-green-800">Hasil Penanganan</div>
                                        <p class="mt-1 whitespace-pre-line text-green-900">{{ $progres->hasil_penanganan }}</p>
                                    </div>
                                @endif

                                @if ($progres->fotoBukti->isNotEmpty())
                                    <div class="mt-3">
                                        <div class="mb-2 text-xs font-medium text-gray-500">Foto Bukti Penanganan</div>
                                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                            @foreach ($progres->fotoBukti as $foto)
                                                <a href="{{ $foto->url }}" target="_blank" rel="noopener"
                                                   class="block overflow-hidden rounded-lg border border-gray-200 hover:opacity-90">
                                                    <img src="{{ $foto->url }}" alt="Foto bukti penanganan" class="h-28 w-full object-cover">
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Kolom kanan: informasi penanganan --}}
        <aside class="space-y-4">
            @if ($statusSekarang === \App\Models\StatusLaporan::SELESAI)
                @if ($laporan->ulasan)
                    <div class="rounded-lg border border-gray-200 bg-white p-5 text-sm">
                        <h2 class="text-base font-semibold text-gray-900">Ulasan Anda</h2>
                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-lg text-amber-500" aria-label="Rating {{ $laporan->ulasan->rating }} dari 5">{{ str_repeat('★', $laporan->ulasan->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - $laporan->ulasan->rating) }}</span></span>
                            <span class="font-medium text-gray-700">{{ \App\Models\UlasanPenanganan::labelRating($laporan->ulasan->rating) }}</span>
                        </div>
                        @if ($laporan->ulasan->komentar)
                            <p class="mt-2 whitespace-pre-line text-gray-800">{{ $laporan->ulasan->komentar }}</p>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('warga.ulasan.edit'))
                            <a href="{{ route('warga.ulasan.edit', $laporan->ulasan) }}"
                               class="mt-3 inline-block text-sm font-medium text-brand-700 hover:underline">Ubah Ulasan</a>
                        @endif
                    </div>
                @elseif (\Illuminate\Support\Facades\Route::has('warga.ulasan.create'))
                    <div class="rounded-lg border border-green-200 bg-green-50 p-5 text-sm text-green-900">
                        <h2 class="text-base font-semibold">Penanganan Selesai</h2>
                        <p class="mt-1">Bagaimana hasil penanganan laporan ini? Berikan ulasan agar layanan kota semakin baik.</p>
                        <a href="{{ route('warga.ulasan.create', $laporan) }}"
                           class="mt-3 inline-block rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                            Beri Ulasan
                        </a>
                    </div>
                @endif
            @endif

            <div class="rounded-lg border border-gray-200 bg-white p-5 text-sm">
                <h2 class="text-base font-semibold text-gray-900">Informasi Penanganan</h2>
                <dl class="mt-3 space-y-3">
                    <div>
                        <dt class="text-gray-500">Status Terkini</dt>
                        <dd class="mt-1">
                            <x-badge-status :status="$laporan->status?->nama_status ?? '-'" />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Unit Penanganan</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->unit?->nama_unit ?? 'Belum ditentukan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Petugas Lapangan</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->petugas?->name ?? 'Belum ditugaskan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Pembaruan Terakhir</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->updated_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </aside>
    </div>
@endsection
