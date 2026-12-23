@extends('layouts.app')

@section('title', 'Aspirasi & Saran Warga')

@section('content')
    <?php $sedangDisaring = $cari !== '' || $status !== ''; ?>

    <div class="mb-5">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Aspirasi &amp; Saran Warga</h1>
        <p class="mt-0.5 text-base text-slate-500">Tinjau, tanggapi, dan kelola aspirasi serta saran yang disampaikan warga.</p>
    </div>

    <div class="mb-5 grid grid-cols-2 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:grid-cols-5 sm:divide-x sm:divide-y-0">
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Total Aspirasi</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-teal-700">{{ $ringkasanStatus['total'] }}</div>
        </div>
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Baru</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasanStatus['baru'] }}</div>
        </div>
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Ditinjau</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasanStatus['ditinjau'] }}</div>
        </div>
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Ditindaklanjuti</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasanStatus['ditindaklanjuti'] }}</div>
        </div>
        <div class="px-4 py-3">
            <div class="text-xs font-medium text-slate-500">Selesai</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasanStatus['selesai'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.aspirasi.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari aspirasi</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Cari judul, isi, atau nama warga..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>

        <select name="status" aria-label="Filter status"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua status</option>
            @foreach ($daftarStatus as $opsiStatus)
                <option value="{{ $opsiStatus }}" @selected($status === $opsiStatus)>{{ $opsiStatus }}</option>
            @endforeach
        </select>

        <x-button type="submit" size="sm">Filter</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('admin.aspirasi.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    @if ($daftarAspirasi->isEmpty())
        <x-empty-state judul="Belum ada aspirasi atau saran dari warga." deskripsi="{{ $sedangDisaring ? 'Tidak ada aspirasi atau saran yang cocok dengan filter atau pencarian tersebut.' : 'Aspirasi dan saran yang dikirim warga akan tampil di sini.' }}">
            @if ($sedangDisaring)
                <x-button :href="route('admin.aspirasi.index')" variant="neutral" size="sm">Reset</x-button>
            @endif
        </x-empty-state>
    @else
        <div class="space-y-3 md:hidden">
            @foreach ($daftarAspirasi as $aspirasi)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('admin.aspirasi.show', $aspirasi) }}" class="text-sm font-bold text-slate-900 hover:text-teal-700">{{ $aspirasi->judul }}</a>
                        <x-status-badge :status="$aspirasi->status" />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ $aspirasi->warga?->name ?? '–' }} &middot; {{ $aspirasi->jenis }}</p>
                    <div class="mt-3 flex items-center justify-end gap-4 border-t border-slate-100 pt-2.5 text-xs font-semibold">
                        <a href="{{ route('admin.aspirasi.show', $aspirasi) }}" class="text-teal-700">Detail</a>
                        <button type="button"
                                data-modal-hapus="modal-hapus-aspirasi"
                                data-hapus-url="{{ route('admin.aspirasi.destroy', $aspirasi) }}"
                                data-hapus-nama="{{ $aspirasi->judul }}"
                                class="text-rose-600">Hapus</button>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="hidden overflow-x-auto rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] md:block">
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 z-10 border-b border-slate-200 bg-slate-50/95 text-xs font-semibold text-slate-500">
                    <tr>
                        <th class="w-14 px-4 py-3 text-center">No</th>
                        <th class="px-4 py-3">Judul &amp; Ringkasan</th>
                        <th class="px-4 py-3">Pengirim</th>
                        <th class="px-4 py-3">Jenis / Wilayah</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($daftarAspirasi as $aspirasi)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-center tabular-nums text-slate-400">{{ $daftarAspirasi->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.aspirasi.show', $aspirasi) }}" class="font-semibold text-slate-900 hover:text-teal-700 hover:underline">{{ $aspirasi->judul }}</a>
                                <p class="mt-0.5 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($aspirasi->isi, 80) }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $aspirasi->warga?->name ?? '–' }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                <div>{{ $aspirasi->jenis }}</div>
                                <div class="text-xs text-slate-500">{{ $aspirasi->wilayah?->nama_wilayah ?? 'Umum / Seluruh Kota' }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3"><x-status-badge :status="$aspirasi->status" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">{{ $aspirasi->created_at?->format('d-m-Y') ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex items-center justify-end gap-3 text-xs font-semibold">
                                    <a href="{{ route('admin.aspirasi.show', $aspirasi) }}" class="text-teal-700 hover:underline">Detail</a>
                                    <button type="button"
                                            data-modal-hapus="modal-hapus-aspirasi"
                                            data-hapus-url="{{ route('admin.aspirasi.destroy', $aspirasi) }}"
                                            data-hapus-nama="{{ $aspirasi->judul }}"
                                            class="text-rose-600 hover:underline">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$daftarAspirasi" />
    @endif

    <x-modal-hapus id="modal-hapus-aspirasi" judul="Hapus Aspirasi" />
@endsection
