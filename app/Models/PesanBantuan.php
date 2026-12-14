<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PesanBantuan extends Model
{
    use HasFactory;

    protected $table = 'pesan_bantuan';

    protected $primaryKey = 'id_pesan';

    protected $fillable = [
        'id_percakapan',
        'id_pengirim',
        'isi_pesan',
        'is_dibaca',
    ];

    protected $attributes = [
        'is_dibaca' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_dibaca' => 'boolean',
        ];
    }

    public function percakapan(): BelongsTo
    {
        return $this->belongsTo(PercakapanBantuan::class, 'id_percakapan', 'id_percakapan');
    }

    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengirim', 'id_user');
    }

    public function dikirimOlehAdmin(): bool
    {
        return $this->pengirim?->isAdmin() ?? false;
    }
}
