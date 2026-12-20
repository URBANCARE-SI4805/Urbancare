@props(['laporan', 'ukuran' => 'kecil'])

{{-- Tombol menuju form "Selesaikan Penanganan" pada detail tugas; hanya tampil untuk tugas aktif milik petugas login --}}
@php
    $tampil = $laporan
        && \Illuminate\Support\Facades\Route::has('petugas.tugas.show')
        && (int) $laporan->id_petugas === (int) auth()->id()
        && in_array((int) $laporan->id_status, [
            \App\Models\StatusLaporan::DITUGASKAN,
            \App\Models\StatusLaporan::DIPROSES,
        ], true);
    $kelasUkuran = $ukuran === 'besar' ? 'px-4 py-2 text-sm' : 'px-3 py-1.5 text-xs';
@endphp

@if ($tampil)
    <a href="{{ route('petugas.tugas.show', $laporan) }}#selesaikan"
       {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap rounded-lg bg-green-600 font-semibold text-white transition-colors hover:bg-green-700 {$kelasUkuran}"]) }}>
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
        </svg>
        Selesaikan Penanganan
    </a>
@endif
