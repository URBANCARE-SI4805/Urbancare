@extends('layouts.app')

@section('title', 'Detail Aspirasi & Saran Warga')

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.aspirasi.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Daftar Aspirasi</a>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $aspirasi->judul }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">{{ $aspirasi->jenis }}</span>
                <span class="rounded-full px-3 py-0.5 text-xs font-semibold {{ \App\Models\AspirasiSaran::warnaStatus($aspirasi->status) }}">
                    {{ $aspirasi->status }}
                </span>
                <span class="text-xs text-gray-500">Dikirim pada {{ $aspirasi->created_at?->format('d M Y H:i') ?? '-' }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('admin.aspirasi.destroy', $aspirasi) }}"
              onsubmit="return confirm('Hapus aspirasi &quot;{{ addslashes($aspirasi->judul) }}&quot;?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-lg border border-red-300 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-100">
                Hapus Aspirasi
            </button>
        </form>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Kolom kiri: isi aspirasi & form tanggapan --}}
        <div class="space-y-6 lg:col-span-2">
            <section class="rounded-lg border border-gray-200 bg-white p-5 text-sm">
                <h2 class="text-base font-semibold text-gray-900">Isi Aspirasi / Saran</h2>

                <dl class="mt-3 grid gap-4 border-b border-gray-100 pb-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-gray-500">Jenis Masukan</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">{{ $aspirasi->jenis }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Wilayah</dt>
                        <dd class="mt-0.5 font-medium text-gray-900">
                            {{ $aspirasi->wilayah?->nama_wilayah ?? 'Umum / Seluruh Kota' }}
                            @if ($aspirasi->wilayah?->induk)
                                ({{ $aspirasi->wilayah->induk->nama_wilayah }})
                            @endif
                        </dd>
                    </div>
                </dl>

                <p class="mt-4 whitespace-pre-line text-gray-900">{{ $aspirasi->isi }}</p>
            </section>

            {{-- Form tanggapan resmi & pembaruan status --}}
            <form method="POST" action="{{ route('admin.aspirasi.update', $aspirasi) }}"
                  class="space-y-4 rounded-lg border border-gray-200 bg-white p-5">
                @csrf
                @method('PUT')

                <div>
                    <h2 class="text-base font-semibold text-gray-900">Tanggapan Resmi &amp; Pembaruan Status</h2>
                    @if ($aspirasi->ditanggapi_pada)
                        <p class="mt-1 text-xs text-gray-500">
                            Terakhir ditanggapi oleh <strong>{{ $aspirasi->adminPenanggap?->name ?? 'Admin' }}</strong>
                            pada {{ $aspirasi->ditanggapi_pada->format('d M Y H:i') }}.
                        </p>
                    @endif
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Status Aspirasi <span class="text-red-600">*</span></label>
                    <select
                        id="status"
                        name="status"
                        required
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none sm:max-w-xs"
                    >
                        @foreach ($daftarStatus as $opsiStatus)
                            <option value="{{ $opsiStatus }}" @selected(old('status', $aspirasi->status) === $opsiStatus)>
                                {{ $opsiStatus }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="tanggapan_admin" class="block text-sm font-medium text-gray-700">Tanggapan Resmi Admin <span class="text-red-600">*</span></label>
                    <textarea
                        id="tanggapan_admin"
                        name="tanggapan_admin"
                        rows="5"
                        minlength="5"
                        maxlength="3000"
                        required
                        placeholder="Tuliskan tanggapan resmi atau tindak lanjut atas aspirasi warga..."
                        class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                    >{{ old('tanggapan_admin', $aspirasi->tanggapan_admin) }}</textarea>
                    @error('tanggapan_admin')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                        Simpan Tanggapan &amp; Status
                    </button>
                    <a href="{{ route('admin.aspirasi.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        Kembali
                    </a>
                </div>
            </form>
        </div>

        {{-- Kolom kanan: profil pengirim --}}
        <aside class="space-y-4">
            <div class="rounded-lg border border-gray-200 bg-white p-5 text-sm">
                <h2 class="text-base font-semibold text-gray-900">Profil Pengirim</h2>
                <dl class="mt-3 space-y-3">
                    <div>
                        <dt class="text-gray-500">Nama Warga</dt>
                        <dd class="font-medium text-gray-900">{{ $aspirasi->warga?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Email</dt>
                        <dd class="font-medium text-gray-900">{{ $aspirasi->warga?->email ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Nomor HP</dt>
                        <dd class="font-medium text-gray-900">{{ $aspirasi->warga?->no_hp ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Ditanggapi Oleh</dt>
                        <dd class="font-medium text-gray-900">{{ $aspirasi->adminPenanggap?->name ?? 'Belum ditanggapi' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500">Waktu Tanggapan</dt>
                        <dd class="font-medium text-gray-900">{{ $aspirasi->ditanggapi_pada?->format('d M Y H:i') ?? '-' }}</dd>
                    </div>
                </dl>
            </div>
        </aside>
    </div>
@endsection
