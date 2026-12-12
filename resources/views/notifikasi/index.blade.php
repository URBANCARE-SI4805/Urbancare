@extends(auth()->user()?->isWarga() ? 'layouts.warga' : 'layouts.app')

@section('title', 'Notifikasi')

@section('content')
    @php($sedangDisaring = $cari !== '' || $statusBaca !== '' || $tipe !== '')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Notifikasi</h1>
            <p class="mt-0.5 text-sm text-gray-600">Pantau pemberitahuan perubahan status laporan dan penugasan terbaru Anda.</p>
        </div>

        @if ($ringkasan['belum_dibaca'] > 0)
            <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    Tandai Semua Dibaca ({{ $ringkasan['belum_dibaca'] }})
                </button>
            </form>
        @endif
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Total Notifikasi</div>
            <div class="mt-2 text-2xl font-bold text-gray-900">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Belum Dibaca</div>
            <div class="mt-2 text-2xl font-bold text-brand-700">{{ $ringkasan['belum_dibaca'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Sudah Dibaca</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $ringkasan['sudah_dibaca'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('notifikasi.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari judul, pesan, atau tiket URB-..."
            class="w-full max-w-xs rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >

        <select name="status_baca" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">Semua status baca</option>
            <option value="belum_dibaca" @selected($statusBaca === 'belum_dibaca')>Belum Dibaca</option>
            <option value="sudah_dibaca" @selected($statusBaca === 'sudah_dibaca')>Sudah Dibaca</option>
        </select>

        <select name="tipe" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">Semua jenis</option>
            @foreach ($daftarTipe as $opsiTipe)
                <option value="{{ $opsiTipe }}" @selected($tipe === $opsiTipe)>
                    {{ \App\Models\Notifikasi::labelTipe($opsiTipe) }}
                </option>
            @endforeach
        </select>

        <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">Filter</button>
        @if ($sedangDisaring)
            <a href="{{ route('notifikasi.index') }}"
               class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                Reset
            </a>
        @endif
    </form>

    <div class="space-y-3">
        @forelse ($daftarNotifikasi as $notifikasi)
            <article class="rounded-xl border p-4 {{ $notifikasi->is_dibaca ? 'border-gray-200 bg-white' : 'border-brand-200 bg-brand-50/40' }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @if (! $notifikasi->is_dibaca)
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-600 px-2 py-0.5 font-semibold text-white">
                                    Baru
                                </span>
                            @endif
                            <span class="rounded-full px-2.5 py-0.5 font-semibold {{ \App\Models\Notifikasi::warnaTipe($notifikasi->tipe) }}">
                                {{ \App\Models\Notifikasi::labelTipe($notifikasi->tipe) }}
                            </span>
                            @if ($notifikasi->laporan)
                                <span class="font-mono text-gray-600">{{ $notifikasi->laporan->nomor_tiket }}</span>
                            @endif
                            <span class="text-gray-500">
                                &middot; {{ $notifikasi->created_at?->format('d M Y H:i') ?? '-' }}
                            </span>
                        </div>

                        <h2 class="mt-2 text-base font-semibold text-gray-900">{{ $notifikasi->judul }}</h2>
                        <p class="mt-1 text-sm text-gray-700">{{ $notifikasi->pesan }}</p>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2 text-xs">
                        @if ($notifikasi->url_tujuan)
                            <form method="POST" action="{{ route('notifikasi.baca', ['notifikasi' => $notifikasi, 'buka' => 1]) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-lg bg-brand-600 px-3 py-1.5 font-semibold text-white hover:bg-brand-700">
                                    Buka Detail
                                </button>
                            </form>
                        @endif

                        @if (! $notifikasi->is_dibaca)
                            <form method="POST" action="{{ route('notifikasi.baca', $notifikasi) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-100">
                                    Tandai Dibaca
                                </button>
                            </form>
                        @endif

                        <form method="POST" action="{{ route('notifikasi.destroy', $notifikasi) }}"
                              onsubmit="return confirm('Hapus notifikasi ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-red-200 bg-white px-3 py-1.5 font-medium text-red-600 hover:bg-red-50">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white p-10 text-center text-sm text-gray-500">
                @if ($sedangDisaring)
                    Tidak ada notifikasi yang cocok dengan filter atau pencarian tersebut.
                @else
                    Belum ada notifikasi untuk akun Anda.
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-4">{{ $daftarNotifikasi->links() }}</div>
@endsection
