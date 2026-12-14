<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePesanBantuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'isi_pesan' => ['required', 'string', 'min:2', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'isi_pesan.required' => 'Pesan balasan wajib diisi.',
            'isi_pesan.min' => 'Pesan balasan minimal 2 karakter.',
            'isi_pesan.max' => 'Pesan balasan maksimal 2.000 karakter.',
        ];
    }
}
