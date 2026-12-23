<div class="space-y-4">
    <div>
        <label for="nama_material" class="block text-sm font-medium text-gray-700">
            Nama Material <span class="text-red-600" aria-hidden="true">*</span>
        </label>
        <input type="text" id="nama_material" name="nama_material" maxlength="100" required
               value="{{ old('nama_material', $inventaris->nama_material) }}"
               placeholder="Contoh: Aspal Hotmix"
               @error('nama_material') aria-invalid="true" aria-describedby="error-nama_material" @enderror
               class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('nama_material') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
        @error('nama_material')
            <p id="error-nama_material" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="satuan" class="block text-sm font-medium text-gray-700">
                Satuan <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <input type="text" id="satuan" name="satuan" maxlength="20" required
                   placeholder="mis. sak, ton, meter, unit"
                   value="{{ old('satuan', $inventaris->satuan) }}"
                   @error('satuan') aria-invalid="true" aria-describedby="error-satuan" @enderror
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('satuan') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            @error('satuan')
                <p id="error-satuan" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="stok" class="block text-sm font-medium text-gray-700">
                Stok <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <input type="number" id="stok" name="stok" min="0" step="1" required
                   value="{{ old('stok', $inventaris->stok) }}"
                   @error('stok') aria-invalid="true" aria-describedby="error-stok" @enderror
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('stok') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            <p class="mt-1 text-xs text-gray-500">Stok 1–{{ \App\Models\InventarisMaterial::BATAS_STOK_MENIPIS }} = Menipis, 0 = Habis.</p>
            @error('stok')
                <p id="error-stok" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="keterangan" class="block text-sm font-medium text-gray-700">
            Keterangan <span class="text-gray-400">(opsional)</span>
        </label>
        <textarea id="keterangan" name="keterangan" rows="4" maxlength="500"
                  placeholder="Catatan fungsi atau spesifikasi material..."
                  @error('keterangan') aria-invalid="true" aria-describedby="error-keterangan" @enderror
                  class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('keterangan') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">{{ old('keterangan', $inventaris->keterangan) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">Maksimal 500 karakter.</p>
        @error('keterangan')
            <p id="error-keterangan" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-2 pt-2">
        <button type="submit" class="cursor-pointer rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800">Simpan</button>
        <a href="{{ route('admin.inventaris.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">Batal</a>
    </div>
</div>
