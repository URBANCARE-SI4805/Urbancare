@props([
    'label',
    'value',
    'sublabel' => null,
    'accent' => false,
])

<div {{ $attributes->merge(['class' => 'flex items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-[0_1px_2px_rgba(15,23,42,0.04)]']) }}>
    <div class="min-w-0">
        <div class="text-xs font-medium text-slate-500">{{ $label }}</div>
        <div class="mt-1.5 text-3xl font-bold tracking-tight tabular-nums {{ $accent ? 'text-teal-700' : 'text-slate-900' }}">{{ $value }}</div>
        @if ($sublabel)
            <div class="mt-1 text-xs text-slate-400">{{ $sublabel }}</div>
        @endif
    </div>
    @if (isset($icon))
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-teal-50 text-teal-700">
            {{ $icon }}
        </div>
    @endif
</div>
