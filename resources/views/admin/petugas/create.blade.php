@extends('layouts.app')

@section('title', 'Tambah Petugas Lapangan')

@section('content')
    <x-form-page
        title="Tambah Petugas Lapangan"
        subtitle="Buat akun baru agar petugas lapangan dapat masuk dan menerima penugasan laporan."
        :back-url="route('admin.petugas.index')"
        back-label="Kembali ke Daftar Petugas"
    >
        <form method="POST" action="{{ route('admin.petugas.store') }}" class="space-y-4">
            @csrf
            @include('admin.petugas._form', ['isEdit' => false])
        </form>
    </x-form-page>
@endsection
