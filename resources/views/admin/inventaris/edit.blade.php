@extends('layouts.app')

@section('title', 'Ubah Material')

@section('content')
    <x-form-page title="Ubah Material" subtitle="Perbarui nama, satuan, stok tersedia, atau keterangan material." :back-url="route('admin.inventaris.index')" back-label="Kembali ke Inventaris Material">
        <x-alert-notifikasi />

        <form method="POST" action="{{ route('admin.inventaris.update', $inventaris) }}" novalidate>
            @csrf
            @method('PUT')
            @include('admin.inventaris._form')
        </form>
    </x-form-page>
@endsection
