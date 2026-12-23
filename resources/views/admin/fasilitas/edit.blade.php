@extends('layouts.app')

@section('title', 'Ubah Fasilitas Kota')

@section('content')
    <x-form-page title="Ubah Fasilitas Kota" subtitle="Perbarui informasi fasilitas kota yang terdaftar." :back-url="route('admin.fasilitas.index')" back-label="Kembali ke Daftar Fasilitas">
        <form method="POST" action="{{ route('admin.fasilitas.update', $fasilitas) }}">
            @csrf
            @method('PUT')
            @include('admin.fasilitas._form')
        </form>
    </x-form-page>
@endsection
