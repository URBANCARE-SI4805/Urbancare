@extends('layouts.app')

@section('title', 'Ubah Wilayah')

@section('content')
    <x-form-page title="Ubah Wilayah" subtitle="Perbarui nama atau hierarki wilayah." :back-url="route('admin.wilayah.index')" back-label="Kembali ke Daftar Wilayah">
        <form method="POST" action="{{ route('admin.wilayah.update', $wilayah) }}">
            @csrf
            @method('PUT')
            @include('admin.wilayah._form')
        </form>
    </x-form-page>
@endsection
