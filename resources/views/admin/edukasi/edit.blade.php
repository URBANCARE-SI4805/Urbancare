@extends('layouts.app')

@section('title', 'Ubah Konten Edukasi')

@section('content')
    <x-form-page title="Ubah Konten Edukasi" subtitle="Perbarui judul, isi, ilustrasi, atau status tayang konten edukasi." :back-url="route('admin.edukasi.index')" back-label="Kembali ke Daftar Konten Edukasi">
        <form method="POST" action="{{ route('admin.edukasi.update', $edukasi) }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            @include('admin.edukasi._form')

            <div class="flex items-center gap-3 border-t border-slate-100 pt-4">
                <x-button type="submit">Simpan Perubahan</x-button>
                <x-button :href="route('admin.edukasi.index')" variant="neutral">Batal</x-button>
            </div>
        </form>
    </x-form-page>
@endsection
