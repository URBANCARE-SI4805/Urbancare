<div class="space-y-4">
    <div>
        <label for="id_fasilitas" class="block text-sm font-medium text-gray-700">
            Fasilitas Kota <span class="text-red-600" aria-hidden="true">*</span>
        </label>
        <select id="id_fasilitas" name="id_fasilitas" required
                @error('id_fasilitas') aria-invalid="true" aria-describedby="error-id_fasilitas" @enderror
                class="mt-1 w-full rounded-lg border bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('id_fasilitas') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            <option value="">— Pilih fasilitas kota —</option>
            @foreach ($daftarFasilitas as $fasilitas)
                <option value="{{ $fasilitas->id_fasilitas }}"
                        @selected((string) old('id_fasilitas', $inspeksi->id_fasilitas) === (string) $fasilitas->id_fasilitas)>
                    {{ $fasilitas->nama_fasilitas }} ({{ $fasilitas->jenis }}{{ $fasilitas->wilayah ? ' — '.$fasilitas->wilayah->nama_wilayah : '' }})
                </option>
            @endforeach
        </select>
        @error('id_fasilitas')
            <p id="error-id_fasilitas" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="tanggal_inspeksi" class="block text-sm font-medium text-gray-700">
                Tanggal Inspeksi <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <input type="date" id="tanggal_inspeksi" name="tanggal_inspeksi" required
                   value="{{ old('tanggal_inspeksi', $inspeksi->tanggal_inspeksi?->format('Y-m-d')) }}"
                   @error('tanggal_inspeksi') aria-invalid="true" aria-describedby="error-tanggal_inspeksi" @enderror
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('tanggal_inspeksi') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            @error('tanggal_inspeksi')
                <p id="error-tanggal_inspeksi" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="kondisi" class="block text-sm font-medium text-gray-700">
                Kondisi Fasilitas <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <select id="kondisi" name="kondisi" required
                    @error('kondisi') aria-invalid="true" aria-describedby="error-kondisi" @enderror
                    class="mt-1 w-full rounded-lg border bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('kondisi') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
                <option value="">— Pilih kondisi —</option>
                @foreach ($daftarKondisi as $opsiKondisi)
                    <option value="{{ $opsiKondisi }}" @selected(old('kondisi', $inspeksi->kondisi) === $opsiKondisi)>
                        {{ $opsiKondisi }}
                    </option>
                @endforeach
            </select>
            @error('kondisi')
                <p id="error-kondisi" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="catatan" class="block text-sm font-medium text-gray-700">
            Catatan Hasil Inspeksi <span class="text-red-600" aria-hidden="true">*</span>
        </label>
        <textarea id="catatan" name="catatan" rows="4" minlength="5" maxlength="2000" required
                  placeholder="Tuliskan temuan kondisi fisik fasilitas di lapangan secara rinci..."
                  aria-describedby="bantuan-catatan @error('catatan') error-catatan @enderror"
                  @error('catatan') aria-invalid="true" @enderror
                  class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('catatan') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">{{ old('catatan', $inspeksi->catatan) }}</textarea>
        <p id="bantuan-catatan" class="mt-1 text-xs text-gray-500">Minimal 5 karakter, maksimal 2000 karakter.</p>
        @error('catatan')
            <p id="error-catatan" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-2 pt-2">
        <button type="submit" class="cursor-pointer rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800">
            Simpan Inspeksi
        </button>
        <a href="{{ route('petugas.inspeksi.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">
            Batal
        </a>
    </div>
</div>
