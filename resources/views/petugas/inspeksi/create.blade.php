@extends('layouts.app')

@section('title', 'Tambah Inspeksi Fasilitas')

@section('content')
    <x-form-page
        title="Tambah Inspeksi Fasilitas"
        subtitle="Catat hasil pemeriksaan kondisi fasilitas kota yang baru Anda lakukan di lapangan."
        :back-url="route('petugas.inspeksi.index')"
        back-label="Kembali ke Daftar Inspeksi"
    >
        <x-alert-notifikasi />

        <form method="POST" action="{{ route('petugas.inspeksi.store') }}" novalidate>
            @csrf
            @include('petugas.inspeksi._form')
        </form>
    </x-form-page>
@endsection
