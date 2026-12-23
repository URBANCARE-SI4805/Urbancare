@extends('layouts.app')

@section('title', 'Ubah Prioritas')

@section('content')
    <x-form-page title="Ubah Prioritas" subtitle="Perbarui nama atau kriteria tingkat prioritas." :back-url="route('admin.prioritas.index')" back-label="Kembali ke Daftar Prioritas">
        <form method="POST" action="{{ route('admin.prioritas.update', $prioritas) }}">
            @csrf
            @method('PUT')
            @include('admin.prioritas._form')
        </form>
    </x-form-page>
@endsection
