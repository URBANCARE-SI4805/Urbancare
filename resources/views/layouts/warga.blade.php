<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — UrbanCare</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-gray-50 font-sans text-gray-800 antialiased">
    @php($pengguna = auth()->user())

    <header class="bg-white shadow-sm">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-6 py-3">
            @if (\Illuminate\Support\Facades\Route::has('beranda'))
                <a href="{{ route('beranda') }}" class="text-xl font-bold tracking-tight text-brand-700">UrbanCare</a>
            @else
                <span class="text-xl font-bold tracking-tight text-brand-700">UrbanCare</span>
            @endif

            <nav class="flex flex-1 flex-wrap items-center gap-1" aria-label="Menu warga">
                @foreach (config('menu.warga') as $butir)
                    @if (empty($butir['auth']) || $pengguna)
                        <x-menu-item :item="$butir" varian="nav" />
                    @endif
                @endforeach
            </nav>

            <div class="flex items-center gap-3 text-sm">
                @auth
                    @if (\Illuminate\Support\Facades\Route::has('notifikasi.index'))
                        @php($belumDibacaWarga = $pengguna->notifikasiBelumDibaca()->count())
                        <a href="{{ route('notifikasi.index') }}"
                           aria-label="Notifikasi"
                           class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-gray-700 hover:bg-gray-50">
                            <span>Notifikasi</span>
                            @if ($belumDibacaWarga > 0)
                                <span class="rounded-full bg-red-600 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">
                                    {{ $belumDibacaWarga > 99 ? '99+' : $belumDibacaWarga }}
                                </span>
                            @endif
                        </a>
                    @endif
                    <span class="font-medium">{{ $pengguna->name }}</span>
                    @if (\Illuminate\Support\Facades\Route::has('logout'))
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-brand-600 px-3 py-1.5 text-brand-700 hover:bg-brand-50">Keluar</button>
                        </form>
                    @endif
                @else
                    @if (\Illuminate\Support\Facades\Route::has('login'))
                        <a href="{{ route('login') }}" class="rounded-lg border border-brand-600 px-3 py-1.5 text-brand-700 hover:bg-brand-50">Masuk</a>
                    @else
                        <span class="rounded-lg border border-gray-300 px-3 py-1.5 text-gray-400">Masuk</span>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('register'))
                        <a href="{{ route('register') }}" class="rounded-lg bg-brand-600 px-3 py-1.5 text-white hover:bg-brand-700">Daftar</a>
                    @else
                        <span class="rounded-lg bg-gray-200 px-3 py-1.5 text-gray-400">Daftar</span>
                    @endif
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto w-full max-w-6xl flex-1 px-6 py-8">
        @if (session('sukses'))
            <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal'))
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('gagal') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-gray-200 bg-white py-4 text-center text-xs text-gray-500">
        &copy; {{ date('Y') }} UrbanCare — Pelaporan Fasilitas Kota
    </footer>
</body>
</html>
