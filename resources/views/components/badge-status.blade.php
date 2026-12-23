@props([
    'status' => '',
])

@php
    $normalized = strtolower(trim((string) $status));

    $styles = match ($normalized) {
        'menunggu verifikasi', 'menunggu' => [
            'bg' => 'bg-[#f1f5f9]',
            'text' => 'text-[#475569]',
            'dot' => 'bg-[#64748b]',
        ],
        'diverifikasi' => [
            'bg' => 'bg-[#eff6ff]',
            'text' => 'text-[#1d4ed8]',
            'dot' => 'bg-[#2563eb]',
        ],
        'ditugaskan' => [
            'bg' => 'bg-[#f5f3ff]',
            'text' => 'text-[#6d28d9]',
            'dot' => 'bg-[#7c3aed]',
        ],
        'diproses' => [
            'bg' => 'bg-[#fffbeb]',
            'text' => 'text-[#92400e]',
            'dot' => 'bg-[#d97706]',
        ],
        'selesai' => [
            'bg' => 'bg-[#f0fdf4]',
            'text' => 'text-[#166534]',
            'dot' => 'bg-[#16a34a]',
        ],
        'ditolak' => [
            'bg' => 'bg-[#fef2f2]',
            'text' => 'text-[#991b1b]',
            'dot' => 'bg-[#dc2626]',
        ],
        default => [
            'bg' => 'bg-gray-100',
            'text' => 'text-gray-700',
            'dot' => 'bg-gray-400',
        ],
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold '.$styles['bg'].' '.$styles['text']]) }}>
    <span class="h-1.5 w-1.5 shrink-0 rounded-full {{ $styles['dot'] }}" aria-hidden="true"></span>
    <span>{{ $slot->isNotEmpty() ? $slot : $status }}</span>
</span>
