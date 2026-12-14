@props(['item', 'varian' => 'sidebar'])

@php
    $ada = \Illuminate\Support\Facades\Route::has($item['route']);
    $pola = [$item['route'], str_replace('.index', '.*', $item['route'])];
    $aktif = $ada && request()->routeIs(...$pola);

    $jumlahBelumDibaca = ($ada && $item['route'] === 'notifikasi.index' && auth()->check())
        ? auth()->user()->notifikasiBelumDibaca()->count()
        : 0;

    $dasar = $varian === 'sidebar'
        ? 'flex items-center justify-between rounded-lg px-3 py-2 text-sm'
        : 'inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm';
@endphp

@if ($ada)
    <a href="{{ route($item['route']) }}"
       @if ($aktif) aria-current="page" @endif
       class="{{ $dasar }} {{ $aktif ? 'bg-brand-600 font-semibold text-white' : 'text-gray-700 hover:bg-brand-50' }}">
        <span>{{ $item['label'] }}</span>
        @if ($jumlahBelumDibaca > 0)
            <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none {{ $aktif ? 'bg-white text-brand-700' : 'bg-red-600 text-white' }}">
                {{ $jumlahBelumDibaca > 99 ? '99+' : $jumlahBelumDibaca }}
            </span>
        @endif
    </a>
@else
    <span class="{{ $dasar }} cursor-not-allowed text-gray-400" title="Fitur ini belum tersedia">
        {{ $item['label'] }}
        <span class="ml-1 rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wide text-gray-500">Segera</span>
    </span>
@endif
