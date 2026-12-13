@extends('layouts.app')

@section('title', 'Chat Bantuan Warga')

@section('content')
    @php($sedangDisaring = $cari !== '' || $status !== '')

    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">Chat Bantuan Warga</h1>
        <p class="mt-0.5 text-sm text-gray-600">Tanggapi pertanyaan warga, perbarui status percakapan, atau arsipkan percakapan yang telah selesai.</p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Total Percakapan</div>
            <div class="mt-2 text-2xl font-bold text-gray-900">{{ $ringkasan['total'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Terbuka</div>
            <div class="mt-2 text-2xl font-bold text-blue-700">{{ $ringkasan['terbuka'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Selesai</div>
            <div class="mt-2 text-2xl font-bold text-emerald-700">{{ $ringkasan['selesai'] }}</div>
        </div>
        <div class="rounded-lg border border-gray-200 bg-white p-4">
            <div class="text-xs font-medium text-gray-500">Diarsipkan</div>
            <div class="mt-2 text-2xl font-bold text-gray-700">{{ $ringkasan['diarsipkan'] }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.percakapan.index') }}" class="mb-4 flex flex-wrap items-center gap-2">
        <input
            type="text"
            name="cari"
            value="{{ $cari }}"
            placeholder="Cari subjek, nama warga, atau isi pesan..."
            class="w-full max-w-sm rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
        >

        <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">Semua status</option>
            @foreach ($daftarStatus as $opsiStatus)
                <option value="{{ $opsiStatus }}" @selected($status === $opsiStatus)>{{ $opsiStatus }}</option>
            @endforeach
        </select>

        <button type="submit" class="rounded-lg bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">Filter</button>
        @if ($sedangDisaring)
            <a href="{{ route('admin.percakapan.index') }}"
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
                    <th class="p-3">Subjek &amp; Pesan Terakhir</th>
                    <th class="p-3">Warga</th>
                    <th class="p-3">Pesan</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Pembaruan</th>
                    <th class="p-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($daftarPercakapan as $percakapan)
                    <tr>
                        <td class="p-3 text-gray-600">{{ $daftarPercakapan->firstItem() + $loop->index }}</td>
                        <td class="p-3">
                            <a href="{{ route('admin.percakapan.show', $percakapan) }}" class="font-medium text-gray-900 hover:text-brand-700 hover:underline">
                                {{ $percakapan->subjek }}
                            </a>
                            @if ($percakapan->pesanTerakhir)
                                <p class="mt-0.5 text-xs text-gray-500">
                                    {{ \Illuminate\Support\Str::limit($percakapan->pesanTerakhir->isi_pesan, 85) }}
                                </p>
                            @endif
                        </td>
                        <td class="p-3 font-medium text-gray-800">{{ $percakapan->warga?->name ?? '-' }}</td>
                        <td class="p-3 text-gray-600">{{ $percakapan->pesan_count }}</td>
                        <td class="p-3">
                            <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ \App\Models\PercakapanBantuan::warnaStatus($percakapan->status) }}">
                                {{ $percakapan->status }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap p-3 text-xs text-gray-600">
                            {{ ($percakapan->pesan_terakhir_pada ?? $percakapan->updated_at)?->format('d-m-Y H:i') ?? '-' }}
                        </td>
                        <td class="p-3">
                            <div class="flex items-center justify-center gap-3">
                                <a href="{{ route('admin.percakapan.show', $percakapan) }}" class="font-medium text-brand-700 hover:underline">Buka</a>
                                <form method="POST" action="{{ route('admin.percakapan.destroy', $percakapan) }}"
                                      onsubmit="return confirm('Hapus percakapan &quot;{{ addslashes($percakapan->subjek) }}&quot;?')">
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
                                Tidak ada percakapan bantuan yang cocok dengan filter atau pencarian tersebut.
                            @else
                                Belum ada percakapan bantuan dari warga.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $daftarPercakapan->links() }}</div>
@endsection
