@php
    $tingkat = old('tingkat', $wilayah->tingkat ?? 'kecamatan');
    $idInduk = old('id_induk', $wilayah->id_induk);
@endphp

<div class="space-y-6">
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label for="nama_wilayah" class="mb-1.5 block text-sm font-medium text-slate-700">
                Nama Wilayah <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            <input type="text" id="nama_wilayah" name="nama_wilayah" maxlength="100" required
                   value="{{ old('nama_wilayah', $wilayah->nama_wilayah) }}"
                   @error('nama_wilayah') aria-invalid="true" aria-describedby="nama_wilayah-error" @enderror
                   class="min-h-[44px] w-full rounded-xl border bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20 {{ $errors->has('nama_wilayah') ? 'border-rose-400' : 'border-slate-300' }}">
            @error('nama_wilayah')
                <p id="nama_wilayah-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="tingkat" class="mb-1.5 block text-sm font-medium text-slate-700">
                Tingkat <span class="text-rose-600" aria-hidden="true">*</span>
            </label>
            @if ($kunciTingkat)
                <input type="hidden" name="tingkat" value="kecamatan">
                <select id="tingkat" disabled class="min-h-[44px] w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-base text-slate-500">
                    <option>Kecamatan</option>
                </select>
                <p class="mt-1.5 text-xs text-slate-500">Tingkat tidak dapat diubah karena kecamatan ini masih memiliki kelurahan.</p>
            @else
                <select id="tingkat" name="tingkat" required
                        @error('tingkat') aria-invalid="true" aria-describedby="tingkat-error" @enderror
                        class="min-h-[44px] w-full rounded-xl border bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20 {{ $errors->has('tingkat') ? 'border-rose-400' : 'border-slate-300' }}">
                    <option value="kecamatan" @selected($tingkat === 'kecamatan')>Kecamatan</option>
                    <option value="kelurahan" @selected($tingkat === 'kelurahan')>Kelurahan</option>
                </select>
                @error('tingkat')
                    <p id="tingkat-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
                @enderror
            @endif
        </div>
    </div>

    <div id="blok-induk" @if ($tingkat !== 'kelurahan') class="hidden" @endif>
        <label for="id_induk" class="mb-1.5 block text-sm font-medium text-slate-700">
            Kecamatan Induk <span class="text-rose-600" aria-hidden="true">*</span>
        </label>
        <select id="id_induk" name="id_induk"
                @error('id_induk') aria-invalid="true" aria-describedby="id_induk-error" @enderror
                class="min-h-[44px] w-full rounded-xl border bg-white px-3.5 py-2.5 text-base text-slate-900 focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600/20 {{ $errors->has('id_induk') ? 'border-rose-400' : 'border-slate-300' }}">
            <option value="">— Pilih kecamatan —</option>
            @foreach ($daftarKecamatan as $kecamatan)
                <option value="{{ $kecamatan->id_wilayah }}" @selected((string) $idInduk === (string) $kecamatan->id_wilayah)>
                    {{ $kecamatan->nama_wilayah }}
                </option>
            @endforeach
        </select>
        @error('id_induk')
            <p id="id_induk-error" class="mt-1 text-xs text-rose-700">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-3 border-t border-slate-100 pt-5">
        <x-button type="submit">Simpan</x-button>
        <x-button :href="route('admin.wilayah.index')" variant="neutral">Batal</x-button>
    </div>
</div>

<script>
    (function () {
        var tingkat = document.getElementById('tingkat');
        var blok = document.getElementById('blok-induk');
        var induk = document.getElementById('id_induk');

        function perbarui() {
            var kelurahan = tingkat.value === 'kelurahan';
            blok.classList.toggle('hidden', !kelurahan);
            induk.disabled = !kelurahan;
        }

        if (tingkat && !tingkat.disabled) {
            tingkat.addEventListener('change', perbarui);
            perbarui();
        } else {
            induk.disabled = true;
        }
    })();
</script>
