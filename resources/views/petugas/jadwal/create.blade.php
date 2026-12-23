@extends('layouts.app')

@section('title', 'Buat Jadwal Penanganan')

@section('content')
    <x-form-page
        title="Buat Jadwal Penanganan"
        subtitle="Tetapkan jadwal kunjungan lapangan dan rencana tindakan perbaikan pada laporan tugas Anda."
        :back-url="route('petugas.jadwal.index')"
        back-label="Kembali ke Daftar Jadwal"
    >
        <x-alert-notifikasi />

        <form method="POST" action="{{ route('petugas.jadwal.store') }}" novalidate>
            @csrf
            @include('petugas.jadwal._form')
        </form>
    </x-form-page>
@endsection
