@extends('layouts.app')

@section('title', 'Detail Laporan ' . $laporan->nomor_tiket)

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.laporan.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Rekap Laporan</a>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $laporan->judul }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                <span class="font-mono font-semibold text-brand-700">{{ $laporan->nomor_tiket }}</span>
                <span class="rounded-full px-2.5 py-0.5 font-semibold {{ \App\Models\StatusLaporan::warna((int) $laporan->id_status) }}">
                    {{ $laporan->status?->nama_status ?? '-' }}
                </span>
                <span class="text-gray-500">Dilaporkan {{ $laporan->created_at?->format('d M Y H:i') ?? '-' }}</span>
            </div>
        </div>

        @if (\Illuminate\Support\Facades\Route::has('admin.riwayat.show'))
            <a href="{{ route('admin.riwayat.show', $laporan) }}"
               class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Lihat Timeline Riwayat
            </a>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <section class="space-y-4 rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-base font-semibold text-gray-900">Informasi Laporan</h2>
                <p class="whitespace-pre-line text-sm text-gray-700">{{ $laporan->deskripsi }}</p>

                @if ($laporan->alasan_penolakan)
                    <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <div class="font-semibold">Alasan Penolakan</div>
                        <p class="mt-1 whitespace-pre-line">{{ $laporan->alasan_penolakan }}</p>
                    </div>
                @endif

                <dl class="grid gap-4 border-t border-gray-100 pt-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs text-gray-500">Pelapor</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->pelapor?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Kategori</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->kategori?->nama_kategori ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Wilayah</dt>
                        <dd class="font-medium text-gray-900">
                            {{ $laporan->wilayah?->nama_wilayah ?? '-' }}@if ($laporan->wilayah?->induk), {{ $laporan->wilayah->induk->nama_wilayah }}@endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Fasilitas Kota</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->fasilitas?->nama_fasilitas ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-gray-500">Alamat Lokasi</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->alamat_lokasi }}</dd>
                    </div>
                </dl>

                <div class="border-t border-gray-100 pt-4 text-sm">
                    <div class="mb-2 text-xs text-gray-500">Foto Kerusakan</div>
                    @if ($laporan->fotoKerusakan->isEmpty())
                        <p class="text-gray-500">Tidak ada foto kerusakan.</p>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($laporan->fotoKerusakan as $foto)
                                <a href="{{ $foto->url }}" target="_blank" rel="noopener"
                                   class="block overflow-hidden rounded-lg border border-gray-200">
                                    <img src="{{ $foto->url }}" alt="Foto kerusakan" class="h-32 w-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-base font-semibold text-gray-900">Catatan Progres Penanganan</h2>
                @if ($laporan->progresPenanganan->isEmpty())
                    <p class="mt-2 text-sm text-gray-500">Belum ada catatan progres dari petugas lapangan.</p>
                @else
                    <ol class="mt-3 space-y-3">
                        @foreach ($laporan->progresPenanganan as $progres)
                            <li class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="rounded-full px-2.5 py-0.5 font-semibold {{ \App\Models\StatusLaporan::warna((int) $progres->id_status) }}">
                                        {{ $progres->status?->nama_status ?? '-' }}
                                    </span>
                                    <span class="text-gray-500">
                                        {{ $progres->created_at?->format('d M Y H:i') ?? '-' }}
                                        @if ($progres->petugas)
                                            &middot; {{ $progres->petugas->name }}
                                        @endif
                                    </span>
                                </div>
                                <p class="mt-2 whitespace-pre-line text-gray-800">{{ $progres->catatan }}</p>
                                @if ($progres->hasil_penanganan)
                                    <div class="mt-2 rounded border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">
                                        <div class="text-xs font-semibold uppercase">Hasil Penanganan</div>
                                        <p class="mt-1 whitespace-pre-line">{{ $progres->hasil_penanganan }}</p>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-base font-semibold text-gray-900">Riwayat Laporan</h2>
                @if ($laporan->riwayatLaporan->isEmpty())
                    <p class="mt-2 text-sm text-gray-500">Belum ada catatan riwayat laporan.</p>
                @else
                    <ol class="mt-3 space-y-3">
                        @foreach ($laporan->riwayatLaporan as $riwayat)
                            <li class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full px-2.5 py-0.5 font-semibold {{ \App\Models\StatusLaporan::warna((int) $riwayat->id_status) }}">
                                            {{ $riwayat->status?->nama_status ?? '-' }}
                                        </span>
                                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ \App\Models\RiwayatLaporan::warnaPeran($riwayat->user?->role) }}">
                                            {{ $riwayat->labelPeranPelaku() }}
                                        </span>
                                        <span class="font-medium text-gray-800">{{ $riwayat->user?->name ?? '-' }}</span>
                                    </div>
                                    <span class="text-gray-500">{{ $riwayat->created_at?->format('d M Y H:i') ?? '-' }}</span>
                                </div>
                                @if ($riwayat->catatan)
                                    <p class="mt-2 whitespace-pre-line text-gray-700">{{ $riwayat->catatan }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        <aside class="space-y-4">
            <section class="rounded-lg border border-gray-200 bg-white p-5 text-sm">
                <h2 class="text-base font-semibold text-gray-900">Penanganan &amp; Penugasan</h2>
                <dl class="mt-3 space-y-3">
                    <div>
                        <dt class="text-xs text-gray-500">Prioritas</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->prioritas?->nama_prioritas ?? 'Belum ditetapkan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Unit Penanganan</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->unit?->nama_unit ?? 'Belum ditetapkan' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Petugas Ditugaskan</dt>
                        <dd class="font-medium text-gray-900">{{ $laporan->petugas?->name ?? 'Belum ditugaskan' }}</dd>
                    </div>
                </dl>
            </section>
        </aside>
    </div>
@endsection
