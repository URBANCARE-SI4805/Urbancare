@extends('layouts.app')

@section('title', 'Detail Inspeksi Fasilitas')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('petugas.inspeksi.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal-700 hover:underline">
                <span aria-hidden="true">&larr;</span> Kembali ke Daftar Inspeksi
            </a>
            <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Detail Inspeksi Fasilitas</h1>
        </div>

        @if ((int) $inspeksi->id_petugas === (int) auth()->user()->id_user)
            <div class="flex flex-wrap items-center gap-2">
                <x-button :href="route('petugas.inspeksi.edit', $inspeksi)" variant="neutral">Ubah</x-button>
                <x-button type="button"
                          variant="danger"
                          data-modal-hapus="modal-hapus-inspeksi-detail"
                          data-hapus-url="{{ route('petugas.inspeksi.destroy', $inspeksi) }}"
                          data-hapus-nama="catatan inspeksi {{ $inspeksi->fasilitas?->nama_fasilitas ?? '' }}">
                    Hapus
                </x-button>
            </div>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        <section class="min-w-0 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)] {{ $tugasAktifFasilitas->isNotEmpty() ? 'xl:col-span-7' : 'xl:col-span-12' }}">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div>
                    <p class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Fasilitas yang Diperiksa</p>
                    <h2 class="mt-0.5 text-xl font-bold text-slate-900">{{ $inspeksi->fasilitas?->nama_fasilitas ?? '–' }}</h2>
                </div>
                <span class="inline-flex items-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\InspeksiFasilitas::warnaKondisi($inspeksi->kondisi) }}">
                    {{ $inspeksi->kondisi }}
                </span>
            </div>

            <dl class="mt-5 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs font-medium text-slate-400">Tanggal Inspeksi</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $inspeksi->tanggal_inspeksi?->format('d M Y') ?? '–' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Petugas Pemeriksa</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $inspeksi->petugas?->name ?? '–' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Jenis Fasilitas</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">{{ $inspeksi->fasilitas?->jenis ?? '–' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium text-slate-400">Wilayah (Kelurahan / Kecamatan)</dt>
                    <dd class="mt-0.5 font-semibold text-slate-900">
                        {{ $inspeksi->fasilitas?->wilayah?->nama_wilayah ?? '–' }}{{ $inspeksi->fasilitas?->wilayah?->induk ? ' / '.$inspeksi->fasilitas->wilayah->induk->nama_wilayah : '' }}
                    </dd>
                </div>
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-xs font-medium text-slate-400">Alamat Fasilitas</dt>
                    <dd class="mt-0.5 font-medium text-slate-800">{{ $inspeksi->fasilitas?->alamat ?? '–' }}</dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-slate-100 pt-4 text-sm">
                <h3 class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Catatan Hasil Inspeksi</h3>
                <p class="mt-2 max-w-[75ch] whitespace-pre-line leading-relaxed text-slate-800">{{ $inspeksi->catatan }}</p>
            </div>
        </section>

        @if ($tugasAktifFasilitas->isNotEmpty())
            <section class="min-w-0 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)] xl:col-span-5 xl:self-start">
                <h2 class="text-base font-bold text-slate-900">Tugas Aktif Anda di Fasilitas Ini</h2>
                <p class="mt-1 text-sm text-slate-500">Selesaikan penanganan agar status laporan berubah menjadi Selesai dan pelapor dapat memberikan ulasan.</p>

                <ul class="mt-4 divide-y divide-slate-100">
                    @foreach ($tugasAktifFasilitas as $tugas)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $tugas->nomor_tiket }}</span>
                                    <x-status-badge :status="$tugas->status?->nama_status ?? '-'" />
                                </div>
                                <a href="{{ route('petugas.tugas.show', $tugas) }}" class="mt-1 block font-semibold text-slate-900 hover:text-teal-700 hover:underline">{{ $tugas->judul }}</a>
                            </div>
                            <x-petugas.tombol-selesaikan :laporan="$tugas" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>

    <x-modal-hapus id="modal-hapus-inspeksi-detail" judul="Hapus Catatan Inspeksi" />
@endsection
