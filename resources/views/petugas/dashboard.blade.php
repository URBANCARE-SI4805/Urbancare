@extends('layouts.app')

@section('title', 'Dashboard Petugas')

@section('content')
    @php
        $tautanTugasTersedia = \Illuminate\Support\Facades\Route::has('petugas.tugas.show');
        $daftarTugasTersedia = \Illuminate\Support\Facades\Route::has('petugas.tugas.index');
        $jumlahSiapSelesai = collect($kartuStatus)->firstWhere('id_status', \App\Models\StatusLaporan::DIPROSES)['jumlah'] ?? 0;
        $jumlahBelumDimulai = collect($kartuStatus)->firstWhere('id_status', \App\Models\StatusLaporan::DITUGASKAN)['jumlah'] ?? 0;
    @endphp

    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Dashboard Petugas</h1>
        <p class="mt-1 text-sm text-slate-500 sm:text-base">
            Selamat datang, {{ auth()->user()->name }} &middot; Ringkasan tugas penanganan laporan warga yang menjadi tanggung jawab Anda.
        </p>
    </div>

    {{-- Kartu jumlah tugas per status --}}
    <section class="mb-6">
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($kartuStatus as $kartu)
                <?php
                    $ikonBg = match ((int) $kartu['id_status']) {
                        \App\Models\StatusLaporan::DITUGASKAN => 'bg-violet-50 text-violet-700',
                        \App\Models\StatusLaporan::DIPROSES => 'bg-amber-50 text-amber-700',
                        \App\Models\StatusLaporan::SELESAI => 'bg-emerald-50 text-emerald-700',
                        default => 'bg-teal-50 text-teal-700',
                    };
                    $tautanKartu = $daftarTugasTersedia ? route('petugas.tugas.index', ['status' => $kartu['id_status']]) : '#';
                ?>
                <a href="{{ $tautanKartu }}"
                   class="group relative flex flex-col rounded-2xl border border-gray-200/80 bg-white p-5 shadow-[0_1px_2px_rgba(0,0,0,0.04)] transition hover:border-teal-300">
                    @if ($daftarTugasTersedia)
                        <span class="absolute right-3.5 top-3.5 flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition group-hover:border-teal-300 group-hover:text-teal-700">&nearr;</span>
                    @endif
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl {{ $ikonBg }}">
                        @if ((int) $kartu['id_status'] === \App\Models\StatusLaporan::DITUGASKAN)
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" /></svg>
                        @elseif ((int) $kartu['id_status'] === \App\Models\StatusLaporan::DIPROSES)
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                        @else
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                        @endif
                    </span>
                    <span class="mt-4 text-sm font-semibold text-slate-600">{{ $kartu['label'] }}</span>
                    <p class="mt-1 text-2xl font-extrabold tabular-nums text-slate-900">{{ $kartu['jumlah'] }}</p>
                    <div class="mt-1 text-xs text-slate-500">{{ $kartu['keterangan'] }}</div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Pengingat tindakan --}}
    @if ($jumlahBelumDimulai > 0 || $jumlahSiapSelesai > 0)
        <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            @if ($jumlahBelumDimulai > 0)
                <div><strong>{{ $jumlahBelumDimulai }}</strong> tugas belum dimulai &mdash; kirim progres agar status berubah menjadi <strong>Diproses</strong>, atau langsung selesaikan bila pekerjaan sudah tuntas.</div>
            @endif
            @if ($jumlahSiapSelesai > 0)
                <div><strong>{{ $jumlahSiapSelesai }}</strong> tugas sedang diproses &mdash; gunakan <strong>Selesaikan Penanganan</strong> bila pekerjaan di lapangan sudah tuntas, agar warga dapat memberikan ulasan.</div>
            @endif
        </div>
    @endif

    {{-- Tugas aktif --}}
    <section class="mb-6 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-6 py-4">
            <h2 class="text-base font-bold text-slate-900">Tugas Aktif</h2>
            @if ($daftarTugasTersedia)
                <a href="{{ route('petugas.tugas.index') }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                    Lihat semua tugas &nearr;
                </a>
            @endif
        </div>

        {{-- Mobile: Stacked Card List (tanpa scroll horizontal) --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($tugasAktif as $laporan)
                <?php $sedangDiproses = (int) $laporan->id_status === \App\Models\StatusLaporan::DIPROSES; ?>
                <article class="p-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-bold tabular-nums text-teal-700">{{ $laporan->nomor_tiket }}</span>
                        <x-status-badge :status="$laporan->status?->nama_status ?? '-'" />
                    </div>
                    <h3 class="mt-1.5 text-sm font-semibold text-slate-900">
                        @if ($tautanTugasTersedia)
                            <a href="{{ route('petugas.tugas.show', $laporan) }}" class="hover:text-teal-700">{{ $laporan->judul }}</a>
                        @else
                            {{ $laporan->judul }}
                        @endif
                    </h3>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $laporan->wilayah?->nama_wilayah ?? '-' }} &middot; {{ $laporan->updated_at?->diffForHumans() ?? '-' }}</p>
                    @if ($tautanTugasTersedia)
                        <div class="mt-3 flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-3">
                            <a href="{{ route('petugas.tugas.show', $laporan) }}#perbarui-progres"
                               class="rounded-xl border border-teal-700 px-3 py-1.5 text-xs font-semibold text-teal-700 hover:bg-teal-50">
                                {{ $sedangDiproses ? 'Perbarui Progres' : 'Mulai Kerjakan' }}
                            </a>
                            <x-petugas.tombol-selesaikan :laporan="$laporan" />
                        </div>
                    @endif
                </article>
            @empty
                <div class="p-8 text-center text-sm text-slate-500">
                    Belum ada tugas aktif untuk Anda.
                </div>
            @endforelse
        </div>

        {{-- Desktop: Table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-100 bg-slate-50/70 text-xs font-semibold text-slate-500">
                    <tr>
                        <th class="px-6 py-3">No. Tiket</th>
                        <th class="px-4 py-3">Judul</th>
                        <th class="px-4 py-3">Kelurahan</th>
                        <th class="px-4 py-3">Prioritas</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Terakhir diperbarui</th>
                        @if ($tautanTugasTersedia)
                            <th class="px-6 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($tugasAktif as $laporan)
                        @php
                            $namaPrioritas = $laporan->prioritas?->nama_prioritas;
                            $warnaPrioritas = match ($namaPrioritas) {
                                'Tinggi' => 'bg-red-100 text-red-700',
                                'Sedang' => 'bg-yellow-100 text-yellow-700',
                                'Rendah' => 'bg-green-100 text-green-700',
                                default => 'bg-gray-100 text-gray-700',
                            };
                            $sedangDiproses = (int) $laporan->id_status === \App\Models\StatusLaporan::DIPROSES;
                        @endphp
                        <tr class="hover:bg-gray-50">
                            <td class="whitespace-nowrap p-3 font-mono text-xs">{{ $laporan->nomor_tiket }}</td>
                            <td class="p-3 font-medium">
                                @if ($tautanTugasTersedia)
                                    <a href="{{ route('petugas.tugas.show', $laporan) }}" class="text-brand-700 hover:underline">
                                        {{ $laporan->judul }}
                                    </a>
                                @else
                                    {{ $laporan->judul }}
                                @endif
                            </td>
                            <td class="p-3">{{ $laporan->wilayah?->nama_wilayah ?? '-' }}</td>
                            <td class="p-3">
                                @if ($namaPrioritas)
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaPrioritas }}">{{ $namaPrioritas }}</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="p-3">
                                <x-badge-status :status="$laporan->status?->nama_status ?? '-'" />
                            </td>
                            <td class="whitespace-nowrap p-3 text-gray-600">{{ $laporan->updated_at?->diffForHumans() ?? '-' }}</td>
                            @if ($tautanTugasTersedia)
                                <td class="p-3">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('petugas.tugas.show', $laporan) }}#perbarui-progres"
                                           class="inline-block whitespace-nowrap rounded-lg border border-brand-600 px-3 py-1.5 text-xs font-medium text-brand-700 hover:bg-brand-50">
                                            {{ $sedangDiproses ? 'Perbarui Progres' : 'Mulai Kerjakan' }}
                                        </a>
                                        <x-petugas.tombol-selesaikan :laporan="$laporan" />
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $tautanTugasTersedia ? 7 : 6 }}" class="p-6 text-center text-gray-500">Belum ada tugas aktif untuk Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Jadwal terdekat (tampil hanya jika tabel jadwal penanganan tersedia) --}}
        @if ($jadwalTersedia)
            <section class="min-w-0 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-6 py-4">
                    <h2 class="text-base font-bold text-slate-900">Jadwal Terdekat</h2>
                    @if (\Illuminate\Support\Facades\Route::has('petugas.jadwal.index'))
                        <a href="{{ route('petugas.jadwal.index') }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                            Kelola jadwal &nearr;
                        </a>
                    @endif
                </div>

                <div>
                    @forelse ($jadwalTerdekat as $jadwal)
                        @php
                            $laporanTerkait = $jadwal->laporan;
                        @endphp
                        <div class="flex items-start gap-4 border-b border-gray-100 p-4 last:border-b-0">
                            <div class="w-14 shrink-0 rounded-lg bg-brand-50 py-1.5 text-center text-brand-800">
                                <div class="text-lg font-bold leading-none">{{ $jadwal->tanggal_kunjungan?->format('d') ?? '-' }}</div>
                                <div class="mt-0.5 text-[11px] font-medium uppercase">{{ $jadwal->tanggal_kunjungan?->translatedFormat('M') ?? '' }}</div>
                            </div>
                            <div class="min-w-0 flex-1 text-sm">
                                @if ($laporanTerkait)
                                    <div class="font-mono text-xs text-gray-500">{{ $laporanTerkait->nomor_tiket }}</div>
                                    <div class="truncate font-medium text-gray-900">{{ $laporanTerkait->judul }}</div>
                                @else
                                    <div class="text-gray-400">Laporan tidak ditemukan</div>
                                @endif
                                <div class="mt-1 text-xs text-gray-500">
                                    @if ($jadwal->waktu_mulai)
                                        Mulai {{ \Illuminate\Support\Str::substr($jadwal->waktu_mulai, 0, 5) }} &middot;
                                    @endif
                                    Estimasi selesai {{ $jadwal->estimasi_selesai?->format('d M Y') ?? '-' }}
                                </div>
                            </div>
                            <div class="flex shrink-0 flex-col items-end gap-2">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\JadwalPenanganan::warnaStatus($jadwal->status) }}">{{ $jadwal->status }}</span>
                                <x-petugas.tombol-selesaikan :laporan="$laporanTerkait" />
                            </div>
                        </div>
                    @empty
                        <p class="p-6 text-center text-sm text-gray-500">Belum ada jadwal kunjungan.</p>
                    @endforelse
                </div>
            </section>
        @endif

        {{-- Penanganan yang baru diselesaikan beserta ulasan warga --}}
        <section class="min-w-0 overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-900">Baru Diselesaikan</h2>
            </div>

            <div>
                @forelse ($baruSelesai as $laporan)
                    <div class="flex items-start justify-between gap-4 border-b border-gray-100 p-4 text-sm last:border-b-0">
                        <div class="min-w-0">
                            <div class="font-mono text-xs text-gray-500">{{ $laporan->nomor_tiket }}</div>
                            @if ($tautanTugasTersedia)
                                <a href="{{ route('petugas.tugas.show', $laporan) }}" class="block truncate font-medium text-brand-700 hover:underline">{{ $laporan->judul }}</a>
                            @else
                                <div class="truncate font-medium text-gray-900">{{ $laporan->judul }}</div>
                            @endif
                            <div class="mt-1 text-xs text-gray-500">
                                {{ $laporan->wilayah?->nama_wilayah ?? '-' }} &middot; selesai {{ $laporan->updated_at?->diffForHumans() ?? '-' }}
                            </div>
                        </div>
                        <div class="shrink-0 text-right">
                            @if ($laporan->ulasan)
                                <div class="text-amber-500" aria-label="Rating {{ $laporan->ulasan->rating }} dari 5">
                                    {{ str_repeat('★', $laporan->ulasan->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - $laporan->ulasan->rating) }}</span>
                                </div>
                                <div class="text-xs text-gray-500">{{ \App\Models\UlasanPenanganan::labelRating($laporan->ulasan->rating) }}</div>
                            @else
                                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-600">Menunggu ulasan</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-gray-500">Belum ada penanganan yang diselesaikan.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
