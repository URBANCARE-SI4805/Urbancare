@extends('layouts.app')

@section('title', 'Tambah Prioritas')

@section('content')
    <x-form-page title="Tambah Prioritas" subtitle="Tambahkan tingkat prioritas penanganan laporan." :back-url="route('admin.prioritas.index')" back-label="Kembali ke Daftar Prioritas">
        <form method="POST" action="{{ route('admin.prioritas.store') }}">
            @csrf
            @include('admin.prioritas._form')
        </form>
    </x-form-page>
@endsection
