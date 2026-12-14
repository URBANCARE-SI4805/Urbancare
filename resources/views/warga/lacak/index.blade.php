@extends('layouts.warga')

@section('title', 'Lacak Laporan')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Lacak Status Laporan</h1>
        <p class="mt-1 text-sm text-gray-600">
            Masukkan nomor tiket laporan (contoh: <span class="font-mono font-medium text-gray-800">URB-2026-0001</span>) untuk memantau status dan perkembangan penanganannya.
        </p>
    </div>

    <section class="mb-6 rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
        <form method="GET" action="{{ route('warga.lacak') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[240px] flex-1">
                <label for="tiket" class="mb-1 block text-sm font-medium text-gray-700">Nomor Tiket Laporan</label>
                <input
                    id="tiket"
                    type="text"
                    name="tiket"
                    value="{{ old('tiket', $tiket) }}"
                    placeholder="Contoh: URB-2026-0001"
                    autocomplete="off"
                    class="w-full rounded-lg border border-gray-300 px-3.5 py-2.5 font-mono text-sm uppercase focus:border-brand-600 focus:outline-none"
                >
                @error('tiket')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
                    Lacak Laporan
                </button>
                @if ($sudahMencari)
                    <a href="{{ route('warga.lacak') }}" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    @if ($laporan !== null)
        @php
            $statusSekarang = (int) $laporan->id_status;
            $ditolak = $statusSekarang === \App\Models\StatusLaporan::DITOLAK;
            $pemilik = auth()->check() && (int) auth()->id() === (int) $laporan->id_pelapor;
        @endphp

        <section class="mb-6 space-y-5 rounded-xl border border-gray-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono text-sm font-semibold text-brand-700">{{ $laporan->nomor_tiket }}</span>
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\StatusLaporan::warna($statusSekarang) }}">
                            {{ $laporan->status?->nama_status ?? '-' }}
                        </span>
                    </div>
                    <h2 class="mt-2 text-xl font-bold text-gray-900">{{ $laporan->judul }}</h2>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Dilaporkan pada {{ $laporan->created_at?->format('d M Y H:i') ?? '-' }}
                    </p>
                </div>

                @if ($pemilik)
                    <a href="{{ route('warga.laporan.show', $laporan) }}"
                       class="rounded-lg border border-brand-600 px-4 py-2 text-sm font-semibold text-brand-700 hover:bg-brand-50">
                        Lihat Detail Lengkap
                    </a>
                @endif
            </div>

            @if ($ditolak)
                <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                    <div class="font-semibold">Laporan Ditolak</div>
                    <p class="mt-1 whitespace-pre-line">
                        {{ $laporan->alasan_penolakan ?: 'Laporan tidak dapat diproses lebih lanjut oleh admin.' }}
                    </p>
                </div>
            @else
                <ol class="grid gap-3 sm:grid-cols-5">
                    @foreach ($tahapanStatus as $index => $tahap)
                        @php
                            $idTahap = (int) $tahap->id_status;
                            $selesai = $idTahap < $statusSekarang || ($idTahap === \App\Models\StatusLaporan::SELESAI && $statusSekarang === \App\Models\StatusLaporan::SELESAI);
                            $aktif = $idTahap === $statusSekarang && ! $selesai;
                        @endphp
                        <li class="rounded-lg border p-3 text-sm {{ $aktif ? 'border-brand-600 bg-brand-50' : ($selesai ? 'border-green-200 bg-green-50' : 'border-gray-200 bg-gray-50') }}">
                            <div class="flex items-center gap-2">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $aktif ? 'bg-brand-600 text-white' : ($selesai ? 'bg-green-600 text-white' : 'bg-gray-200 text-gray-600') }}">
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

            <dl class="grid gap-x-6 gap-y-3 border-t border-gray-100 pt-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <dt class="text-gray-500">Kategori Masalah</dt>
                    <dd class="font-medium text-gray-900">{{ $laporan->kategori?->nama_kategori ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Wilayah</dt>
                    <dd class="font-medium text-gray-900">
                        {{ $laporan->wilayah?->nama_wilayah ?? '-' }}@if ($laporan->wilayah?->induk), {{ $laporan->wilayah->induk->nama_wilayah }}@endif
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Prioritas</dt>
                    <dd class="font-medium text-gray-900">{{ $laporan->prioritas?->nama_prioritas ?? 'Belum ditetapkan' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Unit Penanganan</dt>
                    <dd class="font-medium text-gray-900">{{ $laporan->unit?->nama_unit ?? 'Belum ditetapkan' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Petugas Lapangan</dt>
                    <dd class="font-medium text-gray-900">{{ $laporan->petugas?->name ?? 'Belum ditugaskan' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Alamat Lokasi</dt>
                    <dd class="font-medium text-gray-900">{{ $laporan->alamat_lokasi }}</dd>
                </div>
            </dl>

            <div class="border-t border-gray-100 pt-4">
                <h3 class="text-base font-semibold text-gray-900">Riwayat Progres Penanganan</h3>

                @if ($laporan->progresPenanganan->isEmpty())
                    <p class="mt-2 text-sm text-gray-500">Belum ada catatan progres penanganan dari petugas.</p>
                @else
                    <ol class="mt-3 space-y-3">
                        @foreach ($laporan->progresPenanganan as $progres)
                            <li class="rounded-lg border border-gray-200 bg-gray-50 p-4 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $progres->id_status) }}">
                                        {{ $progres->status?->nama_status ?? '-' }}
                                    </span>
                                    <span class="text-xs text-gray-500">
                                        {{ $progres->created_at?->format('d M Y H:i') ?? '-' }}
                                        @if ($progres->petugas)
                                            &middot; {{ $progres->petugas->name }}
                                        @endif
                                    </span>
                                </div>
                                <p class="mt-2 whitespace-pre-line text-gray-800">{{ $progres->catatan }}</p>
                                @if ($progres->hasil_penanganan)
                                    <div class="mt-2 rounded border border-emerald-200 bg-emerald-50 p-3 text-emerald-900">
                                        <div class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Hasil Penanganan</div>
                                        <p class="mt-1 whitespace-pre-line">{{ $progres->hasil_penanganan }}</p>
                                    </div>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </section>
    @elseif ($sudahMencari)
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <div class="font-semibold">Tiket Tidak Ditemukan</div>
            <p class="mt-1">
                Laporan dengan nomor tiket <span class="font-mono font-semibold">{{ $tiket }}</span> tidak ditemukan di sistem. Pastikan format dan nomor tiket sudah benar.
            </p>
        </div>
    @endif

    @if ($laporanTerbaruWarga->isNotEmpty())
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="text-base font-semibold text-gray-900">Pintasan Laporan Terbaru Anda</h2>
                <a href="{{ route('warga.laporan.index') }}" class="text-xs font-medium text-brand-700 hover:underline">Lihat semua laporan</a>
            </div>
            <div class="divide-y divide-gray-100">
                @foreach ($laporanTerbaruWarga as $item)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                        <div>
                            <a href="{{ route('warga.lacak', ['tiket' => $item->nomor_tiket]) }}" class="font-mono font-semibold text-brand-700 hover:underline">
                                {{ $item->nomor_tiket }}
                            </a>
                            <span class="mx-1 text-gray-300">&bull;</span>
                            <span class="font-medium text-gray-900">{{ $item->judul }}</span>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $item->id_status) }}">
                            {{ $item->status?->nama_status ?? '-' }}
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection
