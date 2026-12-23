@extends('layouts.app')

@section('title', 'Ubah Unit Penanganan')

@section('content')
    <x-form-page title="Ubah Unit Penanganan" subtitle="Perbarui informasi kontak, kategori, atau keterangan unit penanganan." :back-url="route('admin.unit.index')" back-label="Kembali ke Daftar Unit">
        <x-alert-notifikasi />

        <form method="POST" action="{{ route('admin.unit.update', $unit) }}" novalidate>
            @csrf
            @method('PUT')
            @include('admin.unit._form')
        </form>
    </x-form-page>
@endsection
