@extends('layouts.app')

@section('title', 'Tambah Program Pemeliharaan Kota')

@section('content')
    <x-form-page title="Tambah Program Pemeliharaan Kota" subtitle="Isi detail jadwal, unit penanggung jawab, dan wilayah sasaran program." :back-url="route('admin.program.index')" back-label="Kembali ke Daftar Program">
        <form method="POST" action="{{ route('admin.program.store') }}">
            @csrf
            @include('admin.program._form', ['tombolSimpan' => 'Simpan Program'])
        </form>
    </x-form-page>
@endsection
