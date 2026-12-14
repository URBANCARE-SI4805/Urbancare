<?php

namespace App\Http\Requests;

use App\Models\PercakapanBantuan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStatusPercakapanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(PercakapanBantuan::DAFTAR_STATUS)],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Status percakapan wajib dipilih.',
            'status.in' => 'Status percakapan yang dipilih tidak valid.',
        ];
    }
}
