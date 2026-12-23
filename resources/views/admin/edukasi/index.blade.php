@extends('layouts.app')

@section('title', 'Konten Edukasi Kota')

@section('content')
    <?php $sedangDisaring = $cari !== '' || $kategori !== '' || $status !== ''; ?>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Konten Edukasi Kota</h1>
            <p class="mt-0.5 text-base text-slate-500">Kelola artikel dan panduan edukasi pemeliharaan fasilitas kota untuk warga.</p>
        </div>
        <x-button :href="route('admin.edukasi.create')">+ Tambah Konten</x-button>
    </div>

    <div class="mb-5 grid divide-y divide-slate-100 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Total Konten</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-teal-700">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Tayang (Publik)</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['tayang'] }}</div>
        </div>
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Draf</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['draf'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.edukasi.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari judul, ringkasan, atau isi</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Cari judul, ringkasan, atau isi..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>

        <select name="kategori" aria-label="Filter kategori"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua kategori</option>
            @foreach ($daftarKategori as $opsiKategori)
                <option value="{{ $opsiKategori }}" @selected($kategori === $opsiKategori)>{{ $opsiKategori }}</option>
            @endforeach
        </select>

        <select name="status" aria-label="Filter status"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua status</option>
            <option value="tayang" @selected($status === 'tayang')>Tayang</option>
            <option value="draf" @selected($status === 'draf')>Draf</option>
        </select>

        <x-button type="submit" size="sm">Filter</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('admin.edukasi.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    @if ($daftarEdukasi->isEmpty())
        <x-empty-state judul="Belum ada konten edukasi." deskripsi="{{ $sedangDisaring ? 'Tidak ada konten edukasi yang cocok dengan filter atau pencarian tersebut.' : 'Tambahkan artikel edukasi pertama untuk warga.' }}">
            @if ($sedangDisaring)
                <x-button :href="route('admin.edukasi.index')" variant="neutral" size="sm">Reset</x-button>
            @else
                <x-button :href="route('admin.edukasi.create')">+ Tambah Konten</x-button>
            @endif
        </x-empty-state>
    @else
        {{-- Mobile Stacked Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($daftarEdukasi as $edukasi)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('admin.edukasi.show', $edukasi) }}" class="text-sm font-bold text-slate-900 hover:text-teal-700">{{ $edukasi->judul }}</a>
                        <x-status-badge :status="$edukasi->labelStatus()" />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ $edukasi->kategori }} &middot; {{ ($edukasi->diterbitkan_pada ?? $edukasi->created_at)?->format('d-m-Y') ?? '–' }}</p>
                    <div class="mt-3 flex items-center justify-end gap-4 border-t border-slate-100 pt-2.5 text-xs font-semibold">
                        <a href="{{ route('admin.edukasi.show', $edukasi) }}" class="text-slate-600">Detail</a>
                        <a href="{{ route('admin.edukasi.edit', $edukasi) }}" class="text-teal-700">Ubah</a>
                        <button type="button"
                                data-modal-hapus="modal-hapus-edukasi"
                                data-hapus-url="{{ route('admin.edukasi.destroy', $edukasi) }}"
                                data-hapus-nama="{{ $edukasi->judul }}"
                                class="text-rose-600">Hapus</button>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-x-auto rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] md:block">
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 z-10 border-b border-slate-200 bg-slate-50/95 text-xs font-semibold text-slate-500">
                    <tr>
                        <th class="w-14 px-4 py-3 text-center">No</th>
                        <th class="px-4 py-3">Judul &amp; Ringkasan</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Penulis</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($daftarEdukasi as $edukasi)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-center tabular-nums text-slate-400">{{ $daftarEdukasi->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.edukasi.show', $edukasi) }}" class="font-semibold text-slate-900 hover:text-teal-700 hover:underline">{{ $edukasi->judul }}</a>
                                <p class="mt-0.5 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($edukasi->ringkasan ?: $edukasi->isi, 90) }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $edukasi->kategori }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">{{ $edukasi->penulis?->name ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3"><x-status-badge :status="$edukasi->labelStatus()" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">{{ ($edukasi->diterbitkan_pada ?? $edukasi->created_at)?->format('d-m-Y') ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex items-center justify-end gap-3 text-xs font-semibold">
                                    <a href="{{ route('admin.edukasi.show', $edukasi) }}" class="text-slate-600 hover:underline">Detail</a>
                                    <a href="{{ route('admin.edukasi.edit', $edukasi) }}" class="text-teal-700 hover:underline">Ubah</a>
                                    <button type="button"
                                            data-modal-hapus="modal-hapus-edukasi"
                                            data-hapus-url="{{ route('admin.edukasi.destroy', $edukasi) }}"
                                            data-hapus-nama="{{ $edukasi->judul }}"
                                            class="text-rose-600 hover:underline">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$daftarEdukasi" />
    @endif

    <x-modal-hapus id="modal-hapus-edukasi" judul="Hapus Konten Edukasi" />
@endsection
