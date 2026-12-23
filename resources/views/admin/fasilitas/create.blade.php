@extends('layouts.app')

@section('title', 'Tambah Fasilitas Kota')

@section('content')
    <x-form-page title="Tambah Fasilitas Kota" subtitle="Tambahkan data fasilitas publik beserta wilayah dan alamatnya." :back-url="route('admin.fasilitas.index')" back-label="Kembali ke Daftar Fasilitas">
        <form method="POST" action="{{ route('admin.fasilitas.store') }}">
            @csrf
            @include('admin.fasilitas._form')
        </form>
    </x-form-page>
@endsection
