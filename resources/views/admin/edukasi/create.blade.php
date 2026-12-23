@extends('layouts.app')

@section('title', 'Tambah Konten Edukasi')

@section('content')
    <x-form-page title="Tambah Konten Edukasi" subtitle="Publikasikan panduan atau artikel edukasi fasilitas kota untuk warga." :back-url="route('admin.edukasi.index')" back-label="Kembali ke Daftar Konten Edukasi">
        <form method="POST" action="{{ route('admin.edukasi.store') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf

            @include('admin.edukasi._form')

            <div class="flex items-center gap-3 border-t border-slate-100 pt-4">
                <x-button type="submit">Simpan Konten</x-button>
                <x-button :href="route('admin.edukasi.index')" variant="neutral">Batal</x-button>
            </div>
        </form>
    </x-form-page>
@endsection
