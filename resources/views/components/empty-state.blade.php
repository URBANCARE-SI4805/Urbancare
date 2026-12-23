@props([
    'judul' => 'Belum ada data',
    'deskripsi' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-2xl border border-gray-200/80 bg-white px-6 py-12 text-center']) }}>
    <h3 class="text-base font-semibold text-gray-900">{{ $judul }}</h3>
    @if ($deskripsi)
        <p class="mt-1.5 max-w-md text-sm text-gray-500">{{ $deskripsi }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-5">
            {{ $slot }}
        </div>
    @endif
</div>
