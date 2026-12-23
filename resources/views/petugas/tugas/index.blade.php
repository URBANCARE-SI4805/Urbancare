@extends('layouts.app')

@section('title', 'Tugas Saya')

@section('content')
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Tugas Saya</h1>
        <p class="mt-1 text-sm text-slate-500 sm:text-base">Daftar laporan yang ditugaskan kepada Anda beserta riwayat penanganan.</p>
    </div>

    {{-- Ringkasan status tugas (Strip 3 kolom menyatu) --}}
    <div class="mb-5 grid grid-cols-1 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
        <a href="{{ route('petugas.tugas.index', ['status' => \App\Models\StatusLaporan::DITUGASKAN]) }}"
           class="block px-5 py-4 transition hover:bg-slate-50/70">
            <div class="text-xs font-medium text-slate-500">Ditugaskan</div>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasan['ditugaskan'] }}</p>
        </a>

        <a href="{{ route('petugas.tugas.index', ['status' => \App\Models\StatusLaporan::DIPROSES]) }}"
           class="block px-5 py-4 transition hover:bg-slate-50/70">
            <div class="text-xs font-medium text-slate-500">Diproses</div>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasan['diproses'] }}</p>
        </a>

        <a href="{{ route('petugas.tugas.index', ['status' => \App\Models\StatusLaporan::SELESAI]) }}"
           class="block px-5 py-4 transition hover:bg-slate-50/70">
            <div class="text-xs font-medium text-slate-500">Selesai</div>
            <p class="mt-1 text-2xl font-extrabold tabular-nums text-teal-700">{{ $ringkasan['selesai'] }}</p>
        </a>
    </div>

    {{-- Filter dan pencarian --}}
    <form method="GET" action="{{ route('petugas.tugas.index') }}"
          class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari Tugas</label>
            <input type="text"
                   id="cari"
                   name="cari"
                   value="{{ $filter['cari'] }}"
                   placeholder="Nomor tiket (URB-2026-0001), judul, atau lokasi..."
                   class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>

        <div>
            <label for="status" class="sr-only">Status</label>
            <select id="status"
                    name="status"
                    class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
                <option value="">Semua Status</option>
                @foreach ($daftarStatus as $status)
                    <option value="{{ $status->id_status }}" @selected((string) $filter['status'] === (string) $status->id_status)>
                        {{ $status->nama_status }}
                    </option>
                @endforeach
            </select>
        </div>

        <x-button type="submit" variant="primary">Filter</x-button>
        @if ($filter['cari'] !== '' || $filter['status'] !== '')
            <x-button :href="route('petugas.tugas.index')" variant="neutral">Reset</x-button>
        @endif
    </form>

    {{-- Mobile: Stacked Card List (1 frame HP, tanpa scroll horizontal) --}}
    <div class="space-y-3 md:hidden">
        @forelse ($daftarTugas as $laporan)
            <article class="rounded-2xl border border-slate-200 bg-white p-4">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-mono text-xs font-bold text-teal-700">{{ $laporan->nomor_tiket }}</span>
                    <x-status-badge :status="$laporan->status?->nama_status ?? '-'" />
                </div>
                <h3 class="mt-1.5 text-sm font-semibold text-slate-900">
                    <a href="{{ route('petugas.tugas.show', $laporan) }}" class="hover:text-teal-700">{{ $laporan->judul }}</a>
                </h3>
                <p class="mt-0.5 text-xs text-slate-500">{{ $laporan->alamat_lokasi }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $laporan->kategori?->nama_kategori ?? '-' }} &middot; {{ $laporan->wilayah?->nama_wilayah ?? '-' }}
                </p>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                    <span class="text-xs text-slate-400">{{ $laporan->updated_at?->diffForHumans() ?? '-' }}</span>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('petugas.tugas.show', $laporan) }}"
                           class="rounded-xl border border-teal-700 px-3 py-1.5 text-xs font-semibold text-teal-700 hover:bg-teal-50">
                            Detail
                        </a>
                        <x-petugas.tombol-selesaikan :laporan="$laporan" />
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">
                Belum ada tugas yang sesuai dengan filter.
            </div>
        @endforelse
    </div>

    {{-- Tabel daftar tugas (Desktop) --}}
    <div class="hidden overflow-x-auto rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] md:block">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-100 bg-slate-50/70 text-xs font-semibold text-slate-500">
                <tr>
                    <th class="w-12 px-4 py-3">No</th>
                    <th class="px-4 py-3">No. Tiket</th>
                    <th class="px-4 py-3">Judul &amp; Lokasi</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Wilayah</th>
                    <th class="px-4 py-3">Prioritas</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Terakhir Diperbarui</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($daftarTugas as $laporan)
                    @php
                        $namaPrioritas = $laporan->prioritas?->nama_prioritas;
                        $warnaPrioritas = match ($namaPrioritas) {
                            'Tinggi' => 'bg-rose-50 text-rose-700',
                            'Sedang' => 'bg-amber-50 text-amber-800',
                            'Rendah' => 'bg-emerald-50 text-emerald-800',
                            default => 'bg-slate-100 text-slate-700',
                        };
                    @endphp
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-slate-400">{{ $daftarTugas->firstItem() + $loop->index }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $laporan->nomor_tiket }}</td>
                        <td class="px-4 py-3.5">
                            <a href="{{ route('petugas.tugas.show', $laporan) }}" class="font-semibold text-slate-900 hover:text-teal-700 hover:underline">
                                {{ $laporan->judul }}
                            </a>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $laporan->alamat_lokasi }}</p>
                        </td>
                        <td class="px-4 py-3.5 text-slate-700">{{ $laporan->kategori?->nama_kategori ?? '–' }}</td>
                        <td class="px-4 py-3.5 text-slate-700">
                            {{ $laporan->wilayah?->nama_wilayah ?? '–' }}
                            @if ($laporan->wilayah?->induk)
                                <span class="block text-xs text-slate-500">{{ $laporan->wilayah->induk->nama_wilayah }}</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            @if ($namaPrioritas)
                                <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaPrioritas }}">{{ $namaPrioritas }}</span>
                            @else
                                <span class="text-slate-400">&ndash;</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            <x-status-badge :status="$laporan->status?->nama_status ?? '-'" />
                        </td>
                        <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-500">{{ $laporan->updated_at?->diffForHumans() ?? '–' }}</td>
                        <td class="whitespace-nowrap px-4 py-3.5">
                            <div class="flex items-center justify-end gap-2">
                                <a href="{{ route('petugas.tugas.show', $laporan) }}"
                                   class="inline-block rounded-lg border border-teal-700 px-3 py-1.5 text-xs font-semibold text-teal-700 transition hover:bg-teal-50">
                                    Detail
                                </a>
                                <x-petugas.tombol-selesaikan :laporan="$laporan" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="p-8 text-center text-slate-500">
                            Belum ada tugas yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-pagination :paginator="$daftarTugas" />
@endsection
