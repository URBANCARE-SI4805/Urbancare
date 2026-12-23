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
<body class="min-h-screen overflow-x-clip bg-[#F4F5F7] font-sans text-slate-900 antialiased">
    <?php
        $pengguna = auth()->user();
        $roleSaatIni = $pengguna?->role ?? 'admin';
        $labelRole = $roleSaatIni === 'admin' ? 'Admin Kota' : 'Petugas Lapangan';
        $inisial = strtoupper(substr((string) ($pengguna?->name ?? 'U'), 0, 1));
        $belumDibacaHeader = ($pengguna && \Illuminate\Support\Facades\Route::has('notifikasi.index'))
            ? $pengguna->notifikasiBelumDibaca()->count()
            : 0;
        $daftarMenu = config('menu.'.$roleSaatIni, []);
        $grupAdmin = [
            'Operasional' => ['admin.dashboard', 'admin.verifikasi.index', 'admin.laporan.index', 'admin.penugasan.index'],
            'Data Master' => ['admin.wilayah.index', 'admin.kategori.index', 'admin.prioritas.index', 'admin.fasilitas.index', 'admin.unit.index', 'admin.inventaris.index', 'admin.petugas.index'],
            'Layanan Warga' => ['admin.program.index', 'admin.edukasi.index', 'admin.ulasan.index', 'admin.aspirasi.index', 'admin.percakapan.index'],
            'Sistem' => ['admin.riwayat.index'],
        ];
        $notifikasiAktif = request()->routeIs('notifikasi.*');
    ?>

    {{-- Desktop Left Sidebar (>= lg) --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-64 flex-col border-r border-slate-200/80 bg-white lg:flex">
        {{-- Brand --}}
        <div class="flex h-16 shrink-0 items-center gap-2.5 border-b border-slate-100 px-5">
            <a href="{{ \Illuminate\Support\Facades\Route::has($roleSaatIni.'.dashboard') ? route($roleSaatIni.'.dashboard') : url('/') }}"
               class="flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-teal-700 text-white shadow-xs">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m3-3H15m-1.5 3H15" />
                    </svg>
                </span>
                <span class="leading-tight">
                    <span class="block text-base font-extrabold tracking-tight text-slate-900">UrbanCare</span>
                    <span class="block text-[11px] font-medium text-slate-500">{{ $labelRole }}</span>
                </span>
            </a>
        </div>

        {{-- Navigation --}}
        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Menu utama">
            @if ($roleSaatIni === 'admin')
                @foreach ($grupAdmin as $namaGrup => $ruteGrup)
                    <?php
                        $itemGrup = array_values(array_filter(
                            $daftarMenu,
                            fn ($m) => in_array($m['route'], $ruteGrup, true) && \Illuminate\Support\Facades\Route::has($m['route'])
                        ));
                    ?>
                    @if ($itemGrup !== [])
                        <div>
                            <div class="mb-1.5 px-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">{{ $namaGrup }}</div>
                            <div class="space-y-0.5">
                                @foreach ($itemGrup as $butir)
                                    <?php $aktifItem = request()->routeIs($butir['route'], str_replace('.index', '.*', $butir['route'])); ?>
                                    <a href="{{ route($butir['route']) }}"
                                       @if ($aktifItem) aria-current="page" @endif
                                       class="flex min-h-[38px] items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition {{ $aktifItem ? 'bg-teal-50 font-semibold text-teal-800' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                        <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $aktifItem ? 'bg-teal-600' : 'bg-slate-300' }}" aria-hidden="true"></span>
                                        <span class="truncate">{{ $butir['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            @else
                <div>
                    <div class="mb-1.5 px-3 text-[11px] font-bold tracking-wider text-slate-400 uppercase">Menu Petugas</div>
                    <div class="space-y-0.5">
                        @foreach ($daftarMenu as $butir)
                            @if ($butir['route'] !== 'notifikasi.index' && \Illuminate\Support\Facades\Route::has($butir['route']))
                                <?php $aktifItem = request()->routeIs($butir['route'], str_replace('.index', '.*', $butir['route'])); ?>
                                <a href="{{ route($butir['route']) }}"
                                   @if ($aktifItem) aria-current="page" @endif
                                   class="flex min-h-[40px] items-center gap-2.5 rounded-xl px-3 py-2 text-sm transition {{ $aktifItem ? 'bg-teal-50 font-semibold text-teal-800' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}">
                                    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $aktifItem ? 'bg-teal-600' : 'bg-slate-300' }}" aria-hidden="true"></span>
                                    <span class="truncate">{{ $butir['label'] }}</span>
                                </a>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endif
        </nav>

        {{-- Sidebar Footer: User Profile & Logout --}}
        <div class="shrink-0 border-t border-slate-100 bg-slate-50/60 p-3">
            <div class="flex items-center gap-2.5 px-1.5 pb-2.5">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-teal-700 text-xs font-bold text-white">{{ $inisial }}</span>
                <div class="min-w-0 leading-tight">
                    <div class="truncate text-xs font-semibold text-slate-900">{{ $pengguna?->name }}</div>
                    <div class="truncate text-[11px] text-slate-500">{{ $labelRole }}</div>
                </div>
            </div>
            @if (\Illuminate\Support\Facades\Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="flex min-h-[38px] w-full cursor-pointer items-center justify-center rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">
                        Keluar
                    </button>
                </form>
            @endif
        </div>
    </aside>

    {{-- Mobile Slide-over Drawer (< lg) --}}
    <div id="backdrop-drawer" class="fixed inset-0 z-40 hidden bg-slate-900/45 lg:hidden" aria-hidden="true"></div>
    <aside id="drawer-mobile"
           class="fixed inset-y-0 left-0 z-50 hidden w-80 max-w-[85vw] flex-col bg-white shadow-xl lg:hidden">
        <div class="flex h-16 items-center justify-between border-b border-slate-100 px-5">
            <span class="text-base font-extrabold text-teal-800">Menu UrbanCare</span>
            <button type="button" id="tutup-drawer" aria-label="Tutup menu navigasi"
                    class="inline-flex h-11 w-11 items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                </svg>
            </button>
        </div>

        <nav class="flex-1 space-y-2 overflow-y-auto p-4" aria-label="Menu navigasi mobile">
            @if ($roleSaatIni === 'admin')
                @foreach ($grupAdmin as $namaGrup => $ruteGrup)
                    <?php
                        $itemGrup = array_values(array_filter(
                            $daftarMenu,
                            fn ($m) => in_array($m['route'], $ruteGrup, true) && \Illuminate\Support\Facades\Route::has($m['route'])
                        ));
                        $grupAktif = false;
                        foreach ($itemGrup as $ig) {
                            if (request()->routeIs($ig['route'], str_replace('.index', '.*', $ig['route']))) {
                                $grupAktif = true;
                                break;
                            }
                        }
                    ?>
                    @if ($itemGrup !== [])
                        <details class="group rounded-xl border border-slate-100" @if ($grupAktif) open @endif>
                            <summary class="flex min-h-[44px] cursor-pointer list-none items-center justify-between px-3.5 py-2 text-sm font-semibold text-slate-800 hover:bg-slate-50">
                                <span>{{ $namaGrup }}</span>
                                <svg class="h-4 w-4 text-slate-400 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                </svg>
                            </summary>
                            <div class="space-y-0.5 border-t border-slate-100 p-1.5">
                                @foreach ($itemGrup as $butir)
                                    <?php $aktifItem = request()->routeIs($butir['route'], str_replace('.index', '.*', $butir['route'])); ?>
                                    <a href="{{ route($butir['route']) }}"
                                       class="flex min-h-[40px] items-center justify-between rounded-lg px-3 py-2 text-sm {{ $aktifItem ? 'bg-teal-50 font-semibold text-teal-800' : 'text-slate-600 hover:bg-slate-50' }}">
                                        <span>{{ $butir['label'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </details>
                    @endif
                @endforeach
            @else
                <div class="space-y-1">
                    @foreach ($daftarMenu as $butir)
                        @if ($butir['route'] !== 'notifikasi.index' && \Illuminate\Support\Facades\Route::has($butir['route']))
                            <?php $aktifItem = request()->routeIs($butir['route'], str_replace('.index', '.*', $butir['route'])); ?>
                            <a href="{{ route($butir['route']) }}"
                               class="flex min-h-[44px] items-center justify-between rounded-xl px-3.5 py-2 text-sm {{ $aktifItem ? 'bg-teal-50 font-semibold text-teal-800' : 'text-slate-700 hover:bg-slate-50' }}">
                                <span>{{ $butir['label'] }}</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif
        </nav>

        <div class="border-t border-slate-100 bg-slate-50/70 p-4">
            <div class="mb-3 flex items-center gap-3">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-teal-700 text-xs font-bold text-white">{{ $inisial }}</span>
                <div class="min-w-0">
                    <div class="truncate text-sm font-semibold text-slate-900">{{ $pengguna?->name }}</div>
                    <div class="text-xs text-slate-500">{{ $labelRole }}</div>
                </div>
            </div>
            @if (\Illuminate\Support\Facades\Route::has('logout'))
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="min-h-[44px] w-full rounded-xl border border-rose-200 bg-white px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">
                        Keluar
                    </button>
                </form>
            @endif
        </div>
    </aside>

    {{-- Right Content Area --}}
    <div class="flex min-h-screen flex-col lg:pl-64">
        {{-- Slim Sticky Topbar --}}
        <header class="sticky top-0 z-20 flex h-16 items-center justify-between gap-4 border-b border-slate-200/70 bg-white/95 px-4 backdrop-blur-xs sm:px-6 lg:px-8">
            <div class="flex min-w-0 items-center gap-2.5">
                {{-- Mobile Hamburger (44x44px) --}}
                <button type="button" id="tombol-drawer" aria-label="Buka menu navigasi" aria-controls="drawer-mobile" aria-expanded="false"
                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 lg:hidden">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
                {{-- Mobile Brand --}}
                <a href="{{ \Illuminate\Support\Facades\Route::has($roleSaatIni.'.dashboard') ? route($roleSaatIni.'.dashboard') : url('/') }}"
                   class="flex shrink-0 items-center gap-2 lg:hidden">
                    <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-700 text-white shadow-xs">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m3-3H15m-1.5 3H15" />
                        </svg>
                    </span>
                    <span class="text-base font-extrabold tracking-tight text-slate-900">UrbanCare</span>
                </a>
                {{-- Desktop Page Context --}}
                <span class="hidden truncate text-sm font-semibold text-slate-500 lg:block">@yield('title')</span>
            </div>

            {{-- Right: Notification Bell --}}
            <div class="flex items-center gap-2">
                @if ($pengguna && \Illuminate\Support\Facades\Route::has('notifikasi.index'))
                    <a href="{{ route('notifikasi.index') }}"
                       aria-label="Notifikasi"
                       class="relative inline-flex h-10 w-10 items-center justify-center rounded-xl border transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 {{ $notifikasiAktif ? 'border-teal-300 bg-teal-50 text-teal-700' : 'border-slate-200/80 bg-white text-slate-600 hover:border-teal-300 hover:bg-teal-50 hover:text-teal-700' }}">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        @if ($belumDibacaHeader > 0)
                            <span class="absolute -top-1 -right-1 rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white">
                                {{ $belumDibacaHeader > 99 ? '99+' : $belumDibacaHeader }}
                            </span>
                        @endif
                    </a>
                @endif
            </div>
        </header>

        {{-- Main Workspace --}}
        <main class="w-full flex-1 px-4 py-6 pb-20 sm:px-6 lg:px-8 lg:py-8 lg:pb-12">
            @hasSection('hide_layout_alerts')
            @else
                @if (session('sukses'))
                    <div class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('sukses') }}</div>
                @endif
                @if (session('gagal'))
                    <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800">{{ session('gagal') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <ul class="list-inside list-disc space-y-0.5">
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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const btnBuka = document.getElementById('tombol-drawer');
            const btnTutup = document.getElementById('tutup-drawer');
            const drawer = document.getElementById('drawer-mobile');
            const backdrop = document.getElementById('backdrop-drawer');

            const toggleDrawer = (open) => {
                if (!btnBuka || !drawer || !backdrop) return;
                drawer.classList.toggle('hidden', !open);
                drawer.classList.toggle('flex', open);
                backdrop.classList.toggle('hidden', !open);
                document.body.classList.toggle('overflow-hidden', open);
                btnBuka.setAttribute('aria-expanded', String(open));
                if (!open) btnBuka.focus();
            };

            btnBuka?.addEventListener('click', () => toggleDrawer(btnBuka.getAttribute('aria-expanded') !== 'true'));
            btnTutup?.addEventListener('click', () => toggleDrawer(false));
            backdrop?.addEventListener('click', () => toggleDrawer(false));

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && btnBuka?.getAttribute('aria-expanded') === 'true') {
                    toggleDrawer(false);
                }
            });
        });
    </script>
</body>
</html>
