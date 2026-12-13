@extends('layouts.app')

@section('title', 'Timeline Riwayat ' . $laporan->nomor_tiket)

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.riwayat.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Riwayat Aktivitas</a>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Timeline Riwayat Laporan</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="font-mono text-sm font-semibold text-brand-700">{{ $laporan->nomor_tiket }}</span>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $laporan->id_status) }}">
                    {{ $laporan->status?->nama_status ?? '-' }}
                </span>
            </div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="rounded-lg border border-gray-200 bg-white p-5 lg:col-span-1">
            <h2 class="text-base font-semibold text-gray-900">Ringkasan Laporan</h2>
            <p class="mt-2 text-sm font-medium text-gray-900">{{ $laporan->judul }}</p>

            <dl class="mt-4 space-y-3 border-t border-gray-100 pt-4 text-sm">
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
                    <dt class="text-xs text-gray-500">Prioritas / Unit</dt>
                    <dd class="font-medium text-gray-900">
                        {{ $laporan->prioritas?->nama_prioritas ?? 'Belum ditetapkan' }} &middot; {{ $laporan->unit?->nama_unit ?? 'Belum ditetapkan' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Petugas Ditugaskan</dt>
                    <dd class="font-medium text-gray-900">{{ $laporan->petugas?->name ?? 'Belum ditugaskan' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Lokasi</dt>
                    <dd class="text-gray-700">{{ $laporan->alamat_lokasi }}</dd>
                </div>
            </dl>
        </section>

        <section class="rounded-lg border border-gray-200 bg-white p-5 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-gray-900">Kronologi Perubahan Status &amp; Aktivitas</h2>
                <span class="text-xs text-gray-500">{{ $laporan->riwayatLaporan->count() }} catatan</span>
            </div>

            @if ($laporan->riwayatLaporan->isEmpty())
                <p class="rounded-lg bg-gray-50 p-6 text-center text-sm text-gray-500">
                    Belum ada catatan riwayat aktivitas untuk laporan ini.
                </p>
            @else
                <ol class="space-y-4 border-l-2 border-gray-200 pl-5">
                    @foreach ($laporan->riwayatLaporan as $riwayat)
                        <li class="relative rounded-lg border border-gray-200 bg-gray-50 p-4">
                            <span class="absolute -left-[27px] top-5 h-3 w-3 rounded-full border-2 border-white bg-brand-600"></span>
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $riwayat->id_status) }}">
                                        {{ $riwayat->status?->nama_status ?? '-' }}
                                    </span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ \App\Models\RiwayatLaporan::warnaPeran($riwayat->user?->role) }}">
                                        {{ $riwayat->labelPeranPelaku() }}
                                    </span>
                                    <span class="text-xs font-medium text-gray-800">{{ $riwayat->user?->name ?? '-' }}</span>
                                </div>
                                <span class="text-xs text-gray-500">{{ $riwayat->created_at?->format('d M Y H:i') ?? '-' }}</span>
                            </div>
                            <p class="mt-2 whitespace-pre-line text-sm text-gray-700">{{ $riwayat->catatan ?: '-' }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection
