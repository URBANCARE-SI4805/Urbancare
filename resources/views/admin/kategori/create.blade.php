@extends('layouts.app')

@section('title', 'Tambah Kategori Masalah')

@section('content')
    <x-form-page title="Tambah Kategori Masalah" subtitle="Tambahkan kategori permasalahan fasilitas kota baru." :back-url="route('admin.kategori.index')" back-label="Kembali ke Daftar Kategori">
        <form method="POST" action="{{ route('admin.kategori.store') }}">
            @csrf
            @include('admin.kategori._form')
        </form>
    </x-form-page>
@endsection
