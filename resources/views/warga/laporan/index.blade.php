@extends('layouts.warga')

@section('title', 'Laporan Saya')

@section('content')
    @php($kataKunci = $cari ?? '')
    @php($sedangDisaring = $status !== '' || $kataKunci !== '')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Laporan Saya</h1>
            <p class="mt-1 text-sm text-slate-500 sm:text-base">Pantau status dan perkembangan penanganan laporan yang kamu kirim.</p>
        </div>
        <x-button :href="route('warga.laporan.create')" variant="primary">+ Buat Laporan</x-button>
    </div>

    <form method="GET" action="{{ route('warga.laporan.index') }}"
          class="mb-5 flex flex-wrap items-center gap-3 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <input
            type="text"
            name="cari"
            value="{{ $kataKunci }}"
            placeholder="Cari no. tiket, judul, atau lokasi..."
            class="min-h-[44px] min-w-[220px] flex-1 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none"
        >
        <select name="status" class="min-h-[44px] rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm text-slate-700 focus:border-teal-600 focus:outline-none">
            <option value="">Semua status</option>
            @foreach ($daftarStatus as $item)
                <option value="{{ $item->id_status }}" @selected($status === (string) $item->id_status)>{{ $item->nama_status }}</option>
            @endforeach
        </select>
        <x-button type="submit" variant="primary">Filter</x-button>
        @if ($sedangDisaring)
            <x-button :href="route('warga.laporan.index')" variant="neutral">Reset</x-button>
        @endif
    </form>

    @if ($daftarLaporan->isEmpty())
        @if ($sedangDisaring)
            <x-empty-state judul="Tidak ada laporan" deskripsi="Tidak ada laporan yang cocok dengan filter atau pencarian tersebut." />
        @else
            <x-empty-state judul="Kamu belum membuat laporan.">
                <x-button :href="route('warga.laporan.create')" variant="primary">Buat Laporan Pertama</x-button>
            </x-empty-state>
        @endif
    @else
        {{-- Mobile: Stacked Cards (< md) --}}
        <div class="space-y-3 md:hidden">
            @foreach ($daftarLaporan as $laporan)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $laporan->nomor_tiket }}</span>
                        <x-badge-status :status="$laporan->status?->nama_status ?? '-'" />
                    </div>
                    <h2 class="mt-1.5 text-sm font-bold text-slate-900">
                        @if (\Illuminate\Support\Facades\Route::has('warga.laporan.show'))
                            <a href="{{ route('warga.laporan.show', $laporan) }}" class="hover:text-teal-700 hover:underline">{{ $laporan->judul }}</a>
                        @else
                            {{ $laporan->judul }}
                        @endif
                    </h2>
                    @if ($laporan->alamat_lokasi)
                        <p class="mt-0.5 text-xs text-slate-500">{{ $laporan->alamat_lokasi }}</p>
                    @endif
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $laporan->kategori?->nama_kategori ?? '–' }} &middot; {{ $laporan->wilayah?->nama_wilayah ?? '–' }} &middot; <span class="tabular-nums">{{ $laporan->created_at->format('d-m-Y') }}</span>
                    </p>
                    @if ((int) $laporan->id_status === \App\Models\StatusLaporan::DITOLAK && $laporan->alasan_penolakan)
                        <p class="mt-1.5 text-xs text-rose-600">Alasan ditolak: {{ $laporan->alasan_penolakan }}</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center justify-end gap-3 border-t border-slate-100 pt-3 text-xs font-semibold">
                        @if (\Illuminate\Support\Facades\Route::has('warga.laporan.show'))
                            <a href="{{ route('warga.laporan.show', $laporan) }}" class="text-teal-700 hover:underline">Detail</a>
                        @endif
                        @if ((int) $laporan->id_status === \App\Models\StatusLaporan::SELESAI && ! $laporan->ulasan && \Illuminate\Support\Facades\Route::has('warga.ulasan.create'))
                            <a href="{{ route('warga.ulasan.create', $laporan) }}" class="text-emerald-700 hover:underline">Beri Ulasan</a>
                        @endif
                        @if ($laporan->bisaDiubahWarga())
                            @if (\Illuminate\Support\Facades\Route::has('warga.laporan.edit'))
                                <a href="{{ route('warga.laporan.edit', $laporan) }}" class="text-slate-700 hover:underline">Ubah</a>
                            @endif
                            @if (\Illuminate\Support\Facades\Route::has('warga.laporan.destroy'))
                                <button type="button"
                                        data-modal-hapus="modal-hapus-laporan-warga"
                                        data-hapus-url="{{ route('warga.laporan.destroy', $laporan) }}"
                                        data-hapus-nama="laporan {{ $laporan->nomor_tiket }}"
                                        class="cursor-pointer text-rose-600 hover:underline">
                                    Hapus
                                </button>
                            @endif
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop: Table (>= md) --}}
        <div class="hidden md:block">
        <x-table :headers="['No', 'No. Tiket', 'Judul', 'Kategori', 'Kelurahan', 'Status', 'Tanggal', 'Aksi']">
                    @foreach ($daftarLaporan as $laporan)
                        <tr class="transition hover:bg-slate-50/70">
                            <td class="w-12 whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-slate-400">{{ $daftarLaporan->firstItem() + $loop->index }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold tabular-nums text-teal-700">{{ $laporan->nomor_tiket }}</td>
                            <td class="px-4 py-3.5 font-semibold text-slate-900">
                                @if (\Illuminate\Support\Facades\Route::has('warga.laporan.show'))
                                    <a href="{{ route('warga.laporan.show', $laporan) }}" class="hover:text-teal-700 hover:underline">
                                        {{ $laporan->judul }}
                                    </a>
                                @else
                                    {{ $laporan->judul }}
                                @endif
                                @if ($laporan->alamat_lokasi)
                                    <p class="mt-0.5 text-xs font-normal text-slate-500">{{ $laporan->alamat_lokasi }}</p>
                                @endif
                                @if ((int) $laporan->id_status === \App\Models\StatusLaporan::DITOLAK && $laporan->alasan_penolakan)
                                    <p class="mt-1 text-xs font-normal text-rose-600">Alasan ditolak: {{ $laporan->alasan_penolakan }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $laporan->kategori?->nama_kategori ?? '–' }}</td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $laporan->wilayah?->nama_wilayah ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <x-badge-status :status="$laporan->status?->nama_status ?? '-'" />
                                @if (($laporan->progres_penanganan_count ?? 0) > 0)
                                    <p class="mt-1 text-xs text-slate-500">{{ $laporan->progres_penanganan_count }} pembaruan progres</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs tabular-nums text-slate-500">{{ $laporan->created_at->format('d-m-Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-3 text-xs font-semibold">
                                    @if (\Illuminate\Support\Facades\Route::has('warga.laporan.show'))
                                        <a href="{{ route('warga.laporan.show', $laporan) }}" class="text-teal-700 hover:underline">Detail</a>
                                    @endif
                                    @if ((int) $laporan->id_status === \App\Models\StatusLaporan::SELESAI && ! $laporan->ulasan && \Illuminate\Support\Facades\Route::has('warga.ulasan.create'))
                                        <a href="{{ route('warga.ulasan.create', $laporan) }}" class="whitespace-nowrap text-emerald-700 hover:underline">Beri Ulasan</a>
                                    @endif
                                    @if ($laporan->bisaDiubahWarga())
                                        @if (\Illuminate\Support\Facades\Route::has('warga.laporan.edit'))
                                            <a href="{{ route('warga.laporan.edit', $laporan) }}" class="text-slate-700 hover:underline">Ubah</a>
                                        @endif
                                        @if (\Illuminate\Support\Facades\Route::has('warga.laporan.destroy'))
                                            <button type="button"
                                                    data-modal-hapus="modal-hapus-laporan-warga"
                                                    data-hapus-url="{{ route('warga.laporan.destroy', $laporan) }}"
                                                    data-hapus-nama="laporan {{ $laporan->nomor_tiket }}"
                                                    class="cursor-pointer text-rose-600 hover:underline">
                                                Hapus
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
        </x-table>
        </div>

        <x-pagination :paginator="$daftarLaporan" />
    @endif

    <x-modal-hapus id="modal-hapus-laporan-warga" judul="Hapus Laporan" />
@endsection
