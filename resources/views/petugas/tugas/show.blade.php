@extends('layouts.app')

@section('title', 'Detail Tugas Penanganan')

@section('content')
    @php
        $namaPrioritas = $laporan->prioritas?->nama_prioritas;
        $warnaPrioritas = match ($namaPrioritas) {
            'Tinggi' => 'bg-rose-50 text-rose-700',
            'Sedang' => 'bg-amber-50 text-amber-800',
            'Rendah' => 'bg-emerald-50 text-emerald-800',
            default => 'bg-slate-100 text-slate-700',
        };
        $formAksiSebelumnya = old('_form_aksi');
    @endphp

    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <a href="{{ route('petugas.tugas.index') }}" class="text-sm font-medium text-teal-700 hover:underline">&larr; Kembali ke Tugas Saya</a>
            <div class="mt-1.5 flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Detail Tugas Penanganan</h1>
                <span class="font-mono text-sm font-semibold tabular-nums text-slate-500">{{ $laporan->nomor_tiket }}</span>
                <x-status-badge :status="$laporan->status?->nama_status ?? '-'" />
                @if ($namaPrioritas)
                    <span class="whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaPrioritas }}">
                        Prioritas {{ $namaPrioritas }}
                    </span>
                @endif
            </div>
        </div>
        <x-petugas.tombol-selesaikan :laporan="$laporan" ukuran="besar" />
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        {{-- Kolom kiri: detail laporan dan riwayat progres (8 kolom di xl) --}}
        <div class="min-w-0 space-y-6 xl:col-span-8">
            {{-- Ringkasan laporan --}}
            <section class="space-y-5 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <h2 class="text-lg font-bold text-slate-900">{{ $laporan->judul }}</h2>

                {{-- Metadata 4 kolom rapat --}}
                <dl class="grid gap-x-6 gap-y-4 border-t border-slate-100 pt-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Kategori</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->kategori?->nama_kategori ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Unit Penanganan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->unit?->nama_unit ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Kelurahan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->wilayah?->nama_wilayah ?? '–' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-400">Kecamatan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-900">{{ $laporan->wilayah?->induk?->nama_wilayah ?? '–' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-slate-400">Alamat Lokasi</dt>
                        <dd class="mt-0.5 font-medium text-slate-800">{{ $laporan->alamat_lokasi }}</dd>
                    </div>
                    @if ($laporan->fasilitas)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-slate-400">Fasilitas</dt>
                            <dd class="mt-0.5 font-medium text-slate-800">{{ $laporan->fasilitas->nama_fasilitas }}</dd>
                        </div>
                    @endif
                    @if ($laporan->latitude !== null && $laporan->longitude !== null)
                        <div class="sm:col-span-2 lg:col-span-4">
                            <dt class="text-xs font-medium text-slate-400">Koordinat</dt>
                            <dd class="mt-0.5 font-medium tabular-nums text-slate-800">
                                {{ $laporan->latitude }}, {{ $laporan->longitude }}
                                &middot;
                                <a href="https://www.google.com/maps?q={{ $laporan->latitude }},{{ $laporan->longitude }}"
                                   target="_blank" rel="noopener" class="font-semibold text-teal-700 hover:underline">Buka di Google Maps</a>
                            </dd>
                        </div>
                    @endif
                </dl>

                {{-- Deskripsi (lebar baca maks ~75ch) --}}
                <div class="border-t border-slate-100 pt-4">
                    <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">Deskripsi</div>
                    <p class="mt-2 max-w-[75ch] whitespace-pre-line text-sm leading-relaxed text-slate-800">{{ $laporan->deskripsi }}</p>
                </div>

                {{-- Pelapor (1 baris bersih, tanpa nested card) --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 text-sm">
                    <div>
                        <span class="text-xs font-medium text-slate-400">Pelapor</span>
                        <div class="font-semibold text-slate-900">{{ $laporan->pelapor?->name ?? '–' }}</div>
                    </div>
                    <div class="text-xs tabular-nums text-slate-500">
                        {{ $laporan->pelapor?->no_hp ?? '–' }}
                    </div>
                </div>

                {{-- Foto Kerusakan --}}
                <div class="border-t border-slate-100 pt-4">
                    <div class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-slate-400">Foto Kerusakan</div>
                    @if ($laporan->fotoKerusakan->isEmpty())
                        <div class="flex items-center gap-3 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-4 py-3.5 text-sm text-slate-500">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-slate-400 ring-1 ring-slate-200">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                </svg>
                            </span>
                            <div>
                                <div class="font-medium text-slate-700">Tidak ada foto kerusakan</div>
                                <div class="text-xs text-slate-400">Pelapor tidak melampirkan foto pendukung pada laporan ini.</div>
                            </div>
                        </div>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($laporan->fotoKerusakan as $foto)
                                <a href="{{ $foto->url }}" target="_blank" rel="noopener"
                                   class="block overflow-hidden rounded-xl border border-slate-200 transition hover:border-teal-400">
                                    <img src="{{ $foto->url }}" alt="Foto kerusakan" class="h-36 w-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>

            {{-- Riwayat progres & hasil penanganan --}}
            <section class="space-y-4 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                <h2 class="text-base font-bold text-slate-900">Riwayat Progres &amp; Hasil Penanganan</h2>

                @if ($laporan->progresPenanganan->isEmpty())
                    <p class="text-sm text-slate-500">Belum ada pembaruan progres penanganan.</p>
                @else
                    <div class="space-y-4">
                        @foreach ($laporan->progresPenanganan as $progres)
                            <div class="rounded-xl border border-slate-200/80 p-4 text-sm">
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-status-badge :status="$progres->status?->nama_status ?? '-'" />
                                        <span class="font-semibold text-slate-900">{{ $progres->petugas?->name ?? '–' }}</span>
                                    </div>
                                    <span class="text-xs tabular-nums text-slate-400">
                                        {{ $progres->created_at?->format('d M Y H:i') ?? '–' }}
                                    </span>
                                </div>

                                <p class="max-w-[75ch] whitespace-pre-line text-slate-700">{{ $progres->catatan }}</p>

                                @if ($progres->hasil_penanganan)
                                    <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                        <div class="text-xs font-semibold uppercase tracking-wide text-emerald-800">Hasil Penanganan</div>
                                        <p class="mt-1 whitespace-pre-line text-emerald-900">{{ $progres->hasil_penanganan }}</p>
                                    </div>
                                @endif

                                @if ($progres->fotoBukti->isNotEmpty())
                                    <div class="mt-3">
                                        <div class="mb-2 text-xs font-medium text-slate-500">Foto Bukti Penanganan</div>
                                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                            @foreach ($progres->fotoBukti as $foto)
                                                <a href="{{ $foto->url }}" target="_blank" rel="noopener"
                                                   class="block overflow-hidden rounded-xl border border-slate-200 transition hover:border-teal-400">
                                                    <img src="{{ $foto->url }}" alt="Foto bukti penanganan" class="h-28 w-full object-cover">
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- Kolom kanan: form pembaruan progres & penyelesaian (4 kolom sticky di xl) --}}
        <aside class="min-w-0 space-y-4 xl:sticky xl:top-24 xl:col-span-4 xl:self-start">
            @if ($bisaPerbaruiProgres)
                <form id="perbarui-progres" method="POST" action="{{ route('petugas.tugas.progres', $laporan) }}" enctype="multipart/form-data"
                      class="scroll-mt-20 space-y-4 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    @csrf
                    <input type="hidden" name="_form_aksi" value="progres">

                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Perbarui Progres</h2>
                        @if ((int) $laporan->id_status === \App\Models\StatusLaporan::DITUGASKAN)
                            <p class="mt-1 text-xs text-gray-600">
                                Mengirim progres pertama akan otomatis mengubah status laporan menjadi <strong>Diproses</strong>.
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="progres_catatan" class="mb-1 block text-sm font-medium text-gray-700">Catatan Progres</label>
                        <textarea id="progres_catatan" name="catatan" rows="4" minlength="10" maxlength="2000" required
                                  placeholder="Jelaskan perkembangan penanganan di lapangan..."
                                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">{{ $formAksiSebelumnya === 'progres' ? old('catatan') : '' }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">10–2000 karakter.</p>
                        @if ($formAksiSebelumnya === 'progres')
                            @error('catatan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <div>
                        <label for="progres_foto" class="mb-1 block text-sm font-medium text-gray-700">
                            Foto Bukti <span class="font-normal text-gray-500">(opsional)</span>
                        </label>
                        <input type="file" id="progres_foto" name="foto[]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple
                               class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-white hover:file:bg-brand-700">
                        <p class="mt-1 text-xs text-gray-500">Maksimal 3 foto, format JPG/PNG, maksimal 2 MB per foto.</p>
                        @if ($formAksiSebelumnya === 'progres')
                            @error('foto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @error('foto.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <button type="submit"
                            class="w-full rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                        Simpan Progres
                    </button>
                </form>
            @endif

            @if ($bisaSelesaikan)
                <form id="selesaikan" method="POST" action="{{ route('petugas.tugas.selesai', $laporan) }}" enctype="multipart/form-data"
                      onsubmit="return confirm('Yakin menandai penanganan laporan ini selesai? Status laporan akan berubah menjadi Selesai dan warga dapat memberikan ulasan.')"
                      class="scroll-mt-20 space-y-4 rounded-lg border border-green-200 bg-white p-5">
                    @csrf
                    <input type="hidden" name="_form_aksi" value="selesai">

                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Selesaikan Penanganan</h2>
                        <p class="mt-1 text-xs text-gray-600">
                            Status laporan akan berubah menjadi <strong>Selesai</strong>, pelapor mendapat notifikasi dan dapat memberikan ulasan atas penanganan ini.
                        </p>
                        @if ((int) $laporan->id_status === \App\Models\StatusLaporan::DITUGASKAN)
                            <p class="mt-1 text-xs text-gray-600">
                                Laporan ini belum memiliki progres; sistem akan mencatat tahap <strong>Diproses</strong> terlebih dahulu secara otomatis.
                            </p>
                        @endif
                    </div>

                    <div>
                        <label for="selesai_catatan" class="mb-1 block text-sm font-medium text-gray-700">Catatan Penyelesaian</label>
                        <textarea id="selesai_catatan" name="catatan" rows="3" minlength="10" maxlength="2000" required
                                  placeholder="Jelaskan tindakan akhir yang dilakukan..."
                                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">{{ $formAksiSebelumnya === 'selesai' ? old('catatan') : '' }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">10–2000 karakter.</p>
                        @if ($formAksiSebelumnya === 'selesai')
                            @error('catatan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <div>
                        <label for="hasil_penanganan" class="mb-1 block text-sm font-medium text-gray-700">Hasil Penanganan</label>
                        <textarea id="hasil_penanganan" name="hasil_penanganan" rows="3" minlength="10" maxlength="2000" required
                                  placeholder="Ringkasan hasil akhir penanganan fasilitas..."
                                  class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">{{ old('hasil_penanganan') }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">10–2000 karakter.</p>
                        @error('hasil_penanganan') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="selesai_foto" class="mb-1 block text-sm font-medium text-gray-700">Foto Bukti Penyelesaian</label>
                        <input type="file" id="selesai_foto" name="foto[]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple required
                               class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-green-600 file:px-3 file:py-2 file:text-white hover:file:bg-green-700">
                        <p class="mt-1 text-xs text-gray-500">Wajib 1–3 foto, format JPG/PNG, maksimal 2 MB per foto.</p>
                        @if ($formAksiSebelumnya === 'selesai')
                            @error('foto') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @error('foto.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @endif
                    </div>

                    <button type="submit"
                            class="w-full rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                        Selesaikan Penanganan
                    </button>
                </form>
            @endif

            @if (! $bisaPerbaruiProgres && ! $bisaSelesaikan)
                <div class="rounded-2xl border border-blue-200/80 bg-blue-50/80 p-5 text-sm text-blue-900">
                    Laporan ini berstatus <strong>{{ $laporan->status?->nama_status }}</strong> sehingga progres dan penyelesaian tidak dapat diubah lagi.
                </div>
            @endif

            @if ((int) $laporan->id_status === \App\Models\StatusLaporan::SELESAI)
                <div class="rounded-2xl border border-gray-200/80 bg-white p-6 text-sm shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    <h2 class="text-base font-bold text-slate-900">Ulasan Warga</h2>
                    @if ($laporan->ulasan)
                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-lg text-amber-500" aria-label="Rating {{ $laporan->ulasan->rating }} dari 5">{{ str_repeat('★', $laporan->ulasan->rating) }}<span class="text-slate-300">{{ str_repeat('★', 5 - $laporan->ulasan->rating) }}</span></span>
                            <span class="font-semibold text-slate-700">{{ \App\Models\UlasanPenanganan::labelRating($laporan->ulasan->rating) }}</span>
                        </div>
                        @if ($laporan->ulasan->komentar)
                            <p class="mt-2 whitespace-pre-line text-slate-700">{{ $laporan->ulasan->komentar }}</p>
                        @endif
                        <p class="mt-2 text-xs tabular-nums text-slate-400">Diberikan {{ $laporan->ulasan->created_at?->format('d M Y H:i') ?? '–' }}</p>
                    @else
                        <p class="mt-1.5 text-slate-500">Warga belum memberikan ulasan untuk penanganan ini.</p>
                    @endif
                </div>
            @endif
        </aside>
    </div>
@endsection
