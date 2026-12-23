@extends('layouts.warga')

@section('title', 'Aspirasi & Saran Saya')

@section('content')
    @php($sedangDisaring = $cari !== '' || $status !== '')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Aspirasi &amp; Saran Saya</h1>
            <p class="mt-1 text-sm text-slate-500 sm:text-base">Sampaikan usulan perbaikan kota dan pantau tanggapan resmi dari admin.</p>
        </div>
        <x-button :href="route('warga.aspirasi.create')" variant="primary">+ Kirim Aspirasi / Saran</x-button>
    </div>

    <form method="GET" action="{{ route('warga.aspirasi.index') }}"
          class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari judul atau isi aspirasi..."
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
            <x-button :href="route('warga.aspirasi.index')" variant="neutral">Reset</x-button>
        @endif
    </form>

    @if ($daftarAspirasi->isEmpty())
        @if ($sedangDisaring)
            <x-empty-state judul="Tidak ada aspirasi" deskripsi="Tidak ada aspirasi atau saran yang cocok dengan filter atau pencarian tersebut." />
        @else
            <x-empty-state judul="Kamu belum pernah mengirim aspirasi atau saran.">
                <x-button :href="route('warga.aspirasi.create')" variant="primary">Kirim Aspirasi Pertama</x-button>
            </x-empty-state>
        @endif
    @else
        <div class="space-y-4">
            @foreach ($daftarAspirasi as $aspirasi)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-6 text-sm shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                    {{ $aspirasi->jenis }}
                                </span>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\AspirasiSaran::warnaStatus($aspirasi->status) }}">
                                    {{ $aspirasi->status }}
                                </span>
                                @if ($aspirasi->tanggapan_admin)
                                    <span class="rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700">
                                        Sudah Ditanggapi Admin
                                    </span>
                                @endif
                            </div>

                            <h2 class="mt-2 text-base font-semibold text-gray-900">
                                <a href="{{ route('warga.aspirasi.show', $aspirasi) }}" class="hover:text-brand-700 hover:underline">
                                    {{ $aspirasi->judul }}
                                </a>
                            </h2>

                            <p class="mt-1 text-gray-600">{{ \Illuminate\Support\Str::limit($aspirasi->isi, 140) }}</p>

                            <p class="mt-2 text-xs text-gray-500">
                                Wilayah: {{ $aspirasi->wilayah?->nama_wilayah ?? 'Umum / Seluruh Kota' }}
                                @if ($aspirasi->wilayah?->induk)
                                    ({{ $aspirasi->wilayah->induk->nama_wilayah }})
                                @endif
                                &middot; Dikirim {{ $aspirasi->created_at?->format('d M Y H:i') ?? '-' }}
                            </p>
                        </div>

                        <a href="{{ route('warga.aspirasi.show', $aspirasi) }}"
                           class="shrink-0 rounded-lg border border-brand-600 px-3.5 py-1.5 text-xs font-semibold text-brand-700 hover:bg-brand-50">
                            Detail
                        </a>
                    </div>
                </article>
            @endforeach
        </div>

        <x-pagination :paginator="$daftarAspirasi" />
    @endif
@endsection
