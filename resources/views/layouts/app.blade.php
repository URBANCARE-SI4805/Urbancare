<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — UrbanCare</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-gray-50 font-sans text-gray-800 antialiased">
    @php($pengguna = auth()->user())

    <header class="sticky top-0 z-10 flex h-14 items-center justify-between bg-brand-700 px-6 text-white shadow">
        <span class="text-lg font-bold tracking-tight">UrbanCare</span>

        <div class="flex items-center gap-4 text-sm">
            @if ($pengguna && \Illuminate\Support\Facades\Route::has('notifikasi.index'))
                @php($belumDibacaHeader = $pengguna->notifikasiBelumDibaca()->count())
                <a href="{{ route('notifikasi.index') }}"
                   aria-label="Notifikasi"
                   class="relative inline-flex items-center gap-1.5 rounded-lg bg-white/15 px-3 py-1.5 text-white hover:bg-white/25">
                    <span>Notifikasi</span>
                    @if ($belumDibacaHeader > 0)
                        <span class="rounded-full bg-red-500 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">
                            {{ $belumDibacaHeader > 99 ? '99+' : $belumDibacaHeader }}
                        </span>
                    @endif
                </a>
            @endif

            <span>{{ $pengguna?->name }} <span class="ml-1 rounded bg-white/20 px-2 py-0.5 text-xs capitalize">{{ $pengguna?->role }}</span></span>

            @if (\Illuminate\Support\Facades\Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-white/15 px-3 py-1.5 hover:bg-white/25">Keluar</button>
                </form>
            @endif
        </div>
    </header>

    <div class="flex">
        <aside class="sticky top-14 h-[calc(100vh-3.5rem)] w-64 shrink-0 overflow-y-auto border-r border-gray-200 bg-white p-3">
            <nav class="space-y-1" aria-label="Menu utama">
                @foreach (config('menu.'.($pengguna?->role ?? 'admin'), []) as $butir)
                    <x-menu-item :item="$butir" varian="sidebar" />
                @endforeach
            </nav>
        </aside>

        <main class="min-w-0 flex-1 p-6">
            @hasSection('hide_layout_alerts')
            @else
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
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
