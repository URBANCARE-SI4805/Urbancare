@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
    <h1 class="text-xl font-bold text-gray-900">Daftar Akun Warga</h1>
    <p class="mt-1 text-sm text-gray-500">Buat akun untuk mulai melaporkan kerusakan fasilitas kota.</p>

    <form method="POST" action="{{ route('register.proses') }}" class="mt-6 space-y-4">
        @csrf

        <x-input name="name" label="Nama lengkap" type="text" required maxlength="100" autofocus autocomplete="name" />

        <x-input name="email" label="Email" type="email" required maxlength="100" autocomplete="username" />

        <x-input name="no_hp" label="Nomor HP" type="tel" required inputmode="numeric" placeholder="081234567890" autocomplete="tel" />

        <x-input name="password" label="Kata sandi" type="password" required minlength="8" autocomplete="new-password" hint="Minimal 8 karakter." />

        <x-input name="password_confirmation" label="Konfirmasi kata sandi" type="password" required autocomplete="new-password" />

        <x-button type="submit" class="w-full font-semibold">Daftar</x-button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-medium text-brand-700 hover:underline">Masuk</a>
    </p>
@endsection
