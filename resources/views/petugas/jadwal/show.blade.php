@extends('layouts.app')

@section('title', 'Detail Jadwal Penanganan')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('petugas.jadwal.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-gray-600 hover:text-brand-700">
                <span aria-hidden="true">&larr;</span> Kembali ke Daftar Jadwal
            </a>
            <h1 class="mt-2 text-2xl font-bold text-gray-900">Detail Jadwal Penanganan</h1>
        </div>

        <div class="flex items-center gap-2">
            <x-petugas.tombol-selesaikan :laporan="$jadwal->laporan" ukuran="besar" />
            <a href="{{ route('petugas.jadwal.edit', $jadwal) }}"
               class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">
                Ubah
            </a>
            <button type="button"
                    data-modal-hapus="modal-hapus-jadwal-detail"
                    data-hapus-url="{{ route('petugas.jadwal.destroy', $jadwal) }}"
                    data-hapus-nama="jadwal penanganan {{ $jadwal->laporan?->nomor_tiket ?? '' }}"
                    class="cursor-pointer rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-700">
                Hapus
            </button>
        </div>
    </div>

    <div class="max-w-3xl space-y-5">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">Jadwal Pelaksanaan</p>
                    <h2 class="mt-0.5 text-xl font-semibold text-gray-900">
                        {{ $jadwal->tanggal_kunjungan?->format('d M Y') ?? '-' }}
                        @if ($jadwal->waktu_mulai)
                            <span class="text-base font-normal text-gray-600">• Pukul {{ substr((string) $jadwal->waktu_mulai, 0, 5) }} WIB</span>
                        @endif
                    </h2>
                </div>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\JadwalPenanganan::warnaStatus($jadwal->status) }}">
                    {{ $jadwal->status }}
                </span>
            </div>

            <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-gray-500">Tanggal Kunjungan</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $jadwal->tanggal_kunjungan?->format('d M Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Estimasi Selesai</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $jadwal->estimasi_selesai?->format('d M Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Waktu Mulai</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $jadwal->waktu_mulai ? substr((string) $jadwal->waktu_mulai, 0, 5).' WIB' : '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Petugas Pelaksana</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $jadwal->petugas?->name ?? '-' }}</dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-gray-100 pt-4 text-sm">
                <h3 class="font-medium text-gray-700">Rencana Tindakan</h3>
                <p class="mt-2 whitespace-pre-line rounded-lg bg-gray-50 p-4 text-gray-800">{{ $jadwal->rencana_tindakan }}</p>
            </div>
        </div>

        @if ($jadwal->laporan)
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <p class="font-mono text-xs text-gray-500">{{ $jadwal->laporan->nomor_tiket }}</p>
                        <h3 class="mt-0.5 text-lg font-semibold text-gray-900">{{ $jadwal->laporan->judul }}</h3>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $jadwal->laporan->id_status) }}">
                        {{ $jadwal->laporan->status?->nama_status ?? '-' }}
                    </span>
                </div>

                <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-500">Kategori Masalah</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">{{ $jadwal->laporan->kategori?->nama_kategori ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Prioritas</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">{{ $jadwal->laporan->prioritas?->nama_prioritas ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Wilayah</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">
                            {{ $jadwal->laporan->wilayah?->nama_wilayah ?? '-' }}{{ $jadwal->laporan->wilayah?->induk ? ' / '.$jadwal->laporan->wilayah->induk->nama_wilayah : '' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Alamat Lokasi</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">{{ $jadwal->laporan->alamat_lokasi }}</dd>
                    </div>
                </dl>

                @if (\Illuminate\Support\Facades\Route::has('petugas.tugas.show'))
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">
                        <a href="{{ route('petugas.tugas.show', $jadwal->laporan) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline">
                            Lihat Detail Tugas &amp; Perbarui Progres <span aria-hidden="true">&rarr;</span>
                        </a>
                        <x-petugas.tombol-selesaikan :laporan="$jadwal->laporan" />
                    </div>
                @endif
            </div>
        @endif
    </div>

    <x-modal-hapus id="modal-hapus-jadwal-detail" judul="Hapus Jadwal Penanganan" />
@endsection
