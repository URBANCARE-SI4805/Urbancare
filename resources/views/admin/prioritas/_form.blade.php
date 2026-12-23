<div class="space-y-4">
    <div>
        <label for="nama_prioritas" class="block text-sm font-medium text-gray-700">Nama Prioritas</label>
        <input type="text" id="nama_prioritas" name="nama_prioritas" maxlength="30" required
               value="{{ old('nama_prioritas', $prioritas->nama_prioritas) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
    </div>

    <div>
        <label for="kriteria" class="block text-sm font-medium text-gray-700">Kriteria <span class="text-gray-400">(opsional)</span></label>
        <textarea id="kriteria" name="kriteria" rows="4" maxlength="500"
                  class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">{{ old('kriteria', $prioritas->kriteria) }}</textarea>
    </div>

    <div class="flex gap-2">
        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Simpan</button>
        <a href="{{ route('admin.prioritas.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Batal</a>
    </div>
</div>
