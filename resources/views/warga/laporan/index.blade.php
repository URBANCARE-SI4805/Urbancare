@extends('layouts.warga')

@section('title', 'Laporan Saya')

@section('content')
    @php($kataKunci = $cari ?? '')
    @php($sedangDisaring = $status !== '' || $kataKunci !== '')

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Laporan Saya</h1>
            <p class="mt-0.5 text-sm text-gray-600">Pantau status dan perkembangan penanganan laporan yang kamu kirim.</p>
        </div>
        <a href="{{ route('warga.laporan.create') }}" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">+ Buat Laporan</a>
    </div>

    <form method="GET" action="{{ route('warga.laporan.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input
            type="text"
            name="cari"
            value="{{ $kataKunci }}"
            placeholder="Cari no. tiket, judul, atau lokasi..."
            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none sm:w-72"
        >
        <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">Semua status</option>
            @foreach ($daftarStatus as $item)
                <option value="{{ $item->id_status }}" @selected($status === (string) $item->id_status)>{{ $item->nama_status }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">Filter</button>
        @if ($sedangDisaring)
            <a href="{{ route('warga.laporan.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Reset</a>
        @endif
    </form>

    @if ($daftarLaporan->isEmpty())
        <div class="rounded-lg border border-gray-200 bg-white p-10 text-center">
            @if ($sedangDisaring)
                <p class="text-gray-600">Tidak ada laporan yang cocok dengan filter atau pencarian tersebut.</p>
            @else
                <p class="mb-4 text-gray-600">Kamu belum membuat laporan.</p>
                <a href="{{ route('warga.laporan.create') }}" class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">Buat Laporan Pertama</a>
            @endif
        </div>
    @else
        <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th class="p-3">No. Tiket</th>
                        <th class="p-3">Judul</th>
                        <th class="p-3">Kategori</th>
                        <th class="p-3">Kelurahan</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Tanggal</th>
                        <th class="p-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($daftarLaporan as $laporan)
                        <tr>
                            <td class="p-3 font-mono text-xs text-gray-700">{{ $laporan->nomor_tiket }}</td>
                            <td class="p-3 font-medium text-gray-900">
                                @if (\Illuminate\Support\Facades\Route::has('warga.laporan.show'))
                                    <a href="{{ route('warga.laporan.show', $laporan) }}" class="hover:text-brand-700 hover:underline">
                                        {{ $laporan->judul }}
                                    </a>
                                @else
                                    {{ $laporan->judul }}
                                @endif
                                @if ($laporan->alamat_lokasi)
                                    <p class="mt-0.5 text-xs font-normal text-gray-500">{{ $laporan->alamat_lokasi }}</p>
                                @endif
                                @if ((int) $laporan->id_status === \App\Models\StatusLaporan::DITOLAK && $laporan->alasan_penolakan)
                                    <p class="mt-1 text-xs font-normal text-red-600">Alasan ditolak: {{ $laporan->alasan_penolakan }}</p>
                                @endif
                            </td>
                            <td class="p-3">{{ $laporan->kategori?->nama_kategori ?? '-' }}</td>
                            <td class="p-3">{{ $laporan->wilayah?->nama_wilayah ?? '-' }}</td>
                            <td class="p-3">
                                <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-medium {{ \App\Models\StatusLaporan::warna((int) $laporan->id_status) }}">
                                    {{ $laporan->status?->nama_status ?? '-' }}
                                </span>
                                @if (($laporan->progres_penanganan_count ?? 0) > 0)
                                    <p class="mt-1 text-xs text-gray-500">{{ $laporan->progres_penanganan_count }} pembaruan progres</p>
                                @endif
                            </td>
                            <td class="p-3 text-gray-600">{{ $laporan->created_at->format('d-m-Y') }}</td>
                            <td class="p-3">
                                <div class="flex items-center justify-center gap-3">
                                    @if (\Illuminate\Support\Facades\Route::has('warga.laporan.show'))
                                        <a href="{{ route('warga.laporan.show', $laporan) }}" class="font-medium text-brand-700 hover:underline">Detail</a>
                                    @endif
                                    @if ((int) $laporan->id_status === \App\Models\StatusLaporan::SELESAI && ! $laporan->ulasan && \Illuminate\Support\Facades\Route::has('warga.ulasan.create'))
                                        <a href="{{ route('warga.ulasan.create', $laporan) }}" class="whitespace-nowrap font-medium text-green-700 hover:underline">Beri Ulasan</a>
                                    @endif
                                    @if ($laporan->bisaDiubahWarga())
                                        @if (\Illuminate\Support\Facades\Route::has('warga.laporan.edit'))
                                            <a href="{{ route('warga.laporan.edit', $laporan) }}" class="text-gray-700 hover:underline">Ubah</a>
                                        @endif
                                        @if (\Illuminate\Support\Facades\Route::has('warga.laporan.destroy'))
                                            <form method="POST" action="{{ route('warga.laporan.destroy', $laporan) }}"
                                                  onsubmit="return confirm('Hapus laporan {{ $laporan->nomor_tiket }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $daftarLaporan->links() }}</div>
    @endif
@endsection
