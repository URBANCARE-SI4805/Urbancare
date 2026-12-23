<div class="grid gap-4 sm:grid-cols-2">
    <x-input
        name="name"
        label="Nama Lengkap"
        :value="$petugas->name"
        required
        placeholder="Contoh: Andi Setiawan"
    />

    <x-input
        name="no_hp"
        label="Nomor HP"
        :value="$petugas->no_hp"
        required
        placeholder="Contoh: 081234567890"
    />
</div>

<x-input
    name="email"
    label="Email"
    type="email"
    :value="$petugas->email"
    required
    placeholder="petugas@urbancare.test"
/>

<div class="grid gap-4 sm:grid-cols-2">
    <x-input
        name="password"
        :label="$isEdit ? 'Kata Sandi Baru (opsional)' : 'Kata Sandi'"
        type="password"
        :required="!$isEdit"
        autocomplete="new-password"
        :hint="$isEdit ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.'"
    />

    <x-input
        name="password_confirmation"
        :label="$isEdit ? 'Konfirmasi Kata Sandi Baru' : 'Konfirmasi Kata Sandi'"
        type="password"
        :required="!$isEdit"
        autocomplete="new-password"
    />
</div>

<div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
    <x-button type="submit" variant="primary">{{ $isEdit ? 'Simpan Perubahan' : 'Simpan Petugas' }}</x-button>
    <x-button :href="route('admin.petugas.index')" variant="neutral">Batal</x-button>
</div>
