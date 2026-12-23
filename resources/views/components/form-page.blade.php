@props([
    'title',
    'subtitle' => null,
    'backUrl' => null,
    'backLabel' => 'Kembali',
])

<div class="w-full">
    <div class="mb-6">
        @if ($backUrl)
            <a href="{{ $backUrl }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal-700 hover:underline">
                &larr; {{ $backLabel }}
            </a>
        @endif
        <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-1 text-base text-slate-500">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="grid gap-6 xl:grid-cols-12">
        <div {{ $attributes->merge(['class' => 'min-w-0 rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)] sm:p-8 xl:col-span-8']) }}>
            {{ $slot }}
        </div>

        <aside class="min-w-0 xl:sticky xl:top-24 xl:col-span-4 xl:self-start">
            @isset($aside)
                {{ $aside }}
            @else
                <div class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    <h2 class="text-sm font-bold text-slate-900">Panduan Pengisian</h2>
                    <ul class="mt-3 space-y-2.5 border-t border-slate-100 pt-3 text-sm text-slate-600">
                        <li>Field bertanda <span class="font-semibold text-rose-600">*</span> wajib diisi sebelum menyimpan.</li>
                        <li>Pastikan penulisan nama dan data konsisten agar mudah dicari dan difilter.</li>
                        <li>Perubahan yang disimpan akan langsung berlaku pada layanan warga dan petugas.</li>
                    </ul>
                </div>
            @endisset
        </aside>
    </div>
</div>
