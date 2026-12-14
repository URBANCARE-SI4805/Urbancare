<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PercakapanBantuan extends Model
{
    use HasFactory;

    public const STATUS_TERBUKA = 'Terbuka';
    public const STATUS_SELESAI = 'Selesai';
    public const STATUS_DIARSIPKAN = 'Diarsipkan';

    public const DAFTAR_STATUS = [
        self::STATUS_TERBUKA,
        self::STATUS_SELESAI,
        self::STATUS_DIARSIPKAN,
    ];

    protected $table = 'percakapan_bantuan';

    protected $primaryKey = 'id_percakapan';

    protected $fillable = [
        'id_warga',
        'subjek',
        'status',
        'pesan_terakhir_pada',
    ];

    protected $attributes = [
        'status' => self::STATUS_TERBUKA,
    ];

    protected function casts(): array
    {
        return [
            'pesan_terakhir_pada' => 'datetime',
        ];
    }

    public function warga(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_warga', 'id_user');
    }

    public function pesan(): HasMany
    {
        return $this->hasMany(PesanBantuan::class, 'id_percakapan', 'id_percakapan');
    }

    public function pesanTerakhir(): HasOne
    {
        return $this->hasOne(PesanBantuan::class, 'id_percakapan', 'id_percakapan')->latestOfMany('id_pesan');
    }

    public function scopeMilikWarga(Builder $query, User $user): Builder
    {
        return $query->where('id_warga', $user->id_user);
    }

    public function bisaDibalas(): bool
    {
        return $this->status === self::STATUS_TERBUKA;
    }

    public function isDiarsipkan(): bool
    {
        return $this->status === self::STATUS_DIARSIPKAN;
    }

    public static function warnaStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_TERBUKA => 'bg-blue-100 text-blue-700',
            self::STATUS_SELESAI => 'bg-emerald-100 text-emerald-800',
            self::STATUS_DIARSIPKAN => 'bg-gray-100 text-gray-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }
}
