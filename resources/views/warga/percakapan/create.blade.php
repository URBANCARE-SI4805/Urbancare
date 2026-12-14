@extends('layouts.warga')

@section('title', 'Mulai Percakapan Bantuan')

@section('content')
    <div class="mb-6">
        <a href="{{ route('warga.percakapan.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Chat Bantuan</a>
        <h1 class="mt-1 text-2xl font-bold text-gray-900">Mulai Percakapan Bantuan</h1>
        <p class="mt-0.5 text-sm text-gray-600">Sampaikan pertanyaan atau kendala Anda kepada admin UrbanCare.</p>
    </div>

    <div class="max-w-2xl rounded-xl border border-gray-200 bg-white p-6">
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

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    Kirim Pesan
                </button>
                <a href="{{ route('warga.percakapan.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
