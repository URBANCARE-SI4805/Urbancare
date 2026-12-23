@php
    $idUnitTerpilih = (string) old('id_unit', $program->id_unit);
    $idWilayahTerpilih = (string) old('id_wilayah', $program->id_wilayah);
    $idFasilitasTerpilih = (string) old('id_fasilitas', $program->id_fasilitas);
    $statusTerpilih = old('status', $program->status ?? \App\Models\ProgramPemeliharaan::STATUS_TERJADWAL);
    $tanggalMulai = old('tanggal_mulai', $program->tanggal_mulai?->format('Y-m-d'));
    $tanggalSelesai = old('tanggal_selesai', $program->tanggal_selesai?->format('Y-m-d'));
@endphp

<div class="space-y-4">
    <div>
        <label for="nama_program" class="block text-sm font-medium text-gray-700">Nama Program <span class="text-red-600">*</span></label>
        <input
            type="text"
            id="nama_program"
            name="nama_program"
            maxlength="150"
            required
            value="{{ old('nama_program', $program->nama_program) }}"
            placeholder="Contoh: Pemeliharaan Drainase Kecamatan Coblong"
            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >
        @error('nama_program')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="deskripsi" class="block text-sm font-medium text-gray-700">Deskripsi Program <span class="text-red-600">*</span></label>
        <textarea
            id="deskripsi"
            name="deskripsi"
            rows="4"
            minlength="10"
            maxlength="3000"
            required
            placeholder="Jelaskan ruang lingkup, sasaran, dan rencana kegiatan pemeliharaan..."
            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >{{ old('deskripsi', $program->deskripsi) }}</textarea>
        @error('deskripsi')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="id_unit" class="block text-sm font-medium text-gray-700">Unit Penanganan <span class="text-red-600">*</span></label>
            <select
                id="id_unit"
                name="id_unit"
                required
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
                <option value="">&mdash; Pilih unit penanganan &mdash;</option>
                @foreach ($daftarUnit as $unit)
                    <option value="{{ $unit->id_unit }}" @selected($idUnitTerpilih === (string) $unit->id_unit)>
                        {{ $unit->nama_unit }}
                    </option>
                @endforeach
            </select>
            @error('id_unit')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">Status Program <span class="text-red-600">*</span></label>
            <select
                id="status"
                name="status"
                required
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
                @foreach ($daftarStatus as $opsiStatus)
                    <option value="{{ $opsiStatus }}" @selected($statusTerpilih === $opsiStatus)>{{ $opsiStatus }}</option>
                @endforeach
            </select>
            @error('status')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="id_wilayah" class="block text-sm font-medium text-gray-700">Wilayah / Kelurahan <span class="text-xs font-normal text-gray-500">(opsional)</span></label>
            <select
                id="id_wilayah"
                name="id_wilayah"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
                <option value="">&mdash; Seluruh wilayah &mdash;</option>
                @foreach ($daftarWilayah as $wilayah)
                    <option value="{{ $wilayah->id_wilayah }}" @selected($idWilayahTerpilih === (string) $wilayah->id_wilayah)>
                        {{ $wilayah->nama_wilayah }}@if ($wilayah->induk) ({{ $wilayah->induk->nama_wilayah }})@endif
                    </option>
                @endforeach
            </select>
            @error('id_wilayah')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="id_fasilitas" class="block text-sm font-medium text-gray-700">Fasilitas Kota <span class="text-xs font-normal text-gray-500">(opsional)</span></label>
            <select
                id="id_fasilitas"
                name="id_fasilitas"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
                <option value="">&mdash; Semua fasilitas / umum &mdash;</option>
                @foreach ($daftarFasilitas as $fasilitas)
                    <option value="{{ $fasilitas->id_fasilitas }}" @selected($idFasilitasTerpilih === (string) $fasilitas->id_fasilitas)>
                        {{ $fasilitas->nama_fasilitas }}
                    </option>
                @endforeach
            </select>
            @error('id_fasilitas')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="tanggal_mulai" class="block text-sm font-medium text-gray-700">Tanggal Mulai <span class="text-red-600">*</span></label>
            <input
                type="date"
                id="tanggal_mulai"
                name="tanggal_mulai"
                required
                value="{{ $tanggalMulai }}"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
            @error('tanggal_mulai')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="tanggal_selesai" class="block text-sm font-medium text-gray-700">Tanggal Selesai <span class="text-xs font-normal text-gray-500">(opsional)</span></label>
            <input
                type="date"
                id="tanggal_selesai"
                name="tanggal_selesai"
                value="{{ $tanggalSelesai }}"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
            @error('tanggal_selesai')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div class="flex flex-wrap gap-2 pt-2">
        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
            {{ $tombolSimpan ?? 'Simpan' }}
        </button>
        <a href="{{ route('admin.program.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
            Batal
        </a>
    </div>
</div>
