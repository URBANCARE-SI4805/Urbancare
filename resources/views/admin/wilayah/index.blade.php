@extends('layouts.app')

@section('title', 'Wilayah')

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Wilayah</h1>
            <p class="mt-0.5 text-base text-slate-500">Kelola daftar kecamatan dan kelurahan di wilayah layanan kota.</p>
        </div>
        <x-button :href="route('admin.wilayah.create')">+ Tambah Kecamatan</x-button>
    </div>

    <form method="GET" action="{{ route('admin.wilayah.index') }}"
          class="mb-5 flex flex-wrap items-center gap-2.5 rounded-2xl border border-gray-200/80 bg-white p-4 shadow-[0_1px_2px_rgba(0,0,0,0.04)]">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="sr-only">Cari kecamatan atau kelurahan</label>
            <input id="cari" type="text" name="cari" value="{{ $cari }}" placeholder="Cari kecamatan atau kelurahan..."
                   class="min-h-[42px] w-full rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:bg-white focus:outline-none">
        </div>
        <x-button type="submit" size="sm">Cari</x-button>
        @if ($cari !== '')
            <x-button :href="route('admin.wilayah.index')" variant="neutral" size="sm">Reset</x-button>
        @endif
    </form>

    <div class="space-y-3">
        @forelse ($daftarKecamatan as $kecamatan)
            <details class="group overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-[0_1px_2px_rgba(0,0,0,0.04)]" @if ($cari !== '') open @endif>
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-4 transition hover:bg-slate-50/70">
                    <span class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-open:rotate-90" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M8.22 5.22a.75.75 0 0 1 1.06 0l4.25 4.25a.75.75 0 0 1 0 1.06l-4.25 4.25a.75.75 0 0 1-1.06-1.06L11.94 10 8.22 6.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                        </svg>
                        <span class="font-semibold text-slate-900">{{ $kecamatan->nama_wilayah }}</span>
                        <span class="rounded-full bg-teal-50 px-2.5 py-0.5 text-xs font-semibold tabular-nums text-teal-800">{{ $kecamatan->kelurahan_count }} kelurahan</span>
                    </span>
                    <span class="flex items-center gap-4 text-sm font-medium">
                        <a href="{{ route('admin.wilayah.create', ['induk' => $kecamatan->id_wilayah]) }}" class="text-teal-700 hover:underline">Tambah Kelurahan</a>
                        <a href="{{ route('admin.wilayah.edit', $kecamatan) }}" class="text-slate-600 hover:text-teal-700 hover:underline">Ubah</a>
                        <button type="button"
                                data-modal-hapus="modal-hapus-wilayah"
                                data-hapus-url="{{ route('admin.wilayah.destroy', $kecamatan) }}"
                                data-hapus-nama="kecamatan {{ $kecamatan->nama_wilayah }}"
                                class="text-rose-600 hover:underline">Hapus</button>
                    </span>
                </summary>

                <ul class="divide-y divide-slate-100 border-t border-slate-100 bg-slate-50/40">
                    @forelse ($kecamatan->kelurahan as $kelurahan)
                        <li class="flex items-center justify-between gap-3 px-6 py-3 text-sm">
                            <span class="font-medium text-slate-700">{{ $kelurahan->nama_wilayah }}</span>
                            <span class="flex items-center gap-4 text-xs font-semibold">
                                <a href="{{ route('admin.wilayah.edit', $kelurahan) }}" class="text-teal-700 hover:underline">Ubah</a>
                                <button type="button"
                                        data-modal-hapus="modal-hapus-wilayah"
                                        data-hapus-url="{{ route('admin.wilayah.destroy', $kelurahan) }}"
                                        data-hapus-nama="kelurahan {{ $kelurahan->nama_wilayah }}"
                                        class="text-rose-600 hover:underline">Hapus</button>
                            </span>
                        </li>
                    @empty
                        <li class="px-6 py-3 text-sm text-slate-500">Belum ada kelurahan.</li>
                    @endforelse
                </ul>
            </details>
        @empty
            <x-empty-state judul="Belum ada data wilayah." deskripsi="Tambahkan kecamatan pertama untuk mulai mengelola wilayah kota.">
                <x-button :href="route('admin.wilayah.create')">+ Tambah Kecamatan</x-button>
            </x-empty-state>
        @endforelse
    </div>

    <x-modal-hapus id="modal-hapus-wilayah" judul="Hapus Wilayah" />
@endsection
