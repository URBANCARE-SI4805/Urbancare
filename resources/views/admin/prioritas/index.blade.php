@extends('layouts.app')

@section('title', 'Prioritas')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Prioritas</h1>
            <p class="mt-0.5 text-base text-slate-500">Kelola tingkat prioritas dan kriteria penentuan urgensi penanganan laporan.</p>
        </div>
        <x-button :href="route('admin.prioritas.create')">+ Tambah Prioritas</x-button>
    </div>

    <form method="GET" action="{{ route('admin.prioritas.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari nama prioritas</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Cari nama prioritas..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>
        <x-button type="submit" size="sm">Cari</x-button>
        @if ($cari !== '')
            <x-button :href="route('admin.prioritas.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    @if ($daftarPrioritas->isEmpty())
        <x-empty-state judul="Belum ada prioritas." deskripsi="{{ $cari !== '' ? 'Tidak ada prioritas yang cocok dengan pencarian tersebut.' : 'Tambahkan tingkat prioritas pertama untuk klasifikasi laporan.' }}">
            @if ($cari !== '')
                <x-button :href="route('admin.prioritas.index')" variant="neutral" size="sm">Reset</x-button>
            @else
                <x-button :href="route('admin.prioritas.create')">+ Tambah Prioritas</x-button>
            @endif
        </x-empty-state>
    @else
        {{-- Mobile Stacked Cards --}}
        <div class="space-y-3 md:hidden">
            @foreach ($daftarPrioritas as $prioritas)
                <article class="rounded-2xl border border-gray-200/80 bg-white p-4">
                    <h3 class="text-sm font-bold text-slate-900">{{ $prioritas->nama_prioritas }}</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($prioritas->kriteria, 100) ?: '–' }}</p>
                    <div class="mt-3 flex items-center justify-end gap-4 border-t border-slate-100 pt-2.5 text-xs font-semibold">
                        <a href="{{ route('admin.prioritas.edit', $prioritas) }}" class="text-teal-700">Ubah</a>
                        <button type="button"
                                data-modal-hapus="modal-hapus-prioritas"
                                data-hapus-url="{{ route('admin.prioritas.destroy', $prioritas) }}"
                                data-hapus-nama="{{ $prioritas->nama_prioritas }}"
                                class="text-rose-600">Hapus</button>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Desktop Table --}}
        <div class="hidden md:block">
            <x-table :headers="['No', 'Nama Prioritas', 'Kriteria', 'Aksi']">
                @foreach ($daftarPrioritas as $prioritas)
                    <tr class="transition hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-slate-400 tabular-nums">{{ $daftarPrioritas->firstItem() + $loop->index }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $prioritas->nama_prioritas }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($prioritas->kriteria, 80) ?: '–' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4 text-xs font-semibold">
                                <a href="{{ route('admin.prioritas.edit', $prioritas) }}" class="text-teal-700 hover:underline">Ubah</a>
                                <button type="button"
                                        data-modal-hapus="modal-hapus-prioritas"
                                        data-hapus-url="{{ route('admin.prioritas.destroy', $prioritas) }}"
                                        data-hapus-nama="{{ $prioritas->nama_prioritas }}"
                                        class="text-rose-600 hover:underline">Hapus</button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-table>
        </div>

        <x-pagination :paginator="$daftarPrioritas" />
    @endif

    <x-modal-hapus id="modal-hapus-prioritas" judul="Hapus Prioritas" />
@endsection
