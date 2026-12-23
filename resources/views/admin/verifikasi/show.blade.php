@extends('layouts.app')

@section('title', 'Periksa Laporan')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.verifikasi.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke daftar</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Periksa Laporan</h1>
            <span class="font-mono text-sm font-semibold text-slate-500 tabular-nums">{{ $laporan->nomor_tiket }}</span>
            <x-status-badge :status="$laporan->status?->nama_status ?? '-'" />
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        {{-- Kiri: Detail laporan + Konteks terkait (8 kolom di xl) --}}
        <div class="min-w-0 space-y-6 xl:col-span-8">
            {{-- Kartu Utama Detail Laporan --}}
            <section class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:p-8">
                <h2 class="text-xl font-bold tracking-tight text-slate-900">{{ $laporan->judul }}</h2>

                {{-- Metadata 4 kolom rapat + baris alamat & fasilitas --}}
                <dl class="mt-5 grid grid-cols-2 gap-4 border-y border-slate-100 py-4 text-sm sm:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Kategori</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->kategori?->nama_kategori ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Kelurahan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->wilayah?->nama_wilayah ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Kecamatan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->wilayah?->induk?->nama_wilayah ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500">Tanggal dikirim</dt>
                        <dd class="mt-0.5 font-semibold tabular-nums text-slate-900">{{ $laporan->created_at?->format('d M Y H:i') ?? '-' }}</dd>
                    </div>

                    <div class="col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Alamat lokasi</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $laporan->alamat_lokasi }}</dd>
                    </div>
                    <div class="col-span-2">
                        <dt class="text-xs font-medium text-slate-500">Fasilitas</dt>
                        <dd class="mt-0.5 font-medium text-slate-900">{{ $laporan->fasilitas?->nama_fasilitas ?? 'Tidak ditentukan' }}</dd>
                    </div>

                    @if ($laporan->latitude !== null && $laporan->longitude !== null)
                        <div class="col-span-2 sm:col-span-4">
                            <dt class="text-xs font-medium text-slate-500">Koordinat</dt>
                            <dd class="mt-0.5 font-medium tabular-nums text-slate-900">
                                {{ $laporan->latitude }}, {{ $laporan->longitude }}
                                &middot;
                                <a href="https://www.google.com/maps?q={{ $laporan->latitude }},{{ $laporan->longitude }}" target="_blank" rel="noopener" class="text-teal-700 hover:underline">Buka di Google Maps</a>
                            </dd>
                        </div>
                    @endif
                </dl>

                {{-- Deskripsi (lebar baca maks 75ch) --}}
                <div class="mt-5">
                    <h3 class="text-xs font-semibold tracking-wider text-slate-400 uppercase">Deskripsi</h3>
                    <p class="mt-2 max-w-[75ch] whitespace-pre-line text-base leading-relaxed text-slate-800">{{ $laporan->deskripsi }}</p>
                </div>

                {{-- Info Pelapor --}}
                <div class="mt-6 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-5 text-sm">
                    <div>
                        <div class="text-xs font-medium text-slate-500">Pelapor</div>
                        <div class="font-semibold text-slate-900">{{ $laporan->pelapor?->name ?? '-' }}</div>
                    </div>
                    <div class="text-slate-600">{{ $laporan->pelapor?->email ?? '-' }} &middot; {{ $laporan->pelapor?->no_hp ?? '-' }}</div>
                </div>

                {{-- Foto Kerusakan --}}
                <div class="mt-6 border-t border-slate-100 pt-5">
                    <h3 class="mb-3 text-xs font-semibold tracking-wider text-slate-400 uppercase">Foto kerusakan</h3>
                    @if ($laporan->fotoKerusakan->isEmpty())
                        <div class="flex items-center gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 px-4 py-5 text-sm text-slate-500">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-slate-400 ring-1 ring-slate-200">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 19.5h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Z" />
                                </svg>
                            </span>
                            <div>
                                <div class="font-semibold text-slate-700">Tidak ada foto kerusakan</div>
                                <div class="text-xs text-slate-500">Pelapor tidak melampirkan foto pendukung pada laporan ini.</div>
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($laporan->fotoKerusakan as $foto)
                                <a href="{{ $foto->url }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-slate-200">
                                    <img src="{{ $foto->url }}" alt="Foto kerusakan" class="h-36 w-full object-cover transition hover:opacity-90">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            {{-- (a) Timeline Riwayat Status Laporan --}}
            <section class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <h2 class="text-base font-bold text-slate-900">Riwayat Status Laporan</h2>
                @if ($riwayatStatus->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada catatan riwayat perubahan status untuk laporan ini.</p>
                @else
                    <ol class="mt-4 space-y-4 border-l-2 border-slate-200 pl-4">
                        @foreach ($riwayatStatus as $riwayat)
                            <li class="relative">
                                <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-teal-700 ring-4 ring-white" aria-hidden="true"></span>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-status-badge :status="$riwayat->status?->nama_status ?? '-'" />
                                    <time class="text-xs tabular-nums text-slate-400">{{ $riwayat->created_at?->format('d M Y H:i') ?? '-' }}</time>
                                </div>
                                <p class="mt-1 text-sm text-slate-700">{{ $riwayat->catatan ?: 'Perubahan status tercatat.' }}</p>
                                <div class="mt-0.5 text-xs text-slate-500">Oleh {{ $riwayat->user?->name ?? 'Sistem' }}</div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            {{-- (b) Laporan Lain dari Pelapor & (c) Laporan Serupa di Kelurahan yang Sama --}}
            <div class="grid gap-6 md:grid-cols-2">
                <section class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    <h2 class="text-base font-bold text-slate-900">Laporan Lain dari Pelapor Ini</h2>
                    @if ($laporanPelaporLain->isEmpty())
                        <p class="mt-3 text-sm text-slate-500">Pelapor belum mengirim laporan lain.</p>
                    @else
                        <ul class="mt-3 divide-y divide-slate-100 text-sm">
                            @foreach ($laporanPelaporLain as $lain)
                                <li class="flex items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.verifikasi.show', $lain) }}" class="block truncate font-semibold text-slate-900 hover:text-teal-700">{{ $lain->judul }}</a>
                                        <div class="mt-0.5 truncate text-xs text-slate-400">
                                            <span class="font-mono tabular-nums">{{ $lain->nomor_tiket }}</span> &middot; <span class="tabular-nums">{{ $lain->created_at?->format('d-m-Y') }}</span>
                                        </div>
                                    </div>
                                    <x-status-badge :status="$lain->status?->nama_status ?? '-'" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    <h2 class="text-base font-bold text-slate-900">Laporan Serupa di {{ $laporan->wilayah?->nama_wilayah ?? 'Kelurahan Ini' }}</h2>
                    @if ($laporanSerupaWilayah->isEmpty())
                        <p class="mt-3 text-sm text-slate-500">Tidak ada laporan lain di kelurahan yang sama.</p>
                    @else
                        <ul class="mt-3 divide-y divide-slate-100 text-sm">
                            @foreach ($laporanSerupaWilayah as $serupa)
                                <li class="flex items-center justify-between gap-3 py-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.verifikasi.show', $serupa) }}" class="block truncate font-semibold text-slate-900 hover:text-teal-700">{{ $serupa->judul }}</a>
                                        <div class="mt-0.5 truncate text-xs text-slate-400">
                                            <span class="font-mono tabular-nums">{{ $serupa->nomor_tiket }}</span> &middot; <span>{{ $serupa->kategori?->nama_kategori ?? '-' }}</span>
                                        </div>
                                    </div>
                                    <x-status-badge :status="$serupa->status?->nama_status ?? '-'" />
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        </div>

        {{-- Kanan: Panel Sticky Terima / Tolak (4 kolom di xl) --}}
        <aside class="min-w-0 space-y-4 xl:sticky xl:top-24 xl:col-span-4 xl:self-start">
            @if ($menunggu)
                <form method="POST" action="{{ route('admin.verifikasi.terima', $laporan) }}" class="space-y-4 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    @csrf
                    <h2 class="text-lg font-bold text-slate-900">Terima Laporan</h2>

                    <div>
                        <label for="id_kategori" class="mb-1.5 block text-sm font-medium text-slate-700">Kategori</label>
                        <select id="id_kategori" name="id_kategori" class="min-h-[44px] w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base focus:border-teal-600 focus:outline-none">
                            @foreach ($daftarKategori as $kategori)
                                <option value="{{ $kategori->id_kategori }}" @selected((string) old('id_kategori', $laporan->id_kategori) === (string) $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
                            @endforeach
                        </select>
                        @error('id_kategori') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="id_prioritas" class="mb-1.5 block text-sm font-medium text-slate-700">Prioritas</label>
                        <select id="id_prioritas" name="id_prioritas" class="min-h-[44px] w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base focus:border-teal-600 focus:outline-none">
                            <option value="">— Pilih prioritas —</option>
                            @foreach ($daftarPrioritas as $prioritas)
                                <option value="{{ $prioritas->id_prioritas }}" @selected((string) old('id_prioritas') === (string) $prioritas->id_prioritas)>{{ $prioritas->nama_prioritas }}</option>
                            @endforeach
                        </select>
                        @error('id_prioritas') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        <details class="mt-1.5 text-xs text-slate-500">
                            <summary class="ml-auto w-fit cursor-pointer font-medium text-teal-700 hover:underline">Lihat kriteria prioritas</summary>
                            <ul class="mt-2 space-y-1.5 rounded-xl bg-slate-50 p-3 text-left">
                                @foreach ($daftarPrioritas as $prioritas)
                                    @if ($prioritas->kriteria)
                                        <li><span class="font-semibold text-slate-700">{{ $prioritas->nama_prioritas }}:</span> {{ $prioritas->kriteria }}</li>
                                    @endif
                                @endforeach
                            </ul>
                        </details>
                    </div>

                    <div>
                        <label for="id_unit" class="mb-1.5 block text-sm font-medium text-slate-700">Unit penanganan</label>
                        <select id="id_unit" name="id_unit" class="min-h-[44px] w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-base focus:border-teal-600 focus:outline-none">
                            <option value="">— Pilih unit —</option>
                            @foreach ($daftarUnit as $unit)
                                <option value="{{ $unit->id_unit }}" data-kategori="{{ $unit->id_kategori }}" @selected((string) old('id_unit') === (string) $unit->id_unit)>{{ $unit->nama_unit }}</option>
                            @endforeach
                        </select>
                        @error('id_unit') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        <p class="mt-1 text-xs text-slate-500">Otomatis dipilih sesuai kategori; Anda tetap bisa memilih unit lain.</p>
                    </div>

                    <x-button type="submit" class="w-full">Terima Laporan</x-button>
                </form>

                <script>
                    (function () {
                        var kategori = document.getElementById('id_kategori');
                        var unit = document.getElementById('id_unit');
                        if (!kategori || !unit) return;

                        function pilihUnitSesuaiKategori() {
                            for (var i = 0; i < unit.options.length; i++) {
                                if (unit.options[i].dataset.kategori === kategori.value) {
                                    unit.value = unit.options[i].value;
                                    return;
                                }
                            }
                        }

                        kategori.addEventListener('change', pilihUnitSesuaiKategori);
                        if (!unit.value) pilihUnitSesuaiKategori();
                    })();
                </script>

                <div class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    <button type="button" id="tombol-tolak"
                            class="min-h-[44px] w-full rounded-xl border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">Tolak</button>

                    <form id="form-tolak" method="POST" action="{{ route('admin.verifikasi.tolak', $laporan) }}"
                          class="mt-4 space-y-3 {{ $errors->has('alasan_penolakan') ? '' : 'hidden' }}"
                          onsubmit="return confirm('Yakin menolak laporan ini?')">
                        @csrf
                        <div>
                            <label for="alasan_penolakan" class="mb-1.5 block text-sm font-medium text-slate-700">Alasan penolakan</label>
                            <textarea id="alasan_penolakan" name="alasan_penolakan" rows="4" maxlength="500"
                                      class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-rose-500 focus:outline-none">{{ old('alasan_penolakan') }}</textarea>
                            @error('alasan_penolakan') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            <p class="mt-1 text-xs text-slate-500">Contoh: laporan duplikat dengan URB-2026-0003, foto tidak menunjukkan kerusakan.</p>
                        </div>
                        <x-button type="submit" variant="danger" class="w-full">Tolak Laporan</x-button>
                    </form>
                </div>

                <script>
                    document.getElementById('tombol-tolak').addEventListener('click', function () {
                        document.getElementById('form-tolak').classList.toggle('hidden');
                    });
                </script>
            @else
                <div class="rounded-2xl border border-teal-200 bg-teal-50 p-5 text-sm text-teal-900">
                    <p>Laporan ini sudah berstatus <strong>{{ $laporan->status?->nama_status }}</strong>.</p>
                    @if ((int) $laporan->id_status === \App\Models\StatusLaporan::DITOLAK && $laporan->alasan_penolakan)
                        <p class="mt-2"><span class="font-semibold">Alasan penolakan:</span> {{ $laporan->alasan_penolakan }}</p>
                    @endif
                </div>
            @endif
        </aside>
    </div>
@endsection
