@php
    $nilaiTerbit = old('is_terbit', $edukasi->exists ? ($edukasi->is_terbit ? '1' : '0') : '1');
@endphp

<div class="space-y-4">
    <div>
        <label for="judul" class="mb-1 block text-sm font-medium text-gray-700">Judul Konten <span class="text-red-600">*</span></label>
        <input
            id="judul"
            type="text"
            name="judul"
            value="{{ old('judul', $edukasi->judul) }}"
            required
            maxlength="180"
            placeholder="Contoh: Panduan Menjaga Kebersihan Saluran Drainase Lingkungan"
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >
        @error('judul')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="kategori" class="mb-1 block text-sm font-medium text-gray-700">Kategori <span class="text-red-600">*</span></label>
            <select
                id="kategori"
                name="kategori"
                required
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
                <option value="">-- Pilih kategori --</option>
                @foreach ($daftarKategori as $opsiKategori)
                    <option value="{{ $opsiKategori }}" @selected(old('kategori', $edukasi->kategori) === $opsiKategori)>
                        {{ $opsiKategori }}
                    </option>
                @endforeach
            </select>
            @error('kategori')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="is_terbit" class="mb-1 block text-sm font-medium text-gray-700">Status Publikasi <span class="text-red-600">*</span></label>
            <select
                id="is_terbit"
                name="is_terbit"
                required
                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
                <option value="1" @selected((string) $nilaiTerbit === '1')>Tayang (Tampil ke Warga)</option>
                <option value="0" @selected((string) $nilaiTerbit === '0')>Draf (Disimpan Internal)</option>
            </select>
            @error('is_terbit')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="ringkasan" class="mb-1 block text-sm font-medium text-gray-700">Ringkasan Singkat</label>
        <textarea
            id="ringkasan"
            name="ringkasan"
            rows="2"
            maxlength="300"
            placeholder="Ringkasan singkat yang ditampilkan di daftar artikel edukasi (opsional)..."
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >{{ old('ringkasan', $edukasi->ringkasan) }}</textarea>
        @error('ringkasan')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="isi" class="mb-1 block text-sm font-medium text-gray-700">Isi Konten Edukasi <span class="text-red-600">*</span></label>
        <textarea
            id="isi"
            name="isi"
            rows="8"
            required
            placeholder="Tuliskan materi edukasi fasilitas kota secara lengkap dan mudah dipahami warga..."
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >{{ old('isi', $edukasi->isi) }}</textarea>
        @error('isi')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="gambar" class="mb-1 block text-sm font-medium text-gray-700">Gambar Ilustrasi (Opsional)</label>
        @if ($edukasi->exists && $edukasi->gambar_path)
            <div class="mb-3 rounded-lg border border-gray-200 bg-gray-50 p-3">
                <img src="{{ asset('storage/'.$edukasi->gambar_path) }}" alt="{{ $edukasi->judul }}" class="max-h-44 rounded object-cover">
                <label class="mt-2 inline-flex items-center gap-2 text-xs text-red-700">
                    <input type="checkbox" name="hapus_gambar" value="1" @checked(old('hapus_gambar'))>
                    Hapus gambar saat ini
                </label>
            </div>
        @endif
        <input
            id="gambar"
            type="file"
            name="gambar"
            accept=".jpg,.jpeg,.png,.webp"
            class="block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-brand-700 hover:file:bg-brand-100"
        >
        <p class="mt-1 text-xs text-gray-500">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</p>
        @error('gambar')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>
</div>
