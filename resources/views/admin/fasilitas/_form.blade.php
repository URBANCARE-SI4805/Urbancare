@php
    $idKecamatan = (string) old('id_kecamatan', $fasilitas->wilayah?->id_induk);
    $idKelurahan = (string) old('id_wilayah', $fasilitas->id_wilayah);
    $jenisTerpilih = old('jenis', $fasilitas->jenis);
@endphp

<div class="space-y-4">
    <div>
        <label for="nama_fasilitas" class="block text-sm font-medium text-gray-700">Nama Fasilitas</label>
        <input type="text" id="nama_fasilitas" name="nama_fasilitas" maxlength="100" required
               value="{{ old('nama_fasilitas', $fasilitas->nama_fasilitas) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
    </div>

    <div>
        <label for="jenis" class="block text-sm font-medium text-gray-700">Jenis</label>
        <select id="jenis" name="jenis" required
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">— Pilih jenis —</option>
            @foreach ($daftarJenis as $namaJenis)
                <option value="{{ $namaJenis }}" @selected($jenisTerpilih === $namaJenis)>{{ $namaJenis }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="id_kecamatan" class="block text-sm font-medium text-gray-700">Kecamatan</label>
        <select id="id_kecamatan" name="id_kecamatan"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">— Pilih kecamatan —</option>
            @foreach ($daftarKecamatan as $kecamatan)
                <option value="{{ $kecamatan->id_wilayah }}" @selected($idKecamatan === (string) $kecamatan->id_wilayah)>{{ $kecamatan->nama_wilayah }}</option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="id_wilayah" class="block text-sm font-medium text-gray-700">Kelurahan</label>
        <select id="id_wilayah" name="id_wilayah" required data-terpilih="{{ $idKelurahan }}"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
            <option value="">— Pilih kecamatan dulu —</option>
        </select>
    </div>

    <div>
        <label for="alamat" class="block text-sm font-medium text-gray-700">Alamat</label>
        <input type="text" id="alamat" name="alamat" maxlength="255" required
               value="{{ old('alamat', $fasilitas->alamat) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none">
    </div>

    <div class="flex gap-2">
        <button type="submit" class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800">Simpan</button>
        <a href="{{ route('admin.fasilitas.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Batal</a>
    </div>
</div>

<script>
    (function () {
        var kecamatan = document.getElementById('id_kecamatan');
        var kelurahan = document.getElementById('id_wilayah');
        var urlKelurahan = @json(route('wilayah.kelurahan', ['kecamatan' => '__ID__']));
        var terpilih = kelurahan.dataset.terpilih;
        var permintaan = 0;

        function isiPilihan(teks, daftar) {
            kelurahan.innerHTML = '';
            var kosong = document.createElement('option');
            kosong.value = '';
            kosong.textContent = teks;
            kelurahan.appendChild(kosong);

            daftar.forEach(function (item) {
                var opsi = document.createElement('option');
                opsi.value = item.id_wilayah;
                opsi.textContent = item.nama_wilayah;
                if (String(item.id_wilayah) === String(terpilih)) {
                    opsi.selected = true;
                }
                kelurahan.appendChild(opsi);
            });
        }

        function muatKelurahan() {
            var id = kecamatan.value;
            var nomor = ++permintaan;

            if (!id) {
                isiPilihan('— Pilih kecamatan dulu —', []);
                kelurahan.disabled = true;
                return;
            }

            kelurahan.disabled = true;
            isiPilihan('Memuat...', []);

            fetch(urlKelurahan.replace('__ID__', encodeURIComponent(id)), { headers: { 'Accept': 'application/json' } })
                .then(function (respons) {
                    if (!respons.ok) { throw new Error('Gagal memuat kelurahan'); }
                    return respons.json();
                })
                .then(function (daftar) {
                    if (nomor !== permintaan) { return; }
                    isiPilihan('— Pilih kelurahan —', daftar);
                    kelurahan.disabled = false;
                })
                .catch(function () {
                    if (nomor !== permintaan) { return; }
                    isiPilihan('Gagal memuat kelurahan', []);
                    kelurahan.disabled = false;
                });
        }

        kecamatan.addEventListener('change', function () {
            terpilih = '';
            muatKelurahan();
        });

        muatKelurahan();
    })();
</script>
