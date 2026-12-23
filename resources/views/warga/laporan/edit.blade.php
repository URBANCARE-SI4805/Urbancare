@extends('layouts.warga')

@section('title', 'Ubah Laporan')

@section('content')
    <x-form-page
        title="Ubah Laporan"
        :subtitle="'Perbarui detail laporan ' . $laporan->nomor_tiket"
        :back-url="route('warga.laporan.show', $laporan)"
        back-label="Kembali ke Detail Laporan"
    >
        <form method="POST" action="{{ route('warga.laporan.update', $laporan) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('warga.laporan._form')
        </form>
    </x-form-page>
@endsection
