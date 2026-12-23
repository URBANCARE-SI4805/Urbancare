@props(['item', 'varian' => 'sidebar'])

@php
    $ada = \Illuminate\Support\Facades\Route::has($item['route']);
    $pola = [$item['route'], str_replace('.index', '.*', $item['route'])];
    $aktif = $ada
        && request()->routeIs(...$pola)
        && ! ($item['route'] === 'warga.laporan.index' && request()->routeIs('warga.laporan.create'));

    $jumlahBelumDibaca = ($ada && $item['route'] === 'notifikasi.index' && auth()->check())
        ? auth()->user()->notifikasiBelumDibaca()->count()
        : 0;
@endphp

@if ($varian === 'sidebar')
    @if ($ada)
        <a href="{{ route($item['route']) }}"
           @if ($aktif) aria-current="page" @endif
           class="flex items-center justify-between rounded-xl px-3.5 py-2.5 text-sm transition {{ $aktif ? 'bg-white font-bold text-teal-900 shadow-xs' : 'font-medium text-teal-100/85 hover:bg-teal-800/75 hover:text-white' }}">
            <span class="flex items-center gap-2.5">
                <span class="h-1.5 w-1.5 rounded-full {{ $aktif ? 'bg-teal-700' : 'bg-teal-500/60' }}" aria-hidden="true"></span>
                <span>{{ $item['label'] }}</span>
            </span>
            @if ($jumlahBelumDibaca > 0)
                <span class="rounded-full bg-rose-500 px-1.5 py-0.5 text-[11px] font-bold leading-none text-white">
                    {{ $jumlahBelumDibaca > 99 ? '99+' : $jumlahBelumDibaca }}
                </span>
            @endif
        </a>
    @else
        <span class="flex cursor-not-allowed items-center justify-between rounded-xl px-3.5 py-2.5 text-sm text-teal-400/60" title="Fitur ini belum tersedia">
            <span>{{ $item['label'] }}</span>
            <span class="rounded bg-teal-800 px-1.5 py-0.5 text-[10px] font-medium uppercase text-teal-200">Segera</span>
        </span>
    @endif
@else
    @if ($ada)
        <a href="{{ route($item['route']) }}"
           @if ($aktif) aria-current="page" @endif
           class="inline-flex min-h-[40px] shrink-0 items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-2 text-[15px] transition {{ $aktif ? 'bg-teal-700 font-semibold text-white' : 'font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
            <span>{{ $item['label'] }}</span>
            @if ($jumlahBelumDibaca > 0)
                <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold leading-none {{ $aktif ? 'bg-white text-teal-800' : 'bg-rose-600 text-white' }}">
                    {{ $jumlahBelumDibaca > 99 ? '99+' : $jumlahBelumDibaca }}
                </span>
            @endif
        </a>
    @else
        <span class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-full px-3.5 py-2 text-sm text-slate-400">
            {{ $item['label'] }}
        </span>
    @endif
@endif
