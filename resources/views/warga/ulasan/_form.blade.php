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
            <label class="block text-sm font-medium text-gray-700">Rating Penanganan <span class="text-red-600">*</span></label>
            <p class="mt-0.5 text-xs text-gray-500">Pilih tingkat kepuasanmu dari 1 (Sangat Buruk) hingga 5 (Sangat Baik).</p>

            <div class="mt-3 grid gap-2 sm:grid-cols-5">
                @for ($nilai = 1; $nilai <= 5; $nilai++)
                    @php($terpilih = (string) old('rating', $ulasan?->rating) === (string) $nilai)
                    {{-- Tanda terpilih memakai has-checked agar langsung berubah saat diklik --}}
                    <label class="group relative flex cursor-pointer flex-col items-center rounded-lg border border-gray-200 p-3 text-center transition hover:bg-gray-50 has-checked:border-brand-600 has-checked:bg-brand-50 has-checked:ring-2 has-checked:ring-brand-600 has-focus-visible:ring-2 has-focus-visible:ring-brand-300">
                        <input
                            type="radio"
                            name="rating"
                            value="{{ $nilai }}"
                            @checked($terpilih)
                            required
                            class="sr-only"
                        >
                        <span class="absolute -right-2 -top-2 hidden h-5 w-5 items-center justify-center rounded-full bg-brand-600 text-xs font-bold text-white shadow group-has-checked:flex" aria-hidden="true">✓</span>
                        <span class="text-base font-bold text-amber-500">{{ str_repeat('★', $nilai) }}</span>
                        <span class="mt-1 text-xs font-semibold text-gray-900 group-has-checked:text-brand-700">{{ $nilai }} / 5</span>
                        <span class="text-[11px] text-gray-500 group-has-checked:font-medium group-has-checked:text-brand-700">{{ \App\Models\UlasanPenanganan::labelRating($nilai) }}</span>
                        <span class="mt-1 hidden text-[10px] font-semibold uppercase tracking-wide text-brand-700 group-has-checked:block">Dipilih</span>
                    </label>
                @endfor
            </div>

            @error('rating')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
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
            <button type="submit" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                {{ $tombol }}
            </button>
            <a href="{{ route('warga.ulasan.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                Batal
            </a>
        </div>
    </form>
</div>
