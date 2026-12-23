@extends('layouts.warga')

@section('title', 'Buat Laporan')

@section('content')
    <x-form-page
        title="Buat Laporan"
        subtitle="Laporkan kerusakan fasilitas kota lengkap dengan lokasi dan foto pendukung agar cepat ditangani."
        :back-url="route('warga.laporan.index')"
        back-label="Kembali ke Laporan Saya"
    >
        <form method="POST" action="{{ route('warga.laporan.store') }}" enctype="multipart/form-data">
            @csrf
            @include('warga.laporan._form')
        </form>
    </x-form-page>
@endsection
