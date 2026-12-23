@props([
    'mode' => 'warga',
    'unreadCount' => 0,
])

@php
    $isAdmin = $mode === 'admin';
    $isPetugas = $mode === 'petugas';

    $berandaRoute = $isAdmin ? 'admin.dashboard' : ($isPetugas ? 'petugas.dashboard' : 'beranda');
    $aktivitasRoute = $isAdmin ? 'admin.laporan.index' : ($isPetugas ? 'petugas.tugas.index' : 'warga.laporan.index');
    $aktivitasLabel = $isAdmin ? 'Laporan' : ($isPetugas ? 'Tugas' : 'Aktivitas');
    $fabRoute = $isAdmin ? 'admin.program.create' : ($isPetugas ? 'petugas.inspeksi.create' : 'warga.laporan.create');
    $fabLabel = $isAdmin ? 'Tambah' : ($isPetugas ? 'Inspeksi' : 'Lapor');
@endphp

<nav aria-label="Navigasi bawah"
     class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-xs lg:hidden">
    <div class="mx-auto grid h-16 max-w-lg grid-cols-5 items-center px-1">
        @if (\Illuminate\Support\Facades\Route::has($berandaRoute))
            <a href="{{ route($berandaRoute) }}"
               class="flex min-h-[44px] flex-col items-center justify-center gap-0.5 text-[11px] font-medium {{ request()->routeIs($berandaRoute) ? 'font-semibold text-teal-700' : 'text-slate-500 hover:text-teal-700' }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5.5v-6.5h-5V21H4a1 1 0 0 1-1-1v-9.5Z" />
                </svg>
                <span>Beranda</span>
            </a>
        @else
            <span></span>
        @endif

        @if (\Illuminate\Support\Facades\Route::has($aktivitasRoute))
            <a href="{{ route($aktivitasRoute) }}"
               class="flex min-h-[44px] flex-col items-center justify-center gap-0.5 text-[11px] font-medium {{ request()->routeIs(str_replace('.index', '.*', $aktivitasRoute)) ? 'font-semibold text-teal-700' : 'text-slate-500 hover:text-teal-700' }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 0 2 2h2a2 2 0 0 0 2-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2m-6 9h6m-6 4h4" />
                </svg>
                <span>{{ $aktivitasLabel }}</span>
            </a>
        @else
            <span></span>
        @endif

        <div class="flex flex-col items-center justify-center">
            @if (\Illuminate\Support\Facades\Route::has($fabRoute))
                <a href="{{ route($fabRoute) }}"
                   aria-label="{{ $fabLabel }}"
                   class="-mt-6 flex h-13 w-13 items-center justify-center rounded-full bg-teal-700 text-white shadow-[0_8px_20px_rgba(15,118,110,0.35)] ring-4 ring-white transition hover:bg-teal-800 active:scale-95">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </a>
                <span class="mt-0.5 text-[11px] font-semibold text-teal-700">{{ $fabLabel }}</span>
            @endif
        </div>

        @if (\Illuminate\Support\Facades\Route::has('notifikasi.index'))
            <a href="{{ route('notifikasi.index') }}"
               class="relative flex min-h-[44px] flex-col items-center justify-center gap-0.5 text-[11px] font-medium {{ request()->routeIs('notifikasi.*') ? 'font-semibold text-teal-700' : 'text-slate-500 hover:text-teal-700' }}">
                <span class="relative">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                    @if ($unreadCount > 0)
                        <span class="absolute -top-1 -right-2 rounded-full bg-rose-600 px-1 text-[10px] font-bold leading-4 text-white">
                            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                        </span>
                    @endif
                </span>
                <span>Notifikasi</span>
            </a>
        @else
            <span></span>
        @endif

        @if ($isAdmin || $isPetugas)
            <button type="button"
                    data-buka-sidebar
                    aria-label="Buka menu lainnya"
                    class="flex min-h-[44px] flex-col items-center justify-center gap-0.5 text-[11px] font-medium text-slate-500 hover:text-teal-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
                <span>Menu</span>
            </button>
        @else
            <a href="{{ auth()->check() ? route('warga.aspirasi.index') : route('login') }}"
               class="flex min-h-[44px] flex-col items-center justify-center gap-0.5 text-[11px] font-medium text-slate-500 hover:text-teal-700">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                </svg>
                <span>{{ auth()->check() ? 'Aspirasi' : 'Masuk' }}</span>
            </a>
        @endif
    </div>
</nav>
