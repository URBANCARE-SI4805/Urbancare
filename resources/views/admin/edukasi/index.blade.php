@extends('layouts.app')

@section('title', 'Konten Edukasi Kota')

@section('content')
    @php($sedangDisaring = $cari !== '' || $kategori !== '' || $status !== '')

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Konten Edukasi Kota</h1>
            <p class="mt-0.5 text-sm text-gray-600">Kelola artikel dan panduan edukasi pemeliharaan fasilitas kota untuk warga.</p>
        </div>
        <a href="{{ route('admin.edukasi.create') }}"
           class="rounded-lg bg-brand-600 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-700">
            + Tambah Konten
        </a>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Total Konten</div>
            <div class="mt-2 text-2xl font-bold text-gray-900">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Tayang (Publik)</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $ringkasan['tayang'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Draf</div>
            <div class="mt-2 text-2xl font-bold text-gray-700">{{ $ringkasan['draf'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.edukasi.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari judul, ringkasan, atau isi..."
            class="w-full max-w-xs rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >

        <select name="kategori" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">Semua kategori</option>
            @foreach ($daftarKategori as $opsiKategori)
                <option value="{{ $opsiKategori }}" @selected($kategori === $opsiKategori)>{{ $opsiKategori }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">Semua status</option>
            <option value="tayang" @selected($status === 'tayang')>Tayang</option>
            <option value="draf" @selected($status === 'draf')>Draf</option>
        </select>

        <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">Filter</button>
        @if ($sedangDisaring)
            <a href="{{ route('admin.edukasi.index') }}"
               class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                Reset
            </a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-lg border border-gray-200 bg-white">
        <table class="w-full text-left text-sm">
            <thead class="bg-gray-100 text-gray-700">
                <tr>
                    <th class="p-3">No</th>
                    <th class="p-3">Judul &amp; Ringkasan</th>
                    <th class="p-3">Kategori</th>
                    <th class="p-3">Penulis</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Tanggal</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarEdukasi as $edukasi)
                    <tr>
                        <td class="p-3 text-gray-600">{{ $daftarEdukasi->firstItem() + $loop->index }}</td>
                        <td class="p-3">
                            <a href="{{ route('admin.edukasi.show', $edukasi) }}" class="font-medium text-gray-900 hover:text-brand-700 hover:underline">
                                {{ $edukasi->judul }}
                            </a>
                            <p class="mt-0.5 text-xs text-gray-500">
                                {{ \Illuminate\Support\Str::limit($edukasi->ringkasan ?: $edukasi->isi, 90) }}
                            </p>
                        </td>
                        <td class="p-3 text-gray-700">{{ $edukasi->kategori }}</td>
                        <td class="p-3 text-gray-700">{{ $edukasi->penulis?->name ?? '-' }}</td>
                        <td class="p-3">
                            <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\KontenEdukasi::warnaStatus($edukasi->is_terbit) }}">
                                {{ $edukasi->labelStatus() }}
                            </span>
                        </td>
                        <td class="p-3 text-xs text-gray-600">
                            {{ ($edukasi->diterbitkan_pada ?? $edukasi->created_at)?->format('d-m-Y') ?? '-' }}
                        </td>
                        <td class="p-3">
                            <div class="flex items-center justify-center gap-3">
                                <a href="{{ route('admin.edukasi.show', $edukasi) }}" class="text-gray-700 hover:underline">Detail</a>
                                <a href="{{ route('admin.edukasi.edit', $edukasi) }}" class="text-brand-700 hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('admin.edukasi.destroy', $edukasi) }}"
                                      onsubmit="return confirm('Hapus konten edukasi &quot;{{ addslashes($edukasi->judul) }}&quot;?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-gray-500">
                            @if ($sedangDisaring)
                                Tidak ada konten edukasi yang cocok dengan filter atau pencarian tersebut.
                            @else
                                Belum ada konten edukasi kota yang ditambahkan.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftarEdukasi->links() }}</div>
@endsection
