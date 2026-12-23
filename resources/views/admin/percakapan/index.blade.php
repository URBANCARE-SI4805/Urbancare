@extends('layouts.app')

@section('title', 'Chat Bantuan Warga')

@section('content')
    <?php $sedangDisaring = $cari !== '' || $status !== ''; ?>

    <div class="mb-5">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Chat Bantuan Warga</h1>
        <p class="mt-0.5 text-base text-slate-500">Tanggapi pertanyaan warga, perbarui status percakapan, atau arsipkan percakapan yang telah selesai.</p>
    </div>

    <div class="mb-5 grid grid-cols-2 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:grid-cols-4 sm:divide-x sm:divide-y-0">
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Total Percakapan</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-teal-700">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Terbuka</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['terbuka'] }}</div>
        </div>
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Selesai</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['selesai'] }}</div>
        </div>
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Diarsipkan</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['diarsipkan'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.percakapan.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari percakapan</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Cari subjek, nama warga, atau isi pesan..."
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
            <x-button :href="route('admin.percakapan.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    @if ($daftarPercakapan->isEmpty())
        <x-empty-state judul="Belum ada percakapan bantuan dari warga." deskripsi="{{ $sedangDisaring ? 'Tidak ada percakapan bantuan yang cocok dengan filter atau pencarian tersebut.' : 'Percakapan bantuan yang dimulai warga akan tampil di sini.' }}">
            @if ($sedangDisaring)
                <x-button :href="route('admin.percakapan.index')" variant="neutral" size="sm">Reset</x-button>
            @endif
        </x-empty-state>
    @else
        <div class="space-y-3 md:hidden">
            @foreach ($daftarPercakapan as $percakapan)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4">
                    <div class="flex items-start justify-between gap-2">
                        <a href="{{ route('admin.percakapan.show', $percakapan) }}" class="text-sm font-bold text-slate-900 hover:text-teal-700">{{ $percakapan->subjek }}</a>
                        <x-status-badge :status="$percakapan->status" />
                    </div>
                    <p class="mt-1 text-xs text-slate-500">{{ $percakapan->warga?->name ?? '–' }} &middot; {{ $percakapan->pesan_count }} pesan</p>
                    <div class="mt-3 flex items-center justify-end gap-4 border-t border-slate-100 pt-2.5 text-xs font-semibold">
                        <a href="{{ route('admin.percakapan.show', $percakapan) }}" class="text-teal-700">Buka</a>
                        <button type="button"
                                data-modal-hapus="modal-hapus-percakapan"
                                data-hapus-url="{{ route('admin.percakapan.destroy', $percakapan) }}"
                                data-hapus-nama="{{ $percakapan->subjek }}"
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
                        <th class="px-4 py-3">Subjek &amp; Pesan Terakhir</th>
                        <th class="px-4 py-3">Warga</th>
                        <th class="px-4 py-3 text-center">Pesan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Pembaruan</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($daftarPercakapan as $percakapan)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-center tabular-nums text-slate-400">{{ $daftarPercakapan->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.percakapan.show', $percakapan) }}" class="font-semibold text-slate-900 hover:text-teal-700 hover:underline">{{ $percakapan->subjek }}</a>
                                @if ($percakapan->pesanTerakhir)
                                    <p class="mt-0.5 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($percakapan->pesanTerakhir->isi_pesan, 85) }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $percakapan->warga?->name ?? '–' }}</td>
                            <td class="px-4 py-3 text-center tabular-nums text-slate-600">{{ $percakapan->pesan_count }}</td>
                            <td class="whitespace-nowrap px-4 py-3"><x-status-badge :status="$percakapan->status" /></td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">{{ ($percakapan->pesan_terakhir_pada ?? $percakapan->updated_at)?->format('d-m-Y H:i') ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <div class="flex items-center justify-end gap-3 text-xs font-semibold">
                                    <a href="{{ route('admin.percakapan.show', $percakapan) }}" class="text-teal-700 hover:underline">Buka</a>
                                    <button type="button"
                                            data-modal-hapus="modal-hapus-percakapan"
                                            data-hapus-url="{{ route('admin.percakapan.destroy', $percakapan) }}"
                                            data-hapus-nama="{{ $percakapan->subjek }}"
                                            class="text-rose-600 hover:underline">Hapus</button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$daftarPercakapan" />
    @endif

    <x-modal-hapus id="modal-hapus-percakapan" judul="Hapus Percakapan Bantuan" />
@endsection
