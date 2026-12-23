@extends('layouts.app')

@section('title', 'Tambah Unit Penanganan')

@section('content')
    <x-form-page title="Tambah Unit Penanganan" subtitle="Tambahkan instansi atau tim teknis baru untuk penanganan laporan." :back-url="route('admin.unit.index')" back-label="Kembali ke Daftar Unit">
        <x-alert-notifikasi />

        <form method="POST" action="{{ route('admin.unit.store') }}" novalidate>
            @csrf
            @include('admin.unit._form')
        </form>
    </x-form-page>
@endsection
