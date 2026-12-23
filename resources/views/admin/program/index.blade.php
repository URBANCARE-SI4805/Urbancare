@extends('layouts.app')

@section('title', 'Program Pemeliharaan Kota')

@section('content')
    <?php
        $sedangDisaring = $cari !== '' || $status !== '';
        $totalProgram = $daftarProgram->total();
        $jumlahBerjalan = $daftarProgram->getCollection()->where('status', 'Berjalan')->count();
        $jumlahTerjadwal = $daftarProgram->getCollection()->where('status', 'Terjadwal')->count();
        $jumlahSelesai = $daftarProgram->getCollection()->where('status', 'Selesai')->count();
    ?>

    {{-- Page Header --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Program Pemeliharaan Kota</h1>
            <p class="mt-1 text-sm text-slate-500">Kelola jadwal dan status program pemeliharaan fasilitas kota secara terpusat.</p>
        </div>
        <x-button :href="route('admin.program.create')" variant="primary">
            + Tambah Program
        </x-button>
    </div>

    {{-- 4 Big KPI Cards --}}
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <x-kpi-card label="Total Program" :value="$totalProgram" sublabel="Seluruh program tercatat" :accent="true">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card label="Berjalan" :value="$jumlahBerjalan" sublabel="Aktif di halaman ini">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card label="Terjadwal" :value="$jumlahTerjadwal" sublabel="Menunggu pelaksanaan">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card label="Selesai" :value="$jumlahSelesai" sublabel="Tuntas di halaman ini">
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>
    </div>

    {{-- Unified Table Card (Toolbar + Desktop Table / Empty State) --}}
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_1px_2px_rgba(15,23,42,0.04)]">
        <form method="GET" action="{{ route('admin.program.index') }}"
              class="flex flex-wrap items-center gap-2.5 border-b border-slate-100 p-4">
            <div class="relative min-w-[200px] flex-1">
                <svg class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
                </svg>
                <input
                    type="text"
                    name="cari"
                    value="{{ $cari }}"
                    placeholder="Cari nama atau deskripsi program..."
                    class="w-full rounded-xl border border-slate-200 bg-slate-50/70 py-2 pr-4 pl-10 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none"
                >
            </div>

            <select name="status" class="rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
                <option value="">Semua status</option>
                @foreach ($daftarStatus as $opsiStatus)
                    <option value="{{ $opsiStatus }}" @selected($status === $opsiStatus)>{{ $opsiStatus }}</option>
                @endforeach
            </select>

            <x-button type="submit" variant="dark" size="sm" class="px-4 py-2 text-sm">Filter</x-button>
            @if ($sedangDisaring)
                <x-button :href="route('admin.program.index')" variant="neutral" size="sm" class="px-4 py-2 text-sm">Reset</x-button>
            @endif
        </form>

        @if ($daftarProgram->isEmpty())
            <div class="flex flex-col items-center justify-center px-6 py-14 text-center">
                <div class="flex h-16 w-16 items-center justify-center rounded-2xl bg-teal-50 text-teal-700">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                    </svg>
                </div>
                <h3 class="mt-4 text-base font-bold text-slate-900">
                    {{ $sedangDisaring ? 'Tidak ada program yang cocok' : 'Belum ada program pemeliharaan kota.' }}
                </h3>
                <p class="mt-1 max-w-md text-sm text-slate-500">
                    {{ $sedangDisaring ? 'Tidak ada program pemeliharaan yang cocok dengan filter atau pencarian tersebut.' : 'Buat jadwal pemeliharaan berkala agar fasilitas publik di kota selalu terawat.' }}
                </p>
                @if (! $sedangDisaring)
                    <div class="mt-5">
                        <x-button :href="route('admin.program.create')" variant="primary">+ Tambah Program</x-button>
                    </div>
                @endif
            </div>
        @else
            {{-- Mobile: Stacked Card List (390px) --}}
            <div class="divide-y divide-slate-100 md:hidden">
                @foreach ($daftarProgram as $program)
                    <article class="p-4">
                        <div class="flex items-start justify-between gap-2">
                            <a href="{{ route('admin.program.show', $program) }}" class="text-sm font-bold text-slate-900 hover:text-teal-700">
                                {{ $program->nama_program }}
                            </a>
                            <x-status-badge :status="$program->status" />
                        </div>
                        @if ($program->deskripsi)
                            <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($program->deskripsi, 100) }}</p>
                        @endif
                        <dl class="mt-3 grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <dt class="text-slate-400">Unit Penanganan</dt>
                                <dd class="font-medium text-slate-700">{{ $program->unit?->nama_unit ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-400">Periode</dt>
                                <dd class="font-medium text-slate-700">{{ $program->tanggal_mulai?->format('d-m-Y') ?? '-' }}</dd>
                            </div>
                        </dl>
                        <div class="mt-3 flex items-center justify-end gap-4 border-t border-slate-100 pt-2.5 text-xs font-semibold">
                            <a href="{{ route('admin.program.show', $program) }}" class="text-teal-700">Detail</a>
                            <a href="{{ route('admin.program.edit', $program) }}" class="text-slate-600">Ubah</a>
                            <form method="POST" action="{{ route('admin.program.destroy', $program) }}"
                                  onsubmit="return confirm('Hapus program &quot;{{ addslashes($program->nama_program) }}&quot;?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600">Hapus</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Desktop: Spacious Operational Table --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3.5">No</th>
                            <th scope="col" class="px-4 py-3.5">Nama Program</th>
                            <th scope="col" class="px-4 py-3.5">Unit Penanganan</th>
                            <th scope="col" class="px-4 py-3.5">Wilayah / Fasilitas</th>
                            <th scope="col" class="px-4 py-3.5">Periode</th>
                            <th scope="col" class="px-4 py-3.5">Status</th>
                            <th scope="col" class="px-4 py-3.5 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($daftarProgram as $program)
                            <tr class="transition hover:bg-slate-50/70">
                                <td class="px-4 py-4 text-slate-400 tabular-nums">{{ $daftarProgram->firstItem() + $loop->index }}</td>
                                <td class="px-4 py-4">
                                    <a href="{{ route('admin.program.show', $program) }}" class="font-semibold text-slate-900 hover:text-teal-700 hover:underline">
                                        {{ $program->nama_program }}
                                    </a>
                                    <p class="mt-0.5 line-clamp-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($program->deskripsi, 80) }}</p>
                                </td>
                                <td class="px-4 py-4 text-slate-700">{{ $program->unit?->nama_unit ?? '-' }}</td>
                                <td class="px-4 py-4 text-slate-700">
                                    <div>{{ $program->wilayah?->nama_wilayah ?? 'Seluruh wilayah' }}</div>
                                    @if ($program->fasilitas)
                                        <div class="text-xs text-slate-500">{{ $program->fasilitas->nama_fasilitas }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-slate-600 tabular-nums">
                                    <div>{{ $program->tanggal_mulai?->format('d-m-Y') ?? '-' }}</div>
                                    @if ($program->tanggal_selesai)
                                        <div class="text-xs text-slate-400">s/d {{ $program->tanggal_selesai->format('d-m-Y') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <x-status-badge :status="$program->status" />
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-end gap-3 text-xs font-semibold">
                                        <a href="{{ route('admin.program.show', $program) }}" class="text-teal-700 hover:underline">Detail</a>
                                        <a href="{{ route('admin.program.edit', $program) }}" class="text-slate-600 hover:underline">Ubah</a>
                                        <form method="POST" action="{{ route('admin.program.destroy', $program) }}"
                                              onsubmit="return confirm('Hapus program &quot;{{ addslashes($program->nama_program) }}&quot;?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <x-pagination :paginator="$daftarProgram" />
@endsection
