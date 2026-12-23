@extends('layouts.app')

@section('title', 'Tambah Wilayah')

@section('content')
    <x-form-page title="Tambah Wilayah" subtitle="Tambahkan kecamatan atau kelurahan baru." :back-url="route('admin.wilayah.index')" back-label="Kembali ke Daftar Wilayah">
        <form method="POST" action="{{ route('admin.wilayah.store') }}">
            @csrf
            @include('admin.wilayah._form')
        </form>
    </x-form-page>
@endsection
