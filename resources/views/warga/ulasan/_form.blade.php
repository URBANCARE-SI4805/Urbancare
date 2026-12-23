{{-- Form ulasan penanganan, dipakai halaman buat & ubah.
     Variabel: $laporan, $ulasan (null saat buat), $action, $method, $tombol --}}
<div class="grid gap-6 lg:grid-cols-3">
    {{-- Ringkasan laporan yang diulas --}}
    <section class="rounded-lg border border-gray-200 bg-white p-5 text-sm lg:col-span-1">
        <h2 class="text-base font-semibold text-gray-900">Ringkasan Laporan</h2>
        <dl class="mt-3 space-y-3">
            <div>
                <dt class="text-gray-500">Nomor Tiket</dt>
                <dd class="font-mono font-medium text-gray-900">{{ $laporan->nomor_tiket }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Judul Laporan</dt>
                <dd class="font-medium text-gray-900">{{ $laporan->judul }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Kategori</dt>
                <dd class="font-medium text-gray-900">{{ $laporan->kategori?->nama_kategori ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Wilayah</dt>
                <dd class="font-medium text-gray-900">
                    {{ $laporan->wilayah?->nama_wilayah ?? '-' }}
                    @if ($laporan->wilayah?->induk)
                        ({{ $laporan->wilayah->induk->nama_wilayah }})
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-gray-500">Unit Penanganan</dt>
                <dd class="font-medium text-gray-900">{{ $laporan->unit?->nama_unit ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500">Petugas Lapangan</dt>
                <dd class="font-medium text-gray-900">{{ $laporan->petugas?->name ?? '-' }}</dd>
            </div>
        </dl>
    </section>

    {{-- Form ulasan --}}
    <form method="POST" action="{{ $action }}"
          class="space-y-5 rounded-lg border border-gray-200 bg-white p-6 lg:col-span-2">
        @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

        <div>
            <label class="block text-sm font-medium text-slate-700">Rating Penanganan <span class="text-rose-600">*</span></label>
            <p class="mt-0.5 text-xs text-slate-500">Klik bintang untuk memilih tingkat kepuasanmu.</p>

            @php
                $nilaiTerpilih = (int) old('rating', $ulasan?->rating ?? 0);
                $labelRatingMap = [
                    1 => \App\Models\UlasanPenanganan::labelRating(1),
                    2 => \App\Models\UlasanPenanganan::labelRating(2),
                    3 => \App\Models\UlasanPenanganan::labelRating(3),
                    4 => \App\Models\UlasanPenanganan::labelRating(4),
                    5 => \App\Models\UlasanPenanganan::labelRating(5),
                ];
            @endphp

            <div id="pemilih-bintang" class="mt-3 flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-1" role="radiogroup" aria-label="Rating Penanganan">
                    @for ($nilai = 1; $nilai <= 5; $nilai++)
                        <label data-star-value="{{ $nilai }}"
                               data-star-label="{{ $labelRatingMap[$nilai] }}"
                               class="cursor-pointer rounded-lg p-1 transition hover:scale-110 focus-within:ring-2 focus-within:ring-teal-500">
                            <input
                                type="radio"
                                name="rating"
                                value="{{ $nilai }}"
                                @checked($nilaiTerpilih === $nilai)
                                required
                                class="sr-only"
                            >
                            <svg class="h-9 w-9 transition-colors {{ $nilai <= $nilaiTerpilih ? 'text-amber-400' : 'text-slate-200' }}"
                                 viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10.788 3.21c.448-1.077 1.976-1.077 2.424 0l2.082 5.006 5.404.434c1.164.093 1.636 1.545.749 2.305l-4.117 3.527 1.257 5.273c.271 1.136-.964 2.033-1.96 1.425L12 18.354 7.373 21.18c-.996.608-2.231-.29-1.96-1.425l1.257-5.273-4.117-3.527c-.887-.76-.415-2.212.749-2.305l5.404-.434 2.082-5.005Z" clip-rule="evenodd" />
                            </svg>
                            <span class="sr-only">{{ $labelRatingMap[$nilai] }}</span>
                        </label>
                    @endfor
                </div>

                <span id="label-bintang" class="text-sm font-semibold {{ $nilaiTerpilih > 0 ? 'text-amber-700' : 'text-slate-400' }}">
                    {{ $nilaiTerpilih > 0 ? $labelRatingMap[$nilaiTerpilih] : 'Pilih bintang' }}
                </span>
            </div>

            <script>
                (function () {
                    var wadah = document.getElementById('pemilih-bintang');
                    var labelEl = document.getElementById('label-bintang');
                    if (!wadah || !labelEl) return;

                    var items = Array.prototype.slice.call(wadah.querySelectorAll('[data-star-value]'));
                    var selected = {{ $nilaiTerpilih }};

                    function render(aktif) {
                        var teks = 'Pilih bintang';
                        items.forEach(function (el) {
                            var v = parseInt(el.dataset.starValue, 10);
                            var svg = el.querySelector('svg');
                            if (svg) {
                                svg.classList.toggle('text-amber-400', v <= aktif);
                                svg.classList.toggle('text-slate-200', v > aktif);
                            }
                            if (v === aktif) teks = el.dataset.starLabel || teks;
                        });
                        labelEl.textContent = teks;
                        labelEl.classList.toggle('text-amber-700', aktif > 0);
                        labelEl.classList.toggle('text-slate-400', aktif === 0);
                    }

                    items.forEach(function (el) {
                        var v = parseInt(el.dataset.starValue, 10);
                        var radio = el.querySelector('input[type="radio"]');
                        el.addEventListener('mouseenter', function () { render(v); });
                        if (radio) {
                            radio.addEventListener('change', function () {
                                selected = v;
                                render(selected);
                            });
                        }
                    });

                    wadah.addEventListener('mouseleave', function () { render(selected); });
                })();
            </script>

            @error('rating')
                <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="komentar" class="block text-sm font-medium text-gray-700">Komentar Ulasan <span class="text-red-600">*</span></label>
            <textarea
                id="komentar"
                name="komentar"
                rows="5"
                minlength="5"
                maxlength="2000"
                required
                placeholder="Bagikan pengalaman dan penilaianmu terhadap hasil penanganan petugas..."
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >{{ old('komentar', $ulasan?->komentar) }}</textarea>
            @error('komentar')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap gap-2">
            <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                {{ $tombol }}
            </button>
            <a href="{{ route('warga.ulasan.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                Batal
            </a>
        </div>
    </form>
</div>
