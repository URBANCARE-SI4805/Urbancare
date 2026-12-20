@extends('layouts.app')

@section('title', 'Detail Inspeksi Fasilitas')

@section('content')
    <x-alert-notifikasi />

    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <a href="{{ route('petugas.inspeksi.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-gray-600 hover:text-brand-700">
                <span aria-hidden="true">&larr;</span> Kembali ke Daftar Inspeksi
            </a>
            <h1 class="mt-2 text-2xl font-bold text-gray-900">Detail Inspeksi Fasilitas</h1>
        </div>

        @if ((int) $inspeksi->id_petugas === (int) auth()->user()->id_user)
            <div class="flex items-center gap-2">
                <a href="{{ route('petugas.inspeksi.edit', $inspeksi) }}"
                   class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">
                    Ubah
                </a>
                <button type="button"
                        data-modal-hapus="modal-hapus-inspeksi-detail"
                        data-hapus-url="{{ route('petugas.inspeksi.destroy', $inspeksi) }}"
                        data-hapus-nama="catatan inspeksi {{ $inspeksi->fasilitas?->nama_fasilitas ?? '' }}"
                        class="cursor-pointer rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-red-700">
                    Hapus
                </button>
            </div>
        @endif
    </div>

    <div class="max-w-3xl space-y-5">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">Fasilitas yang Diperiksa</p>
                    <h2 class="mt-0.5 text-xl font-semibold text-gray-900">{{ $inspeksi->fasilitas?->nama_fasilitas ?? '-' }}</h2>
                </div>
                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\InspeksiFasilitas::warnaKondisi($inspeksi->kondisi) }}">
                    {{ $inspeksi->kondisi }}
                </span>
            </div>

            <dl class="mt-4 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-gray-500">Tanggal Inspeksi</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $inspeksi->tanggal_inspeksi?->format('d M Y') ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Petugas Pemeriksa</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $inspeksi->petugas?->name ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Jenis Fasilitas</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $inspeksi->fasilitas?->jenis ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Wilayah (Kelurahan / Kecamatan)</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">
                        {{ $inspeksi->fasilitas?->wilayah?->nama_wilayah ?? '-' }}{{ $inspeksi->fasilitas?->wilayah?->induk ? ' / '.$inspeksi->fasilitas->wilayah->induk->nama_wilayah : '' }}
                    </dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-gray-500">Alamat Fasilitas</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $inspeksi->fasilitas?->alamat ?? '-' }}</dd>
                </div>
            </dl>

            <div class="mt-5 border-t border-gray-100 pt-4 text-sm">
                <h3 class="font-medium text-gray-700">Catatan Hasil Inspeksi</h3>
                <p class="mt-2 whitespace-pre-line rounded-lg bg-gray-50 p-4 text-gray-800">{{ $inspeksi->catatan }}</p>
            </div>
        </div>

        @if ($tugasAktifFasilitas->isNotEmpty())
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-xs">
                <h2 class="text-lg font-semibold text-gray-900">Tugas Aktif Anda di Fasilitas Ini</h2>
                <p class="mt-0.5 text-sm text-gray-600">Selesaikan penanganan agar status laporan berubah menjadi Selesai dan pelapor dapat memberikan ulasan.</p>

                <ul class="mt-4 divide-y divide-gray-100">
                    @foreach ($tugasAktifFasilitas as $tugas)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                            <div class="min-w-0">
                                <div class="font-mono text-xs text-gray-500">{{ $tugas->nomor_tiket }}</div>
                                <a href="{{ route('petugas.tugas.show', $tugas) }}" class="font-medium text-brand-700 hover:underline">{{ $tugas->judul }}</a>
                                <span class="ml-1 rounded-full px-2 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $tugas->id_status) }}">{{ $tugas->status?->nama_status }}</span>
                            </div>
                            <x-petugas.tombol-selesaikan :laporan="$tugas" />
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <x-modal-hapus id="modal-hapus-inspeksi-detail" judul="Hapus Catatan Inspeksi" />
@endsection
