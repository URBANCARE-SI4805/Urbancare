<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatLaporan extends Model
{
    use HasFactory;

    protected $table = 'riwayat_laporan';

    protected $primaryKey = 'id_riwayat';

    protected $fillable = [
        'id_laporan',
        'id_user',
        'id_status',
        'catatan',
    ];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusLaporan::class, 'id_status', 'id_status');
    }

    public function labelPeranPelaku(): string
    {
        return match ($this->user?->role) {
            User::ROLE_ADMIN => 'Admin',
            User::ROLE_PETUGAS => 'Petugas',
            User::ROLE_WARGA => 'Warga',
            default => 'Pengguna',
        };
    }

    public static function warnaPeran(?string $role): string
    {
        return match ($role) {
            User::ROLE_ADMIN => 'bg-indigo-100 text-indigo-700',
            User::ROLE_PETUGAS => 'bg-amber-100 text-amber-800',
            User::ROLE_WARGA => 'bg-teal-100 text-teal-800',
            default => 'bg-gray-100 text-gray-700',
        };
    }
}
