@extends('layouts.app')

@section('title', 'Ubah Petugas Lapangan')

@section('content')
    <x-form-page
        title="Ubah Petugas Lapangan"
        :subtitle="'Perbarui informasi akun petugas ' . $petugas->name"
        :back-url="route('admin.petugas.index')"
        back-label="Kembali ke Daftar Petugas"
    >
        <form method="POST" action="{{ route('admin.petugas.update', $petugas) }}" class="space-y-4">
            @csrf
            @method('PUT')
            @include('admin.petugas._form', ['isEdit' => true])
        </form>
    </x-form-page>
@endsection
