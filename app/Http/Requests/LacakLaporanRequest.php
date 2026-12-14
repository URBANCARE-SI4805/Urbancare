<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LacakLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('tiket')) {
            $tiket = strtoupper(trim((string) $this->query('tiket', '')));
            $this->merge(['tiket' => $tiket !== '' ? $tiket : null]);
        }
    }

    public function rules(): array
    {
        return [
            'tiket' => ['nullable', 'string', 'regex:/^URB-\d{4}-\d{1,6}$/i'],
        ];
    }

    public function messages(): array
    {
        return [
            'tiket.string' => 'Nomor tiket harus berupa teks.',
            'tiket.regex' => 'Format nomor tiket tidak valid. Gunakan format URB-YYYY-NNNN (contoh: URB-2026-0001).',
        ];
    }

    public function nomorTiket(): string
    {
        return (string) ($this->validated('tiket') ?? '');
    }

    public function idLaporanDariTiket(): ?int
    {
        $tiket = $this->nomorTiket();

        if ($tiket !== '' && preg_match('/^URB-\d{4}-(\d+)$/i', $tiket, $cocok) === 1) {
            return (int) $cocok[1];
        }

        return null;
    }
}
