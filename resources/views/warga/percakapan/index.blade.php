@extends('layouts.warga')

@section('title', 'Chat Bantuan Admin')

@section('content')
    @php($sedangDisaring = $cari !== '' || $status !== '')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Chat Bantuan Admin</h1>
            <p class="mt-0.5 text-sm text-gray-600">Hubungi admin untuk menanyakan kendala pelaporan atau layanan fasilitas kota.</p>
        </div>
        <a href="{{ route('warga.percakapan.create') }}"
           class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
            + Mulai Percakapan
        </a>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Total Percakapan</div>
            <div class="mt-2 text-2xl font-bold text-gray-900">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Terbuka</div>
            <div class="mt-2 text-2xl font-bold text-blue-700">{{ $ringkasan['terbuka'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Selesai</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $ringkasan['selesai'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Diarsipkan</div>
            <div class="mt-2 text-2xl font-bold text-gray-700">{{ $ringkasan['diarsipkan'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('warga.percakapan.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari subjek atau isi pesan..."
            class="w-full max-w-xs rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >

        <select name="status" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">Semua status</option>
            @foreach ($daftarStatus as $opsiStatus)
                <option value="{{ $opsiStatus }}" @selected($status === $opsiStatus)>{{ $opsiStatus }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">Filter</button>
        @if ($sedangDisaring)
            <a href="{{ route('warga.percakapan.index') }}"
               class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                Reset
            </a>
        @endif
    </form>

    <div class="space-y-3">
        @forelse ($daftarPercakapan as $percakapan)
            <article class="rounded-xl border border-gray-200 bg-white p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full px-2.5 py-0.5 font-semibold {{ \App\Models\PercakapanBantuan::warnaStatus($percakapan->status) }}">
                                {{ $percakapan->status }}
                            </span>
                            <span class="text-gray-500">{{ $percakapan->pesan_count }} pesan</span>
                            <span class="text-gray-500">
                                &middot; Diperbarui {{ ($percakapan->pesan_terakhir_pada ?? $percakapan->updated_at)?->format('d M Y H:i') ?? '-' }}
                            </span>
                        </div>
                        <h2 class="mt-2 text-base font-semibold text-gray-900">
                            <a href="{{ route('warga.percakapan.show', $percakapan) }}" class="hover:text-brand-700 hover:underline">
                                {{ $percakapan->subjek }}
                            </a>
                        </h2>
                        @if ($percakapan->pesanTerakhir)
                            <p class="mt-1 text-sm text-gray-600">
                                <span class="font-medium text-gray-800">{{ $percakapan->pesanTerakhir->pengirim?->name ?? 'Pengguna' }}:</span>
                                {{ \Illuminate\Support\Str::limit($percakapan->pesanTerakhir->isi_pesan, 120) }}
                            </p>
                        @endif
                    </div>

                    <div class="flex shrink-0 items-center gap-3 text-sm">
                        <a href="{{ route('warga.percakapan.show', $percakapan) }}" class="font-semibold text-brand-700 hover:underline">
                            Buka Chat
                        </a>
                        <form method="POST" action="{{ route('warga.percakapan.destroy', $percakapan) }}"
                              onsubmit="return confirm('Hapus percakapan &quot;{{ addslashes($percakapan->subjek) }}&quot;?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white p-10 text-center text-sm text-gray-500">
                @if ($sedangDisaring)
                    Tidak ada percakapan bantuan yang cocok dengan filter atau pencarian tersebut.
                @else
                    Belum ada percakapan bantuan. Klik <strong>+ Mulai Percakapan</strong> untuk menghubungi admin.
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $daftarPercakapan->links() }}</div>
@endsection
