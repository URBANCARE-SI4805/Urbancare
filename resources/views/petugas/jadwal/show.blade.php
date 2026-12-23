@extends('layouts.app')

@section('title', 'Detail Jadwal Penanganan')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('petugas.jadwal.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal-700 hover:underline">
                <span aria-hidden="true">&larr;</span> Kembali ke Daftar Jadwal
            </a>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Detail Jadwal Penanganan</h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-petugas.tombol-selesaikan :laporan="$jadwal->laporan" ukuran="besar" />
            <x-button :href="route('petugas.jadwal.edit', $jadwal)" variant="neutral">Ubah</x-button>
            <x-button type="button"
                      variant="danger"
                      data-modal-hapus="modal-hapus-jadwal-detail"
                      data-hapus-url="{{ route('petugas.jadwal.destroy', $jadwal) }}"
                      data-hapus-nama="jadwal penanganan {{ $jadwal->laporan?->nomor_tiket ?? '' }}">
                Hapus
            </x-button>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        <section class="min-w-0 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)] {{ $jadwal->laporan ? 'xl:col-span-7' : 'xl:col-span-12' }}">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Jadwal Pelaksanaan</p>
                    <h2 class="mt-0.5 text-xl font-bold tabular-nums text-slate-900">
                        {{ $jadwal->tanggal_kunjungan?->format('d M Y') ?? '–' }}
                        @if ($jadwal->waktu_mulai)
                            <span class="text-base font-normal text-slate-500">&middot; Pukul {{ substr((string) $jadwal->waktu_mulai, 0, 5) }} WIB</span>
                        @endif
                    </h2>
                </div>
                <x-status-badge :status="$jadwal->status" />
            </div>

            <dl class="mt-5 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs font-medium text-slate-400">Tanggal Kunjungan</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $jadwal->tanggal_kunjungan?->format('d M Y') ?? '–' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Estimasi Selesai</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $jadwal->estimasi_selesai?->format('d M Y') ?? '–' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Waktu Mulai</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $jadwal->waktu_mulai ? substr((string) $jadwal->waktu_mulai, 0, 5).' WIB' : '–' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Petugas Pelaksana</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $jadwal->petugas?->name ?? '–' }}</dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-slate-100 pt-4 text-sm">
                <h3 class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Rencana Tindakan</h3>
                <p class="mt-2 max-w-[75ch] whitespace-pre-line leading-relaxed text-slate-800">{{ $jadwal->rencana_tindakan }}</p>
            </div>
        </section>

        @if ($jadwal->laporan)
            <section class="min-w-0 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)] xl:col-span-5 xl:self-start">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div class="min-w-0">
                        <p class="font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $jadwal->laporan->nomor_tiket }}</p>
                        <h3 class="mt-0.5 text-lg font-bold text-slate-900">{{ $jadwal->laporan->judul }}</h3>
                    </div>
                    <x-status-badge :status="$jadwal->laporan->status?->nama_status ?? '-'" />
                </div>

                <dl class="mt-5 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Kategori Masalah</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $jadwal->laporan->kategori?->nama_kategori ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Prioritas</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $jadwal->laporan->prioritas?->nama_prioritas ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Wilayah</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">
                            {{ $jadwal->laporan->wilayah?->nama_wilayah ?? '–' }}{{ $jadwal->laporan->wilayah?->induk ? ' / '.$jadwal->laporan->wilayah->induk->nama_wilayah : '' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Alamat Lokasi</dt>
                        <dd class="mt-0.5 font-medium text-slate-800">{{ $jadwal->laporan->alamat_lokasi }}</dd>
                    </div>
                </dl>

                @if (\Illuminate\Support\Facades\Route::has('petugas.tugas.show'))
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
                        <a href="{{ route('petugas.tugas.show', $jadwal->laporan) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-teal-700 hover:underline">
                            Lihat Detail Tugas &amp; Perbarui Progres <span aria-hidden="true">&rarr;</span>
                        </a>
                        <x-petugas.tombol-selesaikan :laporan="$jadwal->laporan" />
                    </div>
                @endif
            </section>
        @endif
    </div>

    <x-modal-hapus id="modal-hapus-jadwal-detail" judul="Hapus Jadwal Penanganan" />
@endsection
