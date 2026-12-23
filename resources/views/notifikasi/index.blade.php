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
                <x-button type="submit" class="font-semibold">Tandai Semua Dibaca ({{ $ringkasan['belum_dibaca'] }})</x-button>
            </form>
        @endif
    </div>

    <div class="mb-5 grid divide-y divide-slate-100 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:grid-cols-3 sm:divide-x sm:divide-y-0">
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Total Notifikasi</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Belum Dibaca</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-teal-700">{{ $ringkasan['belum_dibaca'] }}</div>
        </div>
        <div class="px-5 py-3.5">
            <div class="text-xs font-medium text-slate-500">Sudah Dibaca</div>
            <div class="mt-0.5 text-2xl font-bold tabular-nums text-slate-900">{{ $ringkasan['sudah_dibaca'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('notifikasi.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari notifikasi</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}"
                   placeholder="Cari judul, pesan, atau tiket URB-..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>

        <select name="status_baca" aria-label="Filter status baca"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua status baca</option>
            <option value="belum_dibaca" @selected($statusBaca === 'belum_dibaca')>Belum Dibaca</option>
            <option value="sudah_dibaca" @selected($statusBaca === 'sudah_dibaca')>Sudah Dibaca</option>
        </select>

        <select name="tipe" aria-label="Filter jenis notifikasi"
                class="min-h-[42px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua jenis</option>
            @foreach ($daftarTipe as $opsiTipe)
                <option value="{{ $opsiTipe }}" @selected($tipe === $opsiTipe)>
                    {{ \App\Models\Notifikasi::labelTipe($opsiTipe) }}
                </option>
            @endforeach
        </select>

        <x-button type="submit" size="sm">Filter</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('notifikasi.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    <div class="space-y-3">
        @forelse ($daftarNotifikasi as $notifikasi)
            <article class="rounded-2xl border p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] {{ $notifikasi->is_dibaca ? 'border-gray-200/80 bg-white' : 'border-teal-200 bg-teal-50/40' }}">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @if (! $notifikasi->is_dibaca)
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-700 px-2 py-0.5 font-semibold text-white">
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
                                <x-button type="submit" size="sm" class="font-semibold">Buka Detail</x-button>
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

                        <button type="button"
                                data-modal-hapus="modal-hapus-notifikasi"
                                data-hapus-url="{{ route('notifikasi.destroy', $notifikasi) }}"
                                data-hapus-nama="notifikasi {{ $notifikasi->judul }}"
                                class="min-h-[40px] rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                            Hapus
                        </button>
                    </div>
                </div>
            </article>
        @empty
            @if ($sedangDisaring)
                <x-empty-state judul="Tidak ada notifikasi yang cocok dengan filter atau pencarian tersebut." />
            @else
                <x-empty-state judul="Belum ada notifikasi untuk akun Anda." />
            @endif
        @endforelse
    </div>

    <x-pagination :paginator="$daftarNotifikasi" />

    <x-modal-hapus id="modal-hapus-notifikasi" judul="Hapus Notifikasi" />
@endsection
