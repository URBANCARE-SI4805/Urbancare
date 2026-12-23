@extends('layouts.app')

@section('title', 'Tambah Material')

@section('content')
    <x-form-page title="Tambah Material" subtitle="Catat material baru beserta jumlah stok awalnya ke dalam inventaris." :back-url="route('admin.inventaris.index')" back-label="Kembali ke Inventaris Material">
        <x-alert-notifikasi />

        <form method="POST" action="{{ route('admin.inventaris.store') }}" novalidate>
            @csrf
            @include('admin.inventaris._form')
        </form>
    </x-form-page>
@endsection
