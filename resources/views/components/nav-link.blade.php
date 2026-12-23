@props([
    'href',
    'active' => false,
    'badge' => 0,
])

<a href="{{ $href }}"
   @if ($active) aria-current="page" @endif
   {{ $attributes->merge([
       'class' => 'flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition '.($active ? 'bg-brand-700 font-semibold text-white shadow-2xs' : 'font-medium text-slate-700 hover:bg-teal-50 hover:text-brand-700'),
   ]) }}>
    <span class="flex items-center gap-2.5">
        @isset($icon)
            <span class="shrink-0">{{ $icon }}</span>
        @endisset
        <span>{{ $slot }}</span>
    </span>
    @if ($badge > 0)
        <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none {{ $active ? 'bg-white text-brand-700' : 'bg-red-600 text-white' }}">
            {{ $badge > 99 ? '99+' : $badge }}
        </span>
    @endif
</a>
