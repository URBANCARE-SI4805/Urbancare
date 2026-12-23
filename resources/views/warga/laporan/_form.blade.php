@php
    $idKecamatan = (string) old('id_kecamatan', $laporan->wilayah?->id_induk);
    $idKelurahan = (string) old('id_wilayah', $laporan->id_wilayah);
    $idFasilitas = (string) old('id_fasilitas', $laporan->id_fasilitas);
    $mengubah = $laporan->exists;
    $idDihapus = array_map('strval', (array) old('hapus_foto', []));
    $kelas ='mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-brand-600 focus:outline-none';
@endphp

<div class="space-y-4">
    <div>
        <label for="judul" class="block text-sm font-medium text-gray-700">Judul Laporan</label>
        <input type="text" id="judul" name="judul" maxlength="150" required
               value="{{ old('judul', $laporan->judul) }}" class="{{ $kelas }}">
    </div>

    <div>
        <label for="id_kategori" class="block text-sm font-medium text-gray-700">Kategori Masalah</label>
        <select id="id_kategori" name="id_kategori" required class="{{ $kelas }}">
            <option value="">— Pilih kategori —</option>
            @foreach ($daftarKategori as $kategori)
                <option value="{{ $kategori->id_kategori }}" @selected((string) old('id_kategori', $laporan->id_kategori) === (string) $kategori->id_kategori)>{{ $kategori->nama_kategori }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="id_kecamatan" class="block text-sm font-medium text-gray-700">Kecamatan</label>
            <select id="id_kecamatan" name="id_kecamatan" required class="{{ $kelas }}">
                <option value="">— Pilih kecamatan —</option>
                @foreach ($daftarKecamatan as $kecamatan)
                    <option value="{{ $kecamatan->id_wilayah }}" @selected($idKecamatan === (string) $kecamatan->id_wilayah)>{{ $kecamatan->nama_wilayah }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="id_wilayah" class="block text-sm font-medium text-gray-700">Kelurahan</label>
            <select id="id_wilayah" name="id_wilayah" required data-terpilih="{{ $idKelurahan }}" class="{{ $kelas }}">
                <option value="">— Pilih kecamatan dulu —</option>
            </select>
        </div>
    </div>

    <div>
        <label for="id_fasilitas" class="block text-sm font-medium text-gray-700">Fasilitas Terkait <span class="font-normal text-gray-500">(opsional)</span></label>
        <select id="id_fasilitas" name="id_fasilitas" class="{{ $kelas }}">
            <option value="">— Tidak memilih fasilitas —</option>
            @foreach ($daftarFasilitas as $fasilitas)
                <option value="{{ $fasilitas->id_fasilitas }}" data-wilayah="{{ $fasilitas->id_wilayah }}"
                        @selected($idFasilitas === (string) $fasilitas->id_fasilitas)>{{ $fasilitas->nama_fasilitas }}</option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500">Hanya fasilitas di kelurahan terpilih yang ditampilkan.</p>
    </div>

    <div>
        <label for="deskripsi" class="block text-sm font-medium text-gray-700">Deskripsi Masalah</label>
        <textarea id="deskripsi" name="deskripsi" rows="5" minlength="20" maxlength="2000" required
                  class="{{ $kelas }}">{{ old('deskripsi', $laporan->deskripsi) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">20–2000 karakter.</p>
    </div>

    <div>
        <label for="alamat_lokasi" class="block text-sm font-medium text-gray-700">Alamat Lokasi</label>
        <input type="text" id="alamat_lokasi" name="alamat_lokasi" maxlength="255" required
               value="{{ old('alamat_lokasi', $laporan->alamat_lokasi) }}" class="{{ $kelas }}">
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="latitude" class="block text-sm font-medium text-gray-700">Latitude <span class="font-normal text-gray-500">(opsional)</span></label>
            <input type="text" inputmode="decimal" id="latitude" name="latitude" placeholder="-6.8915"
                   value="{{ old('latitude', $laporan->latitude) }}" class="{{ $kelas }}">
        </div>
        <div>
            <label for="longitude" class="block text-sm font-medium text-gray-700">Longitude <span class="font-normal text-gray-500">(opsional)</span></label>
            <input type="text" inputmode="decimal" id="longitude" name="longitude" placeholder="107.6107"
                   value="{{ old('longitude', $laporan->longitude) }}" class="{{ $kelas }}">
        </div>
    </div>
    <p class="-mt-2 text-xs text-gray-500">Latitude dan longitude harus diisi berpasangan.</p>

    @if ($mengubah && $fotoLama->isNotEmpty())
        <div>
            <p class="block text-sm font-medium text-gray-700">Foto Saat Ini</p>
            <div class="mt-2 flex flex-wrap gap-3">
                @foreach ($fotoLama as $lampiran)
                    <label class="block w-28 text-xs text-gray-700">
                        <img src="{{ $lampiran->url }}" alt="Foto kerusakan" class="h-24 w-28 rounded-lg border border-gray-200 object-cover">
                        <span class="mt-1 flex items-center gap-1">
                            <input type="checkbox" name="hapus_foto[]" value="{{ $lampiran->id_lampiran }}"
                                   @checked(in_array((string) $lampiran->id_lampiran, $idDihapus, true))>
                            Hapus foto ini
                        </span>
                    </label>
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <label for="foto" class="block text-sm font-medium text-gray-700">{{ $mengubah ? 'Tambah Foto Baru' : 'Foto Kerusakan' }}</label>
        <input type="file" id="foto" name="foto[]" data-lama="{{ $mengubah ? $fotoLama->count() : 0 }}" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple
               class="mt-1 block w-full text-sm text-gray-700 file:mr-3 file:rounded-lg file:border-0 file:bg-brand-600 file:px-3 file:py-2 file:text-white hover:file:bg-brand-700">
        <p class="mt-1 text-xs text-gray-500">
            @if ($mengubah)
                Total foto laporan harus tetap 1–3. Format JPG/PNG, maksimal 2 MB per foto. Jika validasi gagal, foto baru perlu dipilih ulang.
            @else
                Wajib 1–3 foto, format JPG/PNG, maksimal 2 MB per foto. Jika validasi gagal, foto perlu dipilih ulang.
            @endif
        </p>
        <div id="pratinjau-foto" class="mt-2 flex flex-wrap gap-2"></div>
    </div>

    <div class="flex gap-2">
        <x-button type="submit" class="font-semibold">{{ $mengubah ? 'Simpan Perubahan' : 'Kirim Laporan' }}</x-button>
        <a href="{{ route('warga.laporan.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">Batal</a>
    </div>
</div>

<script>
    (function () {
        var kecamatan = document.getElementById('id_kecamatan');
        var kelurahan = document.getElementById('id_wilayah');
        var fasilitas = document.getElementById('id_fasilitas');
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

        // Tampilkan hanya fasilitas pada kelurahan terpilih.
        function saringFasilitas() {
            var idKelurahan = kelurahan.value;
            Array.prototype.forEach.call(fasilitas.options, function (opsi) {
                if (opsi.value === '') { return; }
                var cocok = idKelurahan !== '' && opsi.dataset.wilayah === idKelurahan;
                opsi.hidden = !cocok;
                opsi.disabled = !cocok;
                if (!cocok && opsi.selected) {
                    fasilitas.value = '';
                }
            });
        }

        function muatKelurahan() {
            var id = kecamatan.value;
            var nomor = ++permintaan;

            if (!id) {
                isiPilihan('— Pilih kecamatan dulu —', []);
                kelurahan.disabled = true;
                saringFasilitas();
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
                    saringFasilitas();
                })
                .catch(function () {
                    if (nomor !== permintaan) { return; }
                    isiPilihan('Gagal memuat kelurahan', []);
                    kelurahan.disabled = false;
                    saringFasilitas();
                });
        }

        kecamatan.addEventListener('change', function () {
            terpilih = '';
            muatKelurahan();
        });
        kelurahan.addEventListener('change', saringFasilitas);

        muatKelurahan();

        // Pratinjau foto sebelum dikirim.
        var inputFoto = document.getElementById('foto');
        var pratinjau = document.getElementById('pratinjau-foto');

        inputFoto.addEventListener('change', function () {
            pratinjau.innerHTML = '';

            var lama = parseInt(inputFoto.dataset.lama || '0', 10);
            var dicentang = document.querySelectorAll('input[name="hapus_foto[]"]:checked').length;
            var sisaTempat = 3 - (lama - dicentang);

            if (inputFoto.files.length > sisaTempat) {
                alert('Total foto maksimal 3. Hapus foto lama atau kurangi foto baru, lalu pilih ulang.');
                inputFoto.value = '';
                return;
            }

            Array.prototype.forEach.call(inputFoto.files, function (berkas) {
                var gambar = document.createElement('img');
                gambar.src = URL.createObjectURL(berkas);
                gambar.alt = berkas.name;
                gambar.className = 'h-24 w-24 rounded-lg border border-gray-200 object-cover';
                gambar.onload = function () { URL.revokeObjectURL(gambar.src); };
                pratinjau.appendChild(gambar);
            });
        });
    })();
</script>
