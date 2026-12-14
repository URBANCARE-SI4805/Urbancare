<?php

namespace App\Http\Requests;

use App\Models\KontenEdukasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateKontenEdukasiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('is_terbit')) {
            $this->merge(['is_terbit' => false]);
        }
    }

    public function rules(): array
    {
        $edukasi = $this->route('edukasi');
        $idEdukasi = $edukasi instanceof KontenEdukasi ? $edukasi->id_edukasi : $edukasi;

        return [
            'judul' => [
                'required',
                'string',
                'min:5',
                'max:180',
                Rule::unique('konten_edukasi', 'judul')->ignore($idEdukasi, 'id_edukasi'),
            ],
            'kategori' => ['required', 'string', Rule::in(KontenEdukasi::DAFTAR_KATEGORI)],
            'ringkasan' => ['nullable', 'string', 'max:300'],
            'isi' => ['required', 'string', 'min:20', 'max:10000'],
            'gambar' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_gambar' => ['nullable', 'boolean'],
            'is_terbit' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'judul.required' => 'Judul konten edukasi wajib diisi.',
            'judul.min' => 'Judul konten edukasi minimal 5 karakter.',
            'judul.max' => 'Judul konten edukasi maksimal 180 karakter.',
            'judul.unique' => 'Judul konten edukasi sudah digunakan.',
            'kategori.required' => 'Kategori edukasi wajib dipilih.',
            'kategori.in' => 'Kategori edukasi yang dipilih tidak valid.',
            'ringkasan.max' => 'Ringkasan maksimal 300 karakter.',
            'isi.required' => 'Isi konten edukasi wajib diisi.',
            'isi.min' => 'Isi konten edukasi minimal 20 karakter.',
            'isi.max' => 'Isi konten edukasi maksimal 10.000 karakter.',
            'gambar.file' => 'Gambar ilustrasi gagal diunggah.',
            'gambar.uploaded' => 'Gambar gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
            'gambar.image' => 'File yang diunggah harus berupa gambar.',
            'gambar.mimes' => 'Gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 2 MB.',
            'hapus_gambar.boolean' => 'Pilihan hapus gambar tidak valid.',
            'is_terbit.required' => 'Status publikasi wajib dipilih.',
            'is_terbit.boolean' => 'Status publikasi tidak valid.',
        ];
    }
}
