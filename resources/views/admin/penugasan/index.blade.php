@extends('layouts.app')

@section('title', 'Penugasan Petugas')

@section('content')
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Penugasan Petugas</h1>
            <p class="mt-1 text-sm text-slate-500">Tugaskan petugas untuk laporan terverifikasi atau ganti petugas sebelum laporan diproses.</p>
        </div>

        <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
            <a href="{{ route('admin.penugasan.index', ['tab' => 'belum']) }}"
               class="rounded-lg px-4 py-2 text-xs font-semibold transition {{ $tab === 'belum' ? 'bg-teal-700 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                Belum Ditugaskan
            </a>
            <a href="{{ route('admin.penugasan.index', ['tab' => 'sudah']) }}"
               class="rounded-lg px-4 py-2 text-xs font-semibold transition {{ $tab === 'sudah' ? 'bg-teal-700 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                Sudah Ditugaskan
            </a>
        </div>
    </div>

    <div class="overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <form method="GET" action="{{ route('admin.penugasan.index') }}" class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <input type="text" name="cari" value="{{ $cari }}" placeholder="Cari judul atau nomor tiket..."
                   class="min-h-[44px] min-w-[220px] flex-1 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
            <x-button type="submit" variant="primary">Cari</x-button>
            @if ($cari !== '')
                <x-button :href="route('admin.penugasan.index', ['tab' => $tab])" variant="neutral">Reset</x-button>
            @endif
        </form>

        @if ($daftarLaporan->isEmpty())
            <div class="p-6">
                <x-empty-state
                    :judul="$tab === 'sudah' ? 'Belum ada laporan yang sudah ditugaskan.' : 'Belum ada laporan terverifikasi yang menunggu penugasan.'"
                    :deskripsi="$cari !== '' ? 'Coba ubah kata kunci pencarian atau reset filter.' : 'Laporan yang siap ditugaskan akan muncul di sini.'" />
            </div>
        @else
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($daftarLaporan as $laporan)
                    <article class="p-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold tabular-nums text-teal-700">{{ $laporan->nomor_tiket }}</span>
                            @if ($laporan->prioritas)
                                <span class="whitespace-nowrap rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $laporan->prioritas->nama_prioritas }}</span>
                            @endif
                        </div>
                        <h3 class="mt-1 text-sm font-semibold text-slate-900">{{ $laporan->judul }}</h3>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $laporan->kategori?->nama_kategori ?? '-' }} &middot; {{ $laporan->unit?->nama_unit ?? '-' }}
                            @if ($tab === 'sudah' && $laporan->petugas)
                                &middot; {{ $laporan->petugas->name }}
                            @endif
                        </p>
                        <div class="mt-3 flex justify-end">
                            <x-button :href="route('admin.penugasan.show', $laporan)" size="sm">
                                {{ $tab === 'sudah' ? 'Ganti Petugas' : 'Tugaskan' }}
                            </x-button>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500">
                        <tr>
                            <th class="w-12 px-4 py-3.5">No</th>
                            <th class="px-4 py-3.5">No. Tiket</th>
                            <th class="px-4 py-3.5">Judul</th>
                            <th class="px-4 py-3.5">Kategori</th>
                            <th class="px-4 py-3.5">Kelurahan</th>
                            <th class="px-4 py-3.5">Prioritas</th>
                            <th class="px-4 py-3.5">Unit</th>
                            @if ($tab === 'sudah')
                                <th class="px-4 py-3.5">Petugas</th>
                            @endif
                            <th class="px-4 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($daftarLaporan as $laporan)
                            <?php
                                $namaPrioritas = $laporan->prioritas?->nama_prioritas;
                                $warnaPrioritas = match ($namaPrioritas) {
                                    'Tinggi' => 'bg-rose-50 text-rose-700',
                                    'Sedang' => 'bg-amber-50 text-amber-800',
                                    'Rendah' => 'bg-emerald-50 text-emerald-800',
                                    default => 'bg-slate-100 text-slate-700',
                                };
                            ?>
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-slate-400">{{ $daftarLaporan->firstItem() + $loop->index }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $laporan->nomor_tiket }}</td>
                                <td class="px-4 py-3.5 font-semibold text-slate-900">{{ $laporan->judul }}</td>
                                <td class="px-4 py-3.5 text-slate-700">{{ $laporan->kategori?->nama_kategori ?? '–' }}</td>
                                <td class="px-4 py-3.5 text-slate-700">{{ $laporan->wilayah?->nama_wilayah ?? '–' }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    @if ($namaPrioritas)
                                        <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaPrioritas }}">{{ $namaPrioritas }}</span>
                                    @else
                                        <span class="text-slate-400">&ndash;</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-slate-700">{{ $laporan->unit?->nama_unit ?? '–' }}</td>
                                @if ($tab === 'sudah')
                                    <td class="whitespace-nowrap px-4 py-3.5 font-medium text-slate-800">{{ $laporan->petugas?->name ?? '–' }}</td>
                                @endif
                                <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                    <x-button :href="route('admin.penugasan.show', $laporan)" size="sm">
                                        {{ $tab === 'sudah' ? 'Ganti Petugas' : 'Tugaskan' }}
                                    </x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-pagination :paginator="$daftarLaporan" />
@endsection
