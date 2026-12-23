@extends('layouts.app')

@section('title', 'Ulasan Penanganan Warga')

@section('content')
    <?php $sedangDisaring = $cari !== '' || $rating !== ''; ?>

    <div class="mb-5">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Ulasan Penanganan Warga</h1>
        <p class="mt-0.5 text-base text-slate-500">Pantau tingkat kepuasan warga terhadap laporan yang telah selesai ditangani.</p>
    </div>

    {{-- Strip Ringkasan 2 Kolom --}}
    <div class="mb-5 grid divide-y divide-slate-100 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:grid-cols-2 sm:divide-x sm:divide-y-0">
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Total Ulasan</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-teal-700">{{ $totalUlasan }}</div>
        </div>
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Rata-rata Rating</div>
            <div class="mt-0.5 flex items-baseline gap-1.5">
                <span class="text-2xl font-bold tabular-nums text-amber-600">{{ number_format($rataRataRating, 2) }}</span>
                <span class="text-sm text-slate-400">/ 5.00</span>
            </div>
        </div>
    </div>

    {{-- Toolbar Pencarian & Filter --}}
    <form method="GET" action="{{ route('admin.ulasan.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari ulasan</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Cari no. tiket, judul laporan, warga, atau komentar..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>

        <select name="rating" aria-label="Filter rating"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua rating</option>
            @for ($nilai = 5; $nilai >= 1; $nilai--)
                <option value="{{ $nilai }}" @selected($rating === (string) $nilai)>
                    {{ $nilai }} Bintang ({{ \App\Models\UlasanPenanganan::labelRating($nilai) }})
                </option>
            @endfor
        </select>

        <x-button type="submit" size="sm">Filter</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('admin.ulasan.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    @if ($daftarUlasan->isEmpty())
        <x-empty-state judul="Belum ada ulasan penanganan dari warga." deskripsi="{{ $sedangDisaring ? 'Tidak ada ulasan yang cocok dengan filter atau pencarian tersebut.' : 'Ulasan akan muncul setelah warga menilai laporan yang telah selesai ditangani.' }}">
            @if ($sedangDisaring)
                <x-button :href="route('admin.ulasan.index')" variant="neutral" size="sm">Reset</x-button>
            @endif
        </x-empty-state>
    @else
        {{-- Mobile Stacked Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($daftarUlasan as $ulasan)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-bold text-teal-700">{{ $ulasan->laporan?->nomor_tiket ?? '–' }}</span>
                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">{{ $ulasan->rating }}/5 ★</span>
                    </div>
                    <h3 class="mt-1 text-sm font-bold text-slate-900">{{ $ulasan->laporan?->judul ?? '–' }}</h3>
                    <p class="mt-1 text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($ulasan->komentar, 100) }}</p>
                    <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 text-xs text-slate-500">
                        <span>{{ $ulasan->warga?->name ?? '–' }}</span>
                        <a href="{{ route('admin.ulasan.show', $ulasan) }}" class="font-semibold text-teal-700">Detail &rarr;</a>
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
                        <th class="px-4 py-3">Laporan</th>
                        <th class="px-4 py-3">Warga</th>
                        <th class="px-4 py-3">Rating</th>
                        <th class="px-4 py-3">Komentar</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($daftarUlasan as $ulasan)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="px-4 py-3 text-center tabular-nums text-slate-400">{{ $daftarUlasan->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3">
                                <div class="font-mono text-xs text-teal-700">{{ $ulasan->laporan?->nomor_tiket ?? '–' }}</div>
                                <div class="font-semibold text-slate-900">{{ $ulasan->laporan?->judul ?? '–' }}</div>
                                <div class="text-xs text-slate-500">{{ $ulasan->laporan?->unit?->nama_unit ?? '–' }}</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 font-medium text-slate-800">{{ $ulasan->warga?->name ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="inline-block rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                    {{ str_repeat('★', $ulasan->rating) }}{{ str_repeat('☆', 5 - $ulasan->rating) }} ({{ $ulasan->rating }}/5)
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($ulasan->komentar, 80) }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-xs tabular-nums text-slate-500">{{ $ulasan->created_at?->format('d-m-Y') ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-center text-xs font-semibold">
                                <a href="{{ route('admin.ulasan.show', $ulasan) }}" class="text-teal-700 hover:underline">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$daftarUlasan" />
    @endif
@endsection
