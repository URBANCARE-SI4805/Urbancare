<div class="space-y-4">
    <div>
        <label for="nama_kategori" class="block text-sm font-medium text-gray-700">Nama Kategori</label>
        <input type="text" id="nama_kategori" name="nama_kategori" maxlength="50" required
               value="{{ old('nama_kategori', $kategori->nama_kategori) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
    </div>

    <div>
        <label for="deskripsi" class="block text-sm font-medium text-gray-700">Deskripsi <span class="text-gray-400">(opsional)</span></label>
        <textarea id="deskripsi" name="deskripsi" rows="4" maxlength="500"
                  class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">{{ old('deskripsi', $kategori->deskripsi) }}</textarea>
    </div>

    <div class="flex gap-2">
        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Simpan</button>
        <a href="{{ route('admin.kategori.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Batal</a>
    </div>
</div>
