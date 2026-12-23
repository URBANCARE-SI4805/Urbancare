@extends('layouts.warga')

@section('title', 'Ulasan Penanganan Saya')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Ulasan Penanganan Saya</h1>
            <p class="mt-1 text-sm text-slate-500 sm:text-base">Berikan penilaian atas penanganan laporan yang sudah selesai dan lihat riwayat ulasanmu.</p>
        </div>
        @if (\Illuminate\Support\Facades\Route::has('warga.laporan.index'))
            <x-button :href="route('warga.laporan.index')" variant="neutral">Lihat Laporan Saya</x-button>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        {{-- Kiri (5 kolom): Laporan selesai yang siap diulas --}}
        <section class="min-w-0 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] xl:col-span-5 xl:self-start">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Laporan Selesai Siap Diulas</h2>
                <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-teal-700">{{ $laporanSiapDiulas->total() }} laporan</span>
            </div>

            @if ($laporanSiapDiulas->isEmpty())
                <div class="p-8 text-center text-sm text-slate-500">
                    Tidak ada laporan berstatus Selesai yang menunggu ulasan saat ini.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($laporanSiapDiulas as $laporan)
                        <div class="p-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $laporan->nomor_tiket }}</span>
                                <x-status-badge status="Selesai" />
                            </div>
                            <h3 class="mt-2 font-bold text-slate-900">{{ $laporan->judul }}</h3>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $laporan->kategori?->nama_kategori ?? '–' }}
                                &middot; {{ $laporan->wilayah?->nama_wilayah ?? '–' }}
                                @if ($laporan->unit)
                                    &middot; {{ $laporan->unit->nama_unit }}
                                @endif
                            </p>

                            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3">
                                @if (\Illuminate\Support\Facades\Route::has('warga.laporan.show'))
                                    <a href="{{ route('warga.laporan.show', $laporan) }}" class="text-xs font-semibold text-teal-700 hover:underline">
                                        Lihat Detail Laporan
                                    </a>
                                @else
                                    <span></span>
                                @endif
                                <x-button :href="route('warga.ulasan.create', $laporan)" size="sm">Beri Ulasan</x-button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($laporanSiapDiulas->hasPages())
                    <div class="border-t border-slate-100 px-5 py-3">{{ $laporanSiapDiulas->links() }}</div>
                @endif
            @endif
        </section>

        {{-- Kanan (7 kolom): Riwayat ulasan yang sudah dikirim --}}
        <section class="min-w-0 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] xl:col-span-7 xl:self-start">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Riwayat Ulasan Saya</h2>
                <span class="text-xs font-medium tabular-nums text-slate-400">{{ $daftarUlasan->total() }} ulasan</span>
            </div>

            @if ($daftarUlasan->isEmpty())
                <div class="p-10 text-center text-sm text-slate-500">
                    Kamu belum pernah mengirimkan ulasan penanganan.
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @foreach ($daftarUlasan as $ulasan)
                        <article class="p-6 text-sm">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $ulasan->laporan?->nomor_tiket ?? '–' }}</span>
                                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                            {{ str_repeat('★', $ulasan->rating) }}{{ str_repeat('☆', 5 - $ulasan->rating) }}
                                            ({{ $ulasan->rating }}/5 &middot; {{ \App\Models\UlasanPenanganan::labelRating($ulasan->rating) }})
                                        </span>
                                    </div>
                                    <h3 class="mt-1.5 font-bold text-slate-900">
                                        @if ($ulasan->laporan && \Illuminate\Support\Facades\Route::has('warga.laporan.show'))
                                            <a href="{{ route('warga.laporan.show', $ulasan->laporan) }}" class="hover:text-teal-700 hover:underline">
                                                {{ $ulasan->laporan->judul }}
                                            </a>
                                        @else
                                            {{ $ulasan->laporan?->judul ?? '–' }}
                                        @endif
                                    </h3>
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $ulasan->laporan?->kategori?->nama_kategori ?? '–' }}
                                        &middot; {{ $ulasan->laporan?->wilayah?->nama_wilayah ?? '–' }}
                                        @if ($ulasan->laporan?->unit)
                                            &middot; {{ $ulasan->laporan->unit->nama_unit }}
                                        @endif
                                    </p>
                                </div>
                                <time class="text-xs tabular-nums text-slate-400">{{ $ulasan->created_at?->format('d M Y H:i') ?? '–' }}</time>
                            </div>

                            <p class="mt-3 max-w-[75ch] whitespace-pre-line text-slate-700">{{ $ulasan->komentar }}</p>

                            <div class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-3 text-xs font-semibold">
                                <a href="{{ route('warga.ulasan.edit', $ulasan) }}" class="text-slate-700 hover:text-teal-700 hover:underline">Ubah</a>
                                <button type="button"
                                        data-modal-hapus="modal-hapus-ulasan-warga"
                                        data-hapus-url="{{ route('warga.ulasan.destroy', $ulasan) }}"
                                        data-hapus-nama="ulasan untuk laporan {{ $ulasan->laporan?->nomor_tiket ?? '' }}"
                                        class="cursor-pointer text-rose-600 hover:underline">
                                    Hapus
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($daftarUlasan->hasPages())
                    <div class="border-t border-slate-100 px-6 py-3">
                        <x-pagination :paginator="$daftarUlasan" />
                    </div>
                @endif
            @endif
        </section>
    </div>

    <x-modal-hapus id="modal-hapus-ulasan-warga" judul="Hapus Ulasan" />
@endsection
