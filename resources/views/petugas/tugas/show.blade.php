@extends('layouts.app')

@section('title', 'Detail Tugas Penanganan')

@section('content')
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('petugas.tugas.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Tugas Saya</a>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">Detail Tugas Penanganan</h1>
        </div>
        <x-petugas.tombol-selesaikan :laporan="$laporan" ukuran="besar" />
    </div>

    @php
        $namaPrioritas = $laporan->prioritas?->nama_prioritas;
        $warnaPrioritas = match ($namaPrioritas) {
            'Tinggi' => 'bg-red-100 text-red-700',
            'Sedang' => 'bg-yellow-100 text-yellow-700',
            'Rendah' => 'bg-green-100 text-green-700',
            default => 'bg-gray-100 text-gray-700',
        };
        $formAksiSebelumnya = old('_form_aksi');
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Kolom kiri: detail laporan dan riwayat progres --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Ringkasan laporan --}}
            <div class="space-y-4 rounded-lg border border-gray-200 bg-white p-5">
                <div class="flex flex-wrap items-center gap-3">
                    <span class="font-mono text-sm text-gray-600">{{ $laporan->nomor_tiket }}</span>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $laporan->id_status) }}">
                        {{ $laporan->status?->nama_status }}
                    </span>
                    @if ($namaPrioritas)
                        <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $warnaPrioritas }}">
                            Prioritas {{ $namaPrioritas }}
                        </span>
                    @endif
                </div>

                <h2 class="text-xl font-semibold text-gray-900">{{ $laporan->judul }}</h2>

                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-500">Kategori</dt>
                        <dd class="font-medium">{{ $laporan->kategori?->nama_kategori ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Unit Penanganan</dt>
                        <dd class="font-medium">{{ $laporan->unit?->nama_unit ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Kelurahan</dt>
                        <dd class="font-medium">{{ $laporan->wilayah?->nama_wilayah ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Kecamatan</dt>
                        <dd class="font-medium">{{ $laporan->wilayah?->induk?->nama_wilayah ?? '-' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-gray-500">Alamat Lokasi</dt>
                        <dd class="font-medium">{{ $laporan->alamat_lokasi }}</dd>
                    </div>
                    @if ($laporan->fasilitas)
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Fasilitas</dt>
                            <dd class="font-medium">{{ $laporan->fasilitas->nama_fasilitas }}</dd>
                        </div>
                    @endif
                    @if ($laporan->latitude !== null && $laporan->longitude !== null)
                        <div class="sm:col-span-2">
                            <dt class="text-gray-500">Koordinat</dt>
                            <dd class="font-medium">
                                {{ $laporan->latitude }}, {{ $laporan->longitude }}
                                &middot;
                                <a href="https://www.google.com/maps?q={{ $laporan->latitude }},{{ $laporan->longitude }}"
                                   target="_blank" rel="noopener" class="text-brand-700 hover:underline">Buka di Google Maps</a>
                            </dd>
                        </div>
                    @endif
                </dl>

                <div class="text-sm">
                    <div class="text-gray-500">Deskripsi</div>
                    <p class="mt-1 whitespace-pre-line text-gray-900">{{ $laporan->deskripsi }}</p>
                </div>

                <div class="rounded-lg bg-gray-50 p-3 text-sm">
                    <div class="mb-1 text-gray-500">Pelapor</div>
                    <div class="font-medium">{{ $laporan->pelapor?->name ?? '-' }}</div>
                    <div class="text-gray-600">{{ $laporan->pelapor?->no_hp ?? '-' }}</div>
                </div>

                <div class="text-sm">
                    <div class="mb-2 text-gray-500">Foto Kerusakan</div>
                    @if ($laporan->fotoKerusakan->isEmpty())
                        <p class="text-gray-500">Tidak ada foto kerusakan.</p>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($laporan->fotoKerusakan as $foto)
                                <a href="{{ $foto->url }}" target="_blank" rel="noopener"
                                   class="block overflow-hidden rounded-lg border border-gray-200">
                                    <img src="{{ $foto->url }}" alt="Foto kerusakan" class="h-32 w-full object-cover">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Riwayat progres & hasil penanganan --}}
            <div class="space-y-4 rounded-lg border border-gray-200 bg-white p-5">
                <h2 class="text-lg font-semibold text-gray-900">Riwayat Progres &amp; Hasil Penanganan</h2>

                @if ($laporan->progresPenanganan->isEmpty())
                    <p class="text-sm text-gray-500">Belum ada pembaruan progres penanganan.</p>
                @else
                    <div class="space-y-4">
                        @foreach ($laporan->progresPenanganan as $progres)
                            <div class="rounded-lg border border-gray-200 p-4 text-sm">
                                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\StatusLaporan::warna((int) $progres->id_status) }}">
                                            {{ $progres->status?->nama_status }}
                                        </span>
                                        <span class="font-medium text-gray-900">{{ $progres->petugas?->name ?? '-' }}</span>
                                    </div>
                                    <span class="text-xs text-gray-500">
                                        {{ $progres->created_at?->format('d M Y H:i') ?? '-' }}
                                    </span>
                                </div>

                                <p class="whitespace-pre-line text-gray-800">{{ $progres->catatan }}</p>

                                @if ($progres->hasil_penanganan)
                                    <div class="mt-3 rounded-lg border border-green-200 bg-green-50 p-3">
                                        <div class="text-xs font-semibold uppercase tracking-wide text-green-800">Hasil Penanganan</div>
                                        <p class="mt-1 whitespace-pre-line text-green-900">{{ $progres->hasil_penanganan }}</p>
                                    </div>
                                @endif

                                @if ($progres->fotoBukti->isNotEmpty())
                                    <div class="mt-3">
                                        <div class="mb-2 text-xs font-medium text-gray-500">Foto Bukti Penanganan</div>
                                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                            @foreach ($progres->fotoBukti as $foto)
                                                <a href="{{ $foto->url }}" target="_blank" rel="noopener"
                                                   class="block overflow-hidden rounded-lg border border-gray-200">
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
            </div>
        </div>

        {{-- Kolom kanan: form pembaruan progres & penyelesaian --}}
        <div class="space-y-4">
            @if ($bisaPerbaruiProgres)
                <form id="perbarui-progres" method="POST" action="{{ route('petugas.tugas.progres', $laporan) }}" enctype="multipart/form-data"
                      class="scroll-mt-20 space-y-4 rounded-lg border border-gray-200 bg-white p-5">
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
                            class="w-full rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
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
                <div class="rounded-lg border border-blue-200 bg-blue-50 p-5 text-sm text-blue-900">
                    Laporan ini berstatus <strong>{{ $laporan->status?->nama_status }}</strong> sehingga progres dan penyelesaian tidak dapat diubah lagi.
                </div>
            @endif

            @if ((int) $laporan->id_status === \App\Models\StatusLaporan::SELESAI)
                <div class="rounded-lg border border-gray-200 bg-white p-5 text-sm">
                    <h2 class="text-base font-semibold text-gray-900">Ulasan Warga</h2>
                    @if ($laporan->ulasan)
                        <div class="mt-2 flex items-center gap-2">
                            <span class="text-lg text-amber-500" aria-label="Rating {{ $laporan->ulasan->rating }} dari 5">{{ str_repeat('★', $laporan->ulasan->rating) }}<span class="text-gray-300">{{ str_repeat('★', 5 - $laporan->ulasan->rating) }}</span></span>
                            <span class="font-medium text-gray-700">{{ \App\Models\UlasanPenanganan::labelRating($laporan->ulasan->rating) }}</span>
                        </div>
                        @if ($laporan->ulasan->komentar)
                            <p class="mt-2 whitespace-pre-line text-gray-800">{{ $laporan->ulasan->komentar }}</p>
                        @endif
                        <p class="mt-2 text-xs text-gray-500">Diberikan {{ $laporan->ulasan->created_at?->format('d M Y H:i') ?? '-' }}</p>
                    @else
                        <p class="mt-1 text-gray-500">Warga belum memberikan ulasan untuk penanganan ini.</p>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endsection
