@props([
    'status' => '',
])

@php
    $normalized = strtolower(trim((string) $status));

    $styles = match ($normalized) {
        'berjalan', 'selesai', 'tayang' => [
            'bg' => 'bg-emerald-50',
            'text' => 'text-emerald-800',
            'dot' => 'bg-emerald-600',
        ],
        'menunggu verifikasi', 'menunggu', 'draf' => [
            'bg' => 'bg-slate-100',
            'text' => 'text-slate-700',
            'dot' => 'bg-slate-500',
        ],
        'terjadwal', 'diproses' => [
            'bg' => 'bg-amber-50',
            'text' => 'text-amber-800',
            'dot' => 'bg-amber-500',
        ],
        'ditunda', 'ditolak', 'dibatalkan' => [
            'bg' => 'bg-rose-50',
            'text' => 'text-rose-800',
            'dot' => 'bg-rose-600',
        ],
        'diverifikasi', 'terbuka', 'ditinjau' => [
            'bg' => 'bg-blue-50',
            'text' => 'text-blue-700',
            'dot' => 'bg-blue-600',
        ],
        'ditugaskan' => [
            'bg' => 'bg-violet-50',
            'text' => 'text-violet-700',
            'dot' => 'bg-violet-600',
        ],
        default => [
            'bg' => 'bg-slate-100',
            'text' => 'text-slate-700',
            'dot' => 'bg-slate-500',
        ],
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-semibold '.$styles['bg'].' '.$styles['text']]) }}>
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $styles['dot'] }}" aria-hidden="true"></span>
    <span>{{ $slot->isNotEmpty() ? $slot : $status }}</span>
</span>
