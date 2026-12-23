@extends('layouts.app')

@section('title', 'Ubah Program Pemeliharaan Kota')

@section('content')
    <x-form-page title="Ubah Program Pemeliharaan Kota" subtitle="Perbarui jadwal, status, atau detail pelaksanaan program pemeliharaan." :back-url="route('admin.program.index')" back-label="Kembali ke Daftar Program">
        <form method="POST" action="{{ route('admin.program.update', $program) }}">
            @csrf
            @method('PUT')
            @include('admin.program._form', ['tombolSimpan' => 'Perbarui Program'])
        </form>
    </x-form-page>
@endsection
