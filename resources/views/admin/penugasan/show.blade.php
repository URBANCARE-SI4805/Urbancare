@extends('layouts.app')

@section('title', 'Detail Penugasan')

@section('content')
    <div class="mb-4">
        <a href="{{ route('admin.penugasan.index', ['tab' => $sudahDitugaskan ? 'sudah' : 'belum']) }}"
           class="text-sm text-brand-700 hover:underline">&larr; Kembali ke daftar penugasan</a>
        <h1 class="mt-1 text-2xl font-bold text-gray-900">Detail Penugasan</h1>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Kiri: ringkasan laporan --}}
        <div class="space-y-4 rounded-lg border border-gray-200 bg-white p-5 lg:col-span-2">
            @php
                $namaPrioritas = $laporan->prioritas?->nama_prioritas;
                $warnaPrioritas = match ($namaPrioritas) {
                    'Tinggi' => 'bg-red-100 text-red-700',
                    'Sedang' => 'bg-yellow-100 text-yellow-700',
                    'Rendah' => 'bg-green-100 text-green-700',
                    default => 'bg-gray-100 text-gray-700',
                };
            @endphp

            <div class="flex flex-wrap items-center gap-3">
                <span class="font-mono text-sm text-gray-600">{{ $laporan->nomor_tiket }}</span>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $laporan->id_status) }}">
                    {{ $laporan->status?->nama_status }}
                </span>
                @if ($namaPrioritas)
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $warnaPrioritas }}">
                        Prioritas {{ $namaPrioritas }}
                    </span>
                @endif
            </div>

            <h2 class="text-xl font-semibold text-gray-900">{{ $laporan->judul }}</h2>

            <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-gray-500">Kategori</dt>
                    <dd class="font-medium">{{ $laporan->kategori?->nama_kategori ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Unit Penanganan</dt>
                    <dd class="font-medium">{{ $laporan->unit?->nama_unit ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Kelurahan</dt>
                    <dd class="font-medium">{{ $laporan->wilayah?->nama_wilayah ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500">Kecamatan</dt>
                    <dd class="font-medium">{{ $laporan->wilayah?->induk?->nama_wilayah ?? '-' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-gray-500">Alamat Lokasi</dt>
                    <dd class="font-medium">{{ $laporan->alamat_lokasi }}</dd>
                </div>
                @if ($laporan->petugas)
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Petugas Saat Ini</dt>
                        <dd class="font-medium">{{ $laporan->petugas->name }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        {{-- Kanan: form penugasan / info status --}}
        <div>
            @if ($bisaDitugaskan)
                <form method="POST" action="{{ route('admin.penugasan.simpan', $laporan) }}"
                      class="space-y-4 rounded-lg border border-gray-200 bg-white p-5">
                    @csrf
                    <h2 class="text-lg font-semibold text-gray-900">
                        {{ $sudahDitugaskan ? 'Ganti Petugas' : 'Tugaskan Petugas' }}
                    </h2>

                    <div>
                        <label for="id_petugas" class="mb-1 block text-sm font-medium text-gray-700">Petugas</label>
                        <select id="id_petugas" name="id_petugas"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
                            <option value="">— Pilih petugas —</option>
                            @foreach ($daftarPetugas as $petugas)
                                <option value="{{ $petugas->id_user }}"
                                    @selected((string) old('id_petugas', $laporan->id_petugas) === (string) $petugas->id_user)>
                                    {{ $petugas->name }} — {{ (int) $petugas->tugas_aktif_count }} tugas aktif
                                </option>
                            @endforeach
                        </select>
                        @error('id_petugas')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                            class="w-full rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                        {{ $sudahDitugaskan ? 'Ganti Petugas' : 'Tugaskan Petugas' }}
                    </button>
                </form>
            @else
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-5 text-sm text-blue-900">
                    Laporan ini berstatus <strong>{{ $laporan->status?->nama_status }}</strong> sehingga tidak dapat ditugaskan atau diganti petugasnya.
                </div>
            @endif
        </div>
    </div>
@endsection
