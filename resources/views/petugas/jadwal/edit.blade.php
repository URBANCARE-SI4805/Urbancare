@extends('layouts.app')

@section('title', 'Ubah Jadwal Penanganan')

@section('content')
    <x-form-page
        title="Ubah Jadwal Penanganan"
        subtitle="Perbarui waktu kunjungan, estimasi selesai, rencana tindakan, atau status jadwal penanganan."
        :back-url="route('petugas.jadwal.index')"
        back-label="Kembali ke Daftar Jadwal"
    >
        <x-alert-notifikasi />

        <form method="POST" action="{{ route('petugas.jadwal.update', $jadwal) }}" novalidate>
            @csrf
            @method('PUT')
            @include('petugas.jadwal._form')
        </form>
    </x-form-page>
@endsection
