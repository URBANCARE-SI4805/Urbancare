@extends('layouts.warga')

@section('title', 'Chat Bantuan — ' . $percakapan->subjek)

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('warga.percakapan.index') }}" class="text-sm text-brand-700 hover:underline">&larr; Kembali ke Daftar Chat Bantuan</a>
            <h1 class="mt-1 text-2xl font-bold text-gray-900">{{ $percakapan->subjek }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-gray-600">
                <span class="rounded-full px-2.5 py-0.5 font-semibold {{ \App\Models\PercakapanBantuan::warnaStatus($percakapan->status) }}">
                    {{ $percakapan->status }}
                </span>
                <span>Dimulai {{ $percakapan->created_at?->format('d M Y H:i') ?? '-' }}</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="POST" action="{{ route('warga.percakapan.status', $percakapan) }}" class="flex items-center gap-2">
                @csrf
                @method('PATCH')
                <select name="status" aria-label="Status percakapan" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm focus:border-brand-600 focus:outline-none">
                    @foreach ($daftarStatus as $opsiStatus)
                        <option value="{{ $opsiStatus }}" @selected($percakapan->status === $opsiStatus)>{{ $opsiStatus }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100">
                    Perbarui Status
                </button>
            </form>

            <form method="POST" action="{{ route('warga.percakapan.destroy', $percakapan) }}"
                  onsubmit="return confirm('Hapus percakapan bantuan ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-red-200 bg-white px-3 py-1.5 text-sm font-medium text-red-600 hover:bg-red-50">
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <section class="mb-6 space-y-3 rounded-xl border border-gray-200 bg-white p-5">
        @forelse ($percakapan->pesan as $pesan)
            @php($dariAdmin = $pesan->dikirimOlehAdmin())
            <div class="flex {{ $dariAdmin ? 'justify-start' : 'justify-end' }}">
                <div class="max-w-xl rounded-xl border px-4 py-3 text-sm {{ $dariAdmin ? 'border-gray-200 bg-gray-50 text-gray-800' : 'border-brand-200 bg-brand-50 text-gray-900' }}">
                    <div class="mb-1 flex items-center justify-between gap-3 text-xs">
                        <span class="font-semibold {{ $dariAdmin ? 'text-indigo-700' : 'text-brand-800' }}">
                            {{ $pesan->pengirim?->name ?? 'Pengguna' }}
                            @if ($dariAdmin)
                                <span class="ml-1 rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-bold uppercase text-indigo-700">Admin</span>
                            @endif
                        </span>
                        <span class="text-gray-500">{{ $pesan->created_at?->format('d M Y H:i') ?? '-' }}</span>
                    </div>
                    <p class="whitespace-pre-line">{{ $pesan->isi_pesan }}</p>
                </div>
            </div>
        @empty
            <p class="py-6 text-center text-sm text-gray-500">Belum ada pesan dalam percakapan ini.</p>
        @endforelse
    </section>

    @if ($percakapan->bisaDibalas())
        <section class="rounded-xl border border-gray-200 bg-white p-5">
            <form method="POST" action="{{ route('warga.percakapan.balas', $percakapan) }}" class="space-y-3">
                @csrf
                <label for="isi_pesan" class="block text-sm font-medium text-gray-700">Tulis Balasan</label>
                <textarea
                    id="isi_pesan"
                    name="isi_pesan"
                    rows="3"
                    required
                    maxlength="2000"
                    placeholder="Ketik pesan lanjutan untuk admin..."
                    class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none"
                >{{ old('isi_pesan') }}</textarea>
                @error('isi_pesan')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @enderror
                <button type="submit" class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-800">
                    Kirim Balasan
                </button>
            </form>
        </section>
    @else
        <div class="rounded-xl border border-gray-200 bg-gray-50 p-4 text-sm text-gray-600">
            Percakapan ini berstatus <strong>{{ $percakapan->status }}</strong>. Ubah status kembali ke <strong>Terbuka</strong> bila ingin mengirim pesan lanjutan.
        </div>
    @endif
@endsection
