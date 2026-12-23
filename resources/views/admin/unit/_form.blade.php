<div class="space-y-4">
    <div>
        <label for="nama_unit" class="block text-sm font-medium text-gray-700">
            Nama Unit <span class="text-red-600" aria-hidden="true">*</span>
        </label>
        <input type="text" id="nama_unit" name="nama_unit" maxlength="100" required
               value="{{ old('nama_unit', $unit->nama_unit) }}"
               placeholder="Contoh: Dinas Pekerjaan Umum dan Penataan Ruang"
               @error('nama_unit') aria-invalid="true" aria-describedby="error-nama_unit" @enderror
               class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('nama_unit') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
        @error('nama_unit')
            <p id="error-nama_unit" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="id_kategori" class="block text-sm font-medium text-gray-700">
            Kategori yang Ditangani <span class="text-gray-400">(opsional)</span>
        </label>
        <select id="id_kategori" name="id_kategori"
                @error('id_kategori') aria-invalid="true" aria-describedby="error-id_kategori" @enderror
                class="mt-1 w-full rounded-lg border bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('id_kategori') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            <option value="">— Tidak terikat kategori —</option>
            @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->id_kategori }}" @selected((string) old('id_kategori', $unit->id_kategori) === (string) $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
            @endforeach
        </select>
        @error('id_kategori')
            <p id="error-id_kategori" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="kontak" class="block text-sm font-medium text-gray-700">
            Kontak <span class="text-gray-400">(opsional)</span>
        </label>
        <input type="text" id="kontak" name="kontak" maxlength="50"
               value="{{ old('kontak', $unit->kontak) }}"
               placeholder="Contoh: 022-7207111"
               @error('kontak') aria-invalid="true" aria-describedby="error-kontak" @enderror
               class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('kontak') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
        @error('kontak')
            <p id="error-kontak" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="keterangan" class="block text-sm font-medium text-gray-700">
            Keterangan <span class="text-gray-400">(opsional)</span>
        </label>
        <textarea id="keterangan" name="keterangan" rows="4" maxlength="500"
                  placeholder="Deskripsi singkat cakupan tugas unit penanganan..."
                  @error('keterangan') aria-invalid="true" aria-describedby="error-keterangan" @enderror
                  class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('keterangan') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">{{ old('keterangan', $unit->keterangan) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Maksimal 500 karakter.</p>
        @error('keterangan')
            <p id="error-keterangan" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-2 pt-2">
        <button type="submit" class="cursor-pointer rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800">Simpan</button>
        <a href="{{ route('admin.unit.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">Batal</a>
    </div>
</div>
