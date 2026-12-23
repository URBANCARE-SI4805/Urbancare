@extends('layouts.warga')

@section('title', 'Chat Bantuan Admin')

@section('content')
    @php($sedangDisaring = $cari !== '' || $status !== '')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Chat Bantuan Admin</h1>
            <p class="mt-1 text-sm text-slate-500 sm:text-base">Hubungi admin untuk menanyakan kendala pelaporan atau layanan fasilitas kota.</p>
        </div>
        <x-button :href="route('warga.percakapan.create')" variant="primary">+ Mulai Percakapan</x-button>
    </div>

    <div class="mb-5 grid grid-cols-2 divide-y divide-slate-100 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:grid-cols-4 sm:divide-x sm:divide-y-0">
        <div class="px-5 py-4">
            <div class="text-xs font-medium text-slate-500">Total Percakapan</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-teal-700">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="px-5 py-4">
            <div class="text-xs font-medium text-slate-500">Terbuka</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasan['terbuka'] }}</div>
        </div>
        <div class="px-5 py-4">
            <div class="text-xs font-medium text-slate-500">Selesai</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasan['selesai'] }}</div>
        </div>
        <div class="px-5 py-4">
            <div class="text-xs font-medium text-slate-500">Diarsipkan</div>
            <div class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $ringkasan['diarsipkan'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('warga.percakapan.index') }}"
          class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari subjek atau isi pesan..."
            class="min-h-[44px] min-w-[220px] flex-1 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none"
        >

        <select name="status" class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua status</option>
            @foreach ($daftarStatus as $opsiStatus)
                <option value="{{ $opsiStatus }}" @selected($status === $opsiStatus)>{{ $opsiStatus }}</option>
            @endforeach
        </select>

        <x-button type="submit" variant="primary">Filter</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('warga.percakapan.index')" variant="neutral">Reset</x-button>
        @endif
    </form>

    <div class="space-y-3">
        @forelse ($daftarPercakapan as $percakapan)
            <article class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition hover:border-teal-300">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <x-status-badge :status="$percakapan->status" />
                            <span class="tabular-nums text-slate-500">{{ $percakapan->pesan_count }} pesan</span>
                            <span class="tabular-nums text-slate-400">
                                &middot; Diperbarui {{ ($percakapan->pesan_terakhir_pada ?? $percakapan->updated_at)?->format('d M Y H:i') ?? '–' }}
                            </span>
                        </div>
                        <h2 class="mt-2 text-base font-bold text-slate-900">
                            <a href="{{ route('warga.percakapan.show', $percakapan) }}" class="hover:text-teal-700 hover:underline">
                                {{ $percakapan->subjek }}
                            </a>
                        </h2>
                        @if ($percakapan->pesanTerakhir)
                            <p class="mt-1 text-sm text-slate-600">
                                <span class="font-semibold text-slate-800">{{ $percakapan->pesanTerakhir->pengirim?->name ?? 'Pengguna' }}:</span>
                                {{ \Illuminate\Support\Str::limit($percakapan->pesanTerakhir->isi_pesan, 120) }}
                            </p>
                        @endif
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <x-button :href="route('warga.percakapan.show', $percakapan)" size="sm">Buka Chat</x-button>
                        <button type="button"
                                data-modal-hapus="modal-hapus-percakapan-warga"
                                data-hapus-url="{{ route('warga.percakapan.destroy', $percakapan) }}"
                                data-hapus-nama="percakapan {{ $percakapan->subjek }}"
                                class="inline-flex min-h-[38px] cursor-pointer items-center rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                            Hapus
                        </button>
                    </div>
                </div>
            </article>
        @empty
            @if ($sedangDisaring)
                <x-empty-state judul="Tidak ada percakapan bantuan yang cocok dengan filter atau pencarian tersebut." />
            @else
                <x-empty-state judul="Belum ada percakapan bantuan." deskripsi="Klik + Mulai Percakapan untuk menghubungi admin." />
            @endif
        @endforelse
    </div>

    <x-pagination :paginator="$daftarPercakapan" />

    <x-modal-hapus id="modal-hapus-percakapan-warga" judul="Hapus Percakapan" />
@endsection
