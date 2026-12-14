<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePercakapanBantuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'subjek' => ['required', 'string', 'min:5', 'max:160'],
            'isi_pesan' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'subjek.required' => 'Subjek percakapan wajib diisi.',
            'subjek.min' => 'Subjek percakapan minimal 5 karakter.',
            'subjek.max' => 'Subjek percakapan maksimal 160 karakter.',
            'isi_pesan.required' => 'Isi pesan bantuan wajib diisi.',
            'isi_pesan.min' => 'Isi pesan bantuan minimal 5 karakter.',
            'isi_pesan.max' => 'Isi pesan bantuan maksimal 2.000 karakter.',
        ];
    }
}
