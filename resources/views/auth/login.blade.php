@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h1 class="text-xl font-bold text-gray-900">Masuk ke UrbanCare</h1>
    <p class="mt-1 text-sm text-gray-500">Gunakan akun yang sudah terdaftar.</p>

    @if (session('sukses'))
        <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('sukses') }}</div>
    @endif

    <form id="form-login" method="POST" action="{{ route('login.proses') }}" class="mt-6 space-y-4">
        @csrf

        <x-input name="email" label="Email" type="email" required autofocus autocomplete="username" />

        <x-input name="password" label="Kata sandi" type="password" required autocomplete="current-password" />

        <label class="flex items-center gap-2 text-sm text-gray-700">
            <input type="checkbox" name="ingat" value="1" class="rounded border-gray-300 text-brand-700">
            Ingat saya
        </label>

        <x-button type="submit" class="w-full font-semibold">Masuk</x-button>
    </form>

    @if (!app()->isProduction())
        <div class="mt-6 border-t border-gray-200/80 pt-5">
            <p class="mb-2.5 text-center text-xs font-medium text-gray-500">Masuk cepat dengan akun demo</p>
            <div class="grid grid-cols-3 gap-2">
                <button type="button" data-demo-email="admin@urbancare.test" data-demo-password="password"
                        class="flex min-h-[40px] items-center justify-center rounded-xl border border-gray-200 bg-gray-50/70 px-2 py-2 text-xs font-semibold text-gray-700 transition hover:border-teal-300 hover:bg-teal-50 hover:text-teal-800">
                    Admin
                </button>

                <div class="relative" data-demo-group>
                    <button type="button" data-demo-toggle aria-expanded="false"
                            class="flex min-h-[40px] w-full items-center justify-center gap-1 rounded-xl border border-gray-200 bg-gray-50/70 px-2 py-2 text-xs font-semibold text-gray-700 transition hover:border-teal-300 hover:bg-teal-50 hover:text-teal-800">
                        <span>Petugas</span>
                        <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>
                    </button>
                    <div data-demo-menu class="hidden absolute left-1/2 z-20 mt-1.5 w-44 -translate-x-1/2 rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg">
                        <button type="button" data-demo-email="petugas@urbancare.test" data-demo-password="password"
                                class="flex w-full flex-col rounded-lg px-2.5 py-2 text-left transition hover:bg-teal-50">
                            <span class="text-xs font-semibold text-gray-900">Petugas 1</span>
                            <span class="text-[11px] text-gray-500">Andi Setiawan</span>
                        </button>
                        <button type="button" data-demo-email="petugas2@urbancare.test" data-demo-password="password"
                                class="flex w-full flex-col rounded-lg px-2.5 py-2 text-left transition hover:bg-teal-50">
                            <span class="text-xs font-semibold text-gray-900">Petugas 2</span>
                            <span class="text-[11px] text-gray-500">Rudi Hartono</span>
                        </button>
                    </div>
                </div>

                <div class="relative" data-demo-group>
                    <button type="button" data-demo-toggle aria-expanded="false"
                            class="flex min-h-[40px] w-full items-center justify-center gap-1 rounded-xl border border-gray-200 bg-gray-50/70 px-2 py-2 text-xs font-semibold text-gray-700 transition hover:border-teal-300 hover:bg-teal-50 hover:text-teal-800">
                        <span>Warga</span>
                        <svg class="h-3.5 w-3.5 text-gray-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>
                    </button>
                    <div data-demo-menu class="hidden absolute right-0 z-20 mt-1.5 w-44 rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg">
                        <button type="button" data-demo-email="warga@urbancare.test" data-demo-password="password"
                                class="flex w-full flex-col rounded-lg px-2.5 py-2 text-left transition hover:bg-teal-50">
                            <span class="text-xs font-semibold text-gray-900">Warga 1</span>
                            <span class="text-[11px] text-gray-500">Budi Santoso</span>
                        </button>
                        <button type="button" data-demo-email="warga2@urbancare.test" data-demo-password="password"
                                class="flex w-full flex-col rounded-lg px-2.5 py-2 text-left transition hover:bg-teal-50">
                            <span class="text-xs font-semibold text-gray-900">Warga 2</span>
                            <span class="text-[11px] text-gray-500">Sari Wulandari</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <script>
            (function () {
                var form = document.getElementById('form-login');
                if (!form) return;

                function closeAllMenus() {
                    document.querySelectorAll('[data-demo-menu]').forEach(function (m) { m.classList.add('hidden'); });
                    document.querySelectorAll('[data-demo-toggle]').forEach(function (t) { t.setAttribute('aria-expanded', 'false'); });
                }

                document.querySelectorAll('[data-demo-toggle]').forEach(function (toggle) {
                    toggle.addEventListener('click', function (e) {
                        e.stopPropagation();
                        var group = toggle.closest('[data-demo-group]');
                        var menu = group ? group.querySelector('[data-demo-menu]') : null;
                        if (!menu) return;
                        var isHidden = menu.classList.contains('hidden');
                        closeAllMenus();
                        if (isHidden) {
                            menu.classList.remove('hidden');
                            toggle.setAttribute('aria-expanded', 'true');
                        }
                    });
                });

                document.addEventListener('click', closeAllMenus);

                document.querySelectorAll('[data-demo-email]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var emailInput = form.querySelector('input[name="email"]');
                        var passInput = form.querySelector('input[name="password"]');
                        if (emailInput) emailInput.value = btn.dataset.demoEmail || '';
                        if (passInput) passInput.value = btn.dataset.demoPassword || '';
                        form.submit();
                    });
                });
            })();
        </script>
    @endif

    <p class="mt-6 text-center text-sm text-gray-600">
        Belum punya akun?
        <a href="{{ route('register') }}" class="font-medium text-brand-700 hover:underline">Daftar</a>
    </p>
@endsection
