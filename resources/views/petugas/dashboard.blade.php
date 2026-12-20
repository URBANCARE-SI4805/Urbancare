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
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Dashboard Petugas</h1>
            <p class="mt-1 text-base text-gray-700">Selamat datang, {{ auth()->user()->name }}</p>
            <p class="text-sm text-gray-500">Ringkasan tugas penanganan laporan warga yang menjadi tanggung jawab Anda.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (\Illuminate\Support\Facades\Route::has('petugas.inspeksi.index'))
                <a href="{{ route('petugas.inspeksi.index') }}"
                   class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Inspeksi Fasilitas
                </a>
            @endif
            @if (\Illuminate\Support\Facades\Route::has('petugas.jadwal.index'))
                <a href="{{ route('petugas.jadwal.index') }}"
                   class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Jadwal Penanganan
                </a>
            @endif
            @if ($daftarTugasTersedia)
                <a href="{{ route('petugas.tugas.index') }}"
                   class="rounded-lg bg-brand-600 px-3.5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    Tugas Saya
                </a>
            @endif
        </div>
    </div>

    {{-- Kartu jumlah tugas per status --}}
    <section class="mb-6">
        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wide text-gray-500">Ringkasan Tugas</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ($kartuStatus as $kartu)
                <div class="flex flex-col rounded-lg border border-t-4 border-gray-200 bg-white p-5 {{ $kartu['warna_garis'] }}">
                    <span class="text-sm font-medium text-gray-600">{{ $kartu['label'] }}</span>
                    <p class="mt-2 text-3xl font-bold {{ $kartu['warna_angka'] }}">{{ $kartu['jumlah'] }}</p>
                    <div class="mt-1 text-xs text-gray-500">{{ $kartu['keterangan'] }}</div>
                    @if ($daftarTugasTersedia)
                        <a href="{{ route('petugas.tugas.index', ['status' => $kartu['id_status']]) }}"
                           class="mt-3 text-xs font-medium text-brand-700 hover:underline">
                            Lihat daftar &rarr;
                        </a>
                    @endif
                </div>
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
    <section class="mb-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-semibold text-gray-900">Tugas Aktif</h2>
            @if ($daftarTugasTersedia)
                <a href="{{ route('petugas.tugas.index') }}" class="text-sm font-medium text-brand-700 hover:underline">Lihat semua tugas</a>
            @endif
        </div>

        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th class="p-3">No. Tiket</th>
                        <th class="p-3">Judul</th>
                        <th class="p-3">Kelurahan</th>
                        <th class="p-3">Prioritas</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Terakhir diperbarui</th>
                        @if ($tautanTugasTersedia)
                            <th class="p-3 text-center">Aksi</th>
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
                                <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $laporan->id_status) }}">
                                    {{ $laporan->status?->nama_status }}
                                </span>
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
            <section>
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold text-gray-900">Jadwal Terdekat</h2>
                    @if (\Illuminate\Support\Facades\Route::has('petugas.jadwal.index'))
                        <a href="{{ route('petugas.jadwal.index') }}" class="text-sm font-medium text-brand-700 hover:underline">Kelola jadwal</a>
                    @endif
                </div>

                <div class="rounded-lg border border-gray-200 bg-white">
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
        <section>
            <h2 class="mb-3 text-lg font-semibold text-gray-900">Baru Diselesaikan</h2>

            <div class="rounded-lg border border-gray-200 bg-white">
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
