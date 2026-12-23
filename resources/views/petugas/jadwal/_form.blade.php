<div class="space-y-4">
    @if ($daftarLaporan->isEmpty())
        <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Saat ini belum ada laporan aktif berstatus <strong>Ditugaskan</strong> atau <strong>Diproses</strong> pada akun Anda.
        </div>
    @endif

    <div>
        <label for="id_laporan" class="block text-sm font-medium text-gray-700">
            Laporan Penugasan <span class="text-red-600" aria-hidden="true">*</span>
        </label>
        <select id="id_laporan" name="id_laporan" required
                @error('id_laporan') aria-invalid="true" aria-describedby="error-id_laporan" @enderror
                class="mt-1 w-full rounded-lg border bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('id_laporan') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            <option value="">— Pilih laporan penugasan —</option>
            @foreach ($daftarLaporan as $laporan)
                <option value="{{ $laporan->id_laporan }}"
                        @selected((string) old('id_laporan', $jadwal->id_laporan) === (string) $laporan->id_laporan)>
                    {{ $laporan->nomor_tiket }} — {{ $laporan->judul }} ({{ $laporan->status?->nama_status ?? '-' }})
                </option>
            @endforeach
        </select>
        @error('id_laporan')
            <p id="error-id_laporan" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="tanggal_kunjungan" class="block text-sm font-medium text-gray-700">
                Tanggal Kunjungan <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <input type="date" id="tanggal_kunjungan" name="tanggal_kunjungan" required
                   value="{{ old('tanggal_kunjungan', $jadwal->tanggal_kunjungan?->format('Y-m-d')) }}"
                   @error('tanggal_kunjungan') aria-invalid="true" aria-describedby="error-tanggal_kunjungan" @enderror
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('tanggal_kunjungan') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            @error('tanggal_kunjungan')
                <p id="error-tanggal_kunjungan" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="waktu_mulai" class="block text-sm font-medium text-gray-700">
                Waktu Mulai <span class="text-gray-400">(opsional)</span>
            </label>
            <input type="time" id="waktu_mulai" name="waktu_mulai"
                   value="{{ old('waktu_mulai', $jadwal->waktu_mulai ? substr((string) $jadwal->waktu_mulai, 0, 5) : '') }}"
                   @error('waktu_mulai') aria-invalid="true" aria-describedby="error-waktu_mulai" @enderror
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('waktu_mulai') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            @error('waktu_mulai')
                <p id="error-waktu_mulai" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="estimasi_selesai" class="block text-sm font-medium text-gray-700">
                Estimasi Selesai <span class="text-gray-400">(opsional)</span>
            </label>
            <input type="date" id="estimasi_selesai" name="estimasi_selesai"
                   value="{{ old('estimasi_selesai', $jadwal->estimasi_selesai?->format('Y-m-d')) }}"
                   @error('estimasi_selesai') aria-invalid="true" aria-describedby="error-estimasi_selesai" @enderror
                   class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('estimasi_selesai') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
            @error('estimasi_selesai')
                <p id="error-estimasi_selesai" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="status" class="block text-sm font-medium text-gray-700">
                Status Jadwal <span class="text-red-600" aria-hidden="true">*</span>
            </label>
            <select id="status" name="status" required
                    @error('status') aria-invalid="true" aria-describedby="error-status" @enderror
                    class="mt-1 w-full rounded-lg border bg-white px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('status') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">
                <option value="">— Pilih status jadwal —</option>
                @foreach ($daftarStatus as $opsiStatus)
                    <option value="{{ $opsiStatus }}" @selected(old('status', $jadwal->status) === $opsiStatus)>
                        {{ $opsiStatus }}
                    </option>
                @endforeach
            </select>
            @error('status')
                <p id="error-status" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="rencana_tindakan" class="block text-sm font-medium text-gray-700">
            Rencana Tindakan <span class="text-red-600" aria-hidden="true">*</span>
        </label>
        <textarea id="rencana_tindakan" name="rencana_tindakan" rows="4" minlength="5" maxlength="2000" required
                  placeholder="Jelaskan rencana teknis penanganan, peralatan, atau kebutuhan material di lapangan..."
                  aria-describedby="bantuan-rencana @error('rencana_tindakan') error-rencana_tindakan @enderror"
                  @error('rencana_tindakan') aria-invalid="true" @enderror
                  class="mt-1 w-full rounded-lg border px-3 py-2 text-sm focus:border-brand-600 focus:outline-none @error('rencana_tindakan') border-red-500 bg-red-50/40 @else border-gray-300 @enderror">{{ old('rencana_tindakan', $jadwal->rencana_tindakan) }}</textarea>
        <p id="bantuan-rencana" class="mt-1 text-xs text-gray-500">Minimal 5 karakter, maksimal 2000 karakter.</p>
        @error('rencana_tindakan')
            <p id="error-rencana_tindakan" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex items-center gap-2 pt-2">
        <button type="submit" class="cursor-pointer rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800">
            Simpan Jadwal
        </button>
        <a href="{{ route('petugas.jadwal.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-100">
            Batal
        </a>
    </div>
</div>
