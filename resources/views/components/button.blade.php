@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-1.5 rounded-xl font-semibold transition active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:cursor-not-allowed disabled:opacity-50';

    $variants = [
        'primary' => 'bg-teal-700 text-white shadow-xs hover:bg-teal-800',
        'action' => 'bg-teal-700 text-white shadow-xs hover:bg-teal-800',
        'dark' => 'bg-slate-900 text-white shadow-xs hover:bg-slate-800',
        'outline' => 'border border-teal-700 bg-white text-teal-700 hover:bg-teal-50',
        'neutral' => 'border border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50',
        'danger' => 'bg-rose-600 text-white shadow-xs hover:bg-rose-700',
        'ghost' => 'text-slate-700 hover:bg-slate-100',
    ];

    $sizes = [
        'sm' => 'min-h-[40px] px-4 py-2 text-sm',
        'md' => 'min-h-[44px] px-5 py-2.5 text-[15px]',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
