@extends('layouts.warga')

@section('title', 'Mulai Percakapan Bantuan')

@section('content')
    <x-form-page
        title="Mulai Percakapan Bantuan"
        subtitle="Sampaikan pertanyaan atau kendala Anda kepada admin UrbanCare."
        :back-url="route('warga.percakapan.index')"
        back-label="Kembali ke Chat Bantuan"
    >
        <form method="POST" action="{{ route('warga.percakapan.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="subjek" class="mb-1 block text-sm font-medium text-gray-700">Subjek Percakapan <span class="text-red-600">*</span></label>
                <input
                    id="subjek"
                    type="text"
                    name="subjek"
                    value="{{ old('subjek') }}"
                    required
                    maxlength="160"
                    placeholder="Contoh: Kendala unggah foto bukti laporan jalan rusak"
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                >
                @error('subjek')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="isi_pesan" class="mb-1 block text-sm font-medium text-gray-700">Pesan Pertama <span class="text-red-600">*</span></label>
                <textarea
                    id="isi_pesan"
                    name="isi_pesan"
                    rows="5"
                    required
                    maxlength="2000"
                    placeholder="Jelaskan pertanyaan atau bantuan yang Anda butuhkan..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                >{{ old('isi_pesan') }}</textarea>
                @error('isi_pesan')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                <x-button type="submit" variant="primary">Kirim Pesan</x-button>
                <x-button :href="route('warga.percakapan.index')" variant="neutral">Batal</x-button>
            </div>
        </form>
    </x-form-page>
@endsection
