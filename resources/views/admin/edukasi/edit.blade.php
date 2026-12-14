@extends('layouts.app')

@section('title', 'Ubah Konten Edukasi')

@section('content')
    <div class="mb-6">
        <a href="{{ route('admin.edukasi.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Daftar Konten Edukasi</a>
        <h1 class="mt-1 text-2xl font-bold text-gray-900">Ubah Konten Edukasi</h1>
    </div>

    <div class="max-w-3xl rounded-lg border border-gray-200 bg-white p-6">
        <form method="POST" action="{{ route('admin.edukasi.update', $edukasi) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @include('admin.edukasi._form')

            <div class="flex items-center gap-3 border-t border-gray-100 pt-4">
                <button type="submit" class="rounded-lg bg-brand-600 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-700">
                    Simpan Perubahan
                </button>
                <a href="{{ route('admin.edukasi.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    Batal
                </a>
            </div>
        </form>
    </div>
@endsection
