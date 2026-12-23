@extends('layouts.app')

@section('title', 'Ubah Inspeksi Fasilitas')

@section('content')
    <x-form-page
        title="Ubah Inspeksi Fasilitas"
        subtitle="Perbarui tanggal pemeriksaan, status kondisi, atau catatan hasil inspeksi lapangan."
        :back-url="route('petugas.inspeksi.index')"
        back-label="Kembali ke Daftar Inspeksi"
    >
        <x-alert-notifikasi />

        <form method="POST" action="{{ route('petugas.inspeksi.update', $inspeksi) }}" novalidate>
            @csrf
            @method('PUT')
            @include('petugas.inspeksi._form')
        </form>
    </x-form-page>
@endsection
