<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — UrbanCare</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col overflow-x-clip bg-[#F4F5F7] font-sans text-slate-900 antialiased">
    <?php
        $pengguna = auth()->user();
        $inisial = strtoupper(substr((string) ($pengguna?->name ?? 'W'), 0, 1));
        $belumDibacaWarga = ($pengguna && \Illuminate\Support\Facades\Route::has('notifikasi.index'))
            ? $pengguna->notifikasiBelumDibaca()->count()
            : 0;
    ?>

    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/95 backdrop-blur-xs">
        <div class="flex min-h-[72px] w-full items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:px-5">
            <div class="flex shrink-0 items-center gap-2.5 lg:justify-self-start">
                {{-- Mobile Hamburger (44x44px) --}}
                <button type="button" id="tombol-drawer-warga" aria-label="Buka menu navigasi" aria-controls="drawer-warga" aria-expanded="false"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 lg:hidden">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                @if (\Illuminate\Support\Facades\Route::has('beranda'))
                    <a href="{{ route('beranda') }}" class="flex shrink-0 items-center gap-2.5">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-teal-700 text-white">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m3-3H15m-1.5 3H15" />
                            </svg>
                        </span>
                        <span class="text-lg font-bold tracking-tight text-slate-900">UrbanCare</span>
                    </a>
                @else
                    <span class="shrink-0 text-lg font-bold tracking-tight text-teal-700">UrbanCare</span>
                @endif
            </div>

            {{-- Desktop Nav (>= lg) --}}
            <nav class="hidden flex-wrap items-center justify-center gap-1 lg:flex lg:justify-self-center" aria-label="Menu warga">
                @if ($pengguna && ! $pengguna->isWarga())
                    <?php $ruteDashboard = $pengguna->isAdmin() ? 'admin.dashboard' : 'petugas.dashboard'; ?>
                    @if (\Illuminate\Support\Facades\Route::has($ruteDashboard))
                        <x-menu-item :item="['label' => 'Dashboard', 'route' => $ruteDashboard]" varian="nav" />
                    @endif
                @endif
                @foreach (config('menu.warga') as $butir)
                    @if ($butir['route'] !== 'notifikasi.index' && (empty($butir['auth']) || ($pengguna && $pengguna->isWarga())))
                        <x-menu-item :item="$butir" varian="nav" />
                    @endif
                @endforeach
            </nav>

            {{-- Right: Desktop Auth Actions + Mobile Bell & Hamburger --}}
            <div class="flex shrink-0 items-center gap-2 text-sm lg:justify-self-end">
                @auth
                    @if (\Illuminate\Support\Facades\Route::has('notifikasi.index'))
                        <?php $notifikasiAktifWarga = request()->routeIs('notifikasi.*'); ?>
                        <a href="{{ route('notifikasi.index') }}"
                           aria-label="Notifikasi"
                           class="relative inline-flex h-11 w-11 items-center justify-center rounded-xl border transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 {{ $notifikasiAktifWarga ? 'border-teal-300 bg-teal-50 text-teal-700' : 'border-slate-200/80 bg-white text-slate-600 hover:border-teal-300 hover:bg-teal-50 hover:text-teal-700' }}">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                            </svg>
                            @if ($belumDibacaWarga > 0)
                                <span class="absolute -top-1 -right-1 rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                                    {{ $belumDibacaWarga > 99 ? '99+' : $belumDibacaWarga }}
                                </span>
                            @endif
                        </a>
                    @endif

                    {{-- Desktop Avatar Click Dropdown --}}
                    <div class="relative hidden lg:block" data-dropdown>
                        <button type="button"
                                data-dropdown-trigger
                                aria-expanded="false"
                                aria-haspopup="true"
                                aria-controls="nav-dropdown-profil-warga"
                                class="flex min-h-[44px] items-center gap-2.5 rounded-xl border border-slate-200/80 bg-white py-1.5 pr-3 pl-1.5 transition hover:border-slate-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-teal-700 text-xs font-bold text-white">
                                {{ $inisial }}
                            </span>
                            <span class="text-left leading-tight">
                                <span class="block text-xs font-semibold text-slate-900">{{ $pengguna->name }}</span>
                                <span class="block text-[11px] text-slate-500 capitalize">{{ $pengguna->role }}</span>
                            </span>
                        </button>

                        <div id="nav-dropdown-profil-warga"
                             data-dropdown-menu
                             class="hidden absolute top-full right-0 z-40 mt-1.5 w-48 rounded-2xl border border-slate-200/80 bg-white p-1.5 shadow-lg">
                            <div class="border-b border-slate-100 px-3 py-2 text-xs">
                                <div class="font-semibold text-slate-900">{{ $pengguna->name }}</div>
                                <div class="text-slate-500 capitalize">{{ $pengguna->role }}</div>
                            </div>
                            @if (\Illuminate\Support\Facades\Route::has('logout'))
                                <form method="POST" action="{{ route('logout') }}" class="mt-1">
                                    @csrf
                                    <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                                        Keluar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="hidden items-center gap-2 lg:flex">
                        @if (\Illuminate\Support\Facades\Route::has('login'))
                            <a href="{{ route('login') }}" class="inline-flex min-h-[40px] items-center rounded-full border border-slate-200 px-4 py-1.5 font-medium text-slate-700 transition hover:bg-slate-50">Masuk</a>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('register'))
                            <a href="{{ route('register') }}" class="inline-flex min-h-[40px] items-center rounded-full bg-teal-700 px-4 py-1.5 font-semibold text-white shadow-xs transition hover:bg-teal-800">Daftar</a>
                        @endif
                    </div>
                @endauth

            </div>
        </div>
    </header>

    {{-- Mobile Slide-over Drawer (< lg) --}}
    <div id="backdrop-drawer-warga" class="fixed inset-0 z-40 hidden bg-slate-900/45 lg:hidden" aria-hidden="true"></div>
    <aside id="drawer-warga" class="fixed inset-y-0 left-0 z-50 hidden w-80 max-w-[85vw] flex-col bg-white shadow-xl lg:hidden">
        <div class="flex h-16 items-center justify-between border-b border-slate-100 px-5">
            <span class="text-base font-extrabold text-teal-800">Menu UrbanCare</span>
            <button type="button" id="tutup-drawer-warga" aria-label="Tutup menu navigasi"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto p-4" aria-label="Menu warga mobile">
            @if ($pengguna && ! $pengguna->isWarga())
                <?php $ruteDashboard = $pengguna->isAdmin() ? 'admin.dashboard' : 'petugas.dashboard'; ?>
                @if (\Illuminate\Support\Facades\Route::has($ruteDashboard))
                    <a href="{{ route($ruteDashboard) }}" class="flex min-h-[44px] items-center rounded-xl px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Dashboard</a>
                @endif
            @endif
            @foreach (config('menu.warga') as $butir)
                @if (\Illuminate\Support\Facades\Route::has($butir['route']) && (empty($butir['auth']) || ($pengguna && $pengguna->isWarga())))
                    <?php $aktifItem = request()->routeIs($butir['route'], str_replace('.index', '.*', $butir['route'])); ?>
                    <a href="{{ route($butir['route']) }}"
                       class="flex min-h-[44px] items-center justify-between rounded-xl px-3.5 py-2 text-sm {{ $aktifItem ? 'bg-teal-50 font-semibold text-teal-800' : 'text-slate-700 hover:bg-slate-50' }}">
                        <span>{{ $butir['label'] }}</span>
                        @if ($butir['route'] === 'notifikasi.index' && $belumDibacaWarga > 0)
                            <span class="rounded-full bg-rose-600 px-1.5 py-0.5 text-[11px] font-bold text-white">{{ $belumDibacaWarga }}</span>
                        @endif
                    </a>
                @endif
            @endforeach
        </nav>

        <div class="border-t border-slate-100 bg-slate-50/70 p-4">
            @auth
                <div class="mb-3 flex items-center gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-teal-700 text-xs font-bold text-white">{{ $inisial }}</span>
                    <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-slate-900">{{ $pengguna->name }}</div>
                        <div class="truncate text-xs text-slate-500 capitalize">{{ $pengguna->role }}</div>
                    </div>
                </div>
                @if (\Illuminate\Support\Facades\Route::has('logout'))
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="min-h-[44px] w-full rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">Keluar</button>
                    </form>
                @endif
            @else
                <div class="grid grid-cols-2 gap-2">
                    @if (\Illuminate\Support\Facades\Route::has('login'))
                        <a href="{{ route('login') }}" class="flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 bg-white text-sm font-semibold text-slate-700">Masuk</a>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('register'))
                        <a href="{{ route('register') }}" class="flex min-h-[44px] items-center justify-center rounded-xl bg-teal-700 text-sm font-semibold text-white">Daftar</a>
                    @endif
                </div>
            @endauth
        </div>
    </aside>

    <main class="w-full flex-1 px-4 py-7 pb-24 sm:px-6 lg:px-8 lg:py-9 lg:pb-12">
        @if (session('sukses'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal'))
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ session('gagal') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $pesan)
                        <li>{{ $pesan }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-5 pb-24 text-center text-xs text-slate-500 lg:pb-5">
        &copy; {{ date('Y') }} UrbanCare — Pelaporan Fasilitas Kota
    </footer>

    <x-bottom-nav mode="warga" :unread-count="$belumDibacaWarga" />

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnBuka = document.getElementById('tombol-drawer-warga');
            const btnTutup = document.getElementById('tutup-drawer-warga');
            const drawer = document.getElementById('drawer-warga');
            const backdrop = document.getElementById('backdrop-drawer-warga');
            if (!btnBuka || !drawer || !backdrop) return;

            const toggle = (open) => {
                drawer.classList.toggle('hidden', !open);
                drawer.classList.toggle('flex', open);
                backdrop.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);
                btnBuka.setAttribute('aria-expanded', String(open));
                if (!open) btnBuka.focus();
            };

            btnBuka.addEventListener('click', () => toggle(btnBuka.getAttribute('aria-expanded') !== 'true'));
            btnTutup?.addEventListener('click', () => toggle(false));
            backdrop.addEventListener('click', () => toggle(false));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && btnBuka.getAttribute('aria-expanded') === 'true') toggle(false);
            });

            // Desktop Avatar Dropdown
            const dropdowns = document.querySelectorAll('[data-dropdown]');
            const closeDropdowns = () => {
                dropdowns.forEach((d) => {
                    d.querySelector('[data-dropdown-menu]')?.classList.add('hidden');
                    d.querySelector('[data-dropdown-trigger]')?.setAttribute('aria-expanded', 'false');
                });
            };
            dropdowns.forEach((d) => {
                const trigger = d.querySelector('[data-dropdown-trigger]');
                const menu = d.querySelector('[data-dropdown-menu]');
                if (!trigger || !menu) return;
                trigger.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const opening = menu.classList.contains('hidden');
                    closeDropdowns();
                    if (opening) {
                        menu.classList.remove('hidden');
                        trigger.setAttribute('aria-expanded', 'true');
                    }
                });
            });
            document.addEventListener('click', closeDropdowns);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeDropdowns();
            });
        });
    </script>
</body>
</html>
