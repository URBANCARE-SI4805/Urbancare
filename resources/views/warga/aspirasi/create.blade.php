@extends('layouts.warga')

@section('title', 'Kirim Aspirasi & Saran')

@section('content')
    <x-form-page
        title="Kirim Aspirasi & Saran"
        subtitle="Sampaikan gagasan, saran, atau usulan peningkatan fasilitas kota kepada pemerintah daerah."
        :back-url="route('warga.aspirasi.index')"
        back-label="Kembali ke Aspirasi Saya"
    >
        <form method="POST" action="{{ route('warga.aspirasi.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="judul" class="block text-sm font-medium text-gray-700">Judul Aspirasi / Saran <span class="text-red-600">*</span></label>
            <input
                type="text"
                id="judul"
                name="judul"
                maxlength="150"
                required
                value="{{ old('judul') }}"
                placeholder="Contoh: Usulan Penambahan Tempat Sampah Terpilah di Taman Kota"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >
            @error('judul')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="jenis" class="block text-sm font-medium text-gray-700">Jenis Masukan <span class="text-red-600">*</span></label>
                <select
                    id="jenis"
                    name="jenis"
                    required
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                >
                    @foreach ($daftarJenis as $opsiJenis)
                        <option value="{{ $opsiJenis }}" @selected(old('jenis', \App\Models\AspirasiSaran::JENIS_ASPIRASI) === $opsiJenis)>
                            {{ $opsiJenis }}
                        </option>
                    @endforeach
                </select>
                @error('jenis')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="id_wilayah" class="block text-sm font-medium text-gray-700">Wilayah / Kelurahan <span class="text-xs font-normal text-gray-500">(opsional)</span></label>
                <select
                    id="id_wilayah"
                    name="id_wilayah"
                    class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                >
                    <option value="">&mdash; Umum / Seluruh Kota &mdash;</option>
                    @foreach ($daftarWilayah as $wilayah)
                        <option value="{{ $wilayah->id_wilayah }}" @selected((string) old('id_wilayah') === (string) $wilayah->id_wilayah)>
                            {{ $wilayah->nama_wilayah }}@if ($wilayah->induk) ({{ $wilayah->induk->nama_wilayah }})@endif
                        </option>
                    @endforeach
                </select>
                @error('id_wilayah')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="isi" class="block text-sm font-medium text-gray-700">Isi Aspirasi / Saran <span class="text-red-600">*</span></label>
            <textarea
                id="isi"
                name="isi"
                rows="5"
                minlength="10"
                maxlength="3000"
                required
                placeholder="Tuliskan detail aspirasi, saran, atau usulanmu secara jelas..."
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
            >{{ old('isi') }}</textarea>
            @error('isi')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-wrap gap-2 border-t border-slate-100 pt-4">
            <x-button type="submit" variant="primary">Kirim Aspirasi</x-button>
            <x-button :href="route('warga.aspirasi.index')" variant="neutral">Batal</x-button>
        </div>
    </form>
    </x-form-page>
@endsection
