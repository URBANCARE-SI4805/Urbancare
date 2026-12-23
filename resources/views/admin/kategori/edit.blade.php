@extends('layouts.app')

@section('title', 'Ubah Kategori Masalah')

@section('content')
    <x-form-page title="Ubah Kategori Masalah" subtitle="Perbarui nama atau deskripsi kategori masalah." :back-url="route('admin.kategori.index')" back-label="Kembali ke Daftar Kategori">
        <form method="POST" action="{{ route('admin.kategori.update', $kategori) }}">
            @csrf
            @method('PUT')
            @include('admin.kategori._form')
        </form>
    </x-form-page>
@endsection
