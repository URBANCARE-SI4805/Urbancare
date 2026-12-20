<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory;

    public const TIPE_LAPORAN_BARU = 'laporan_baru';
    public const TIPE_STATUS_LAPORAN = 'status_laporan';
    public const TIPE_PENUGASAN = 'penugasan_baru';
    public const TIPE_LAPORAN_SELESAI = 'laporan_selesai';
    public const TIPE_LAPORAN_DITOLAK = 'laporan_ditolak';

    public const DAFTAR_TIPE = [
        self::TIPE_LAPORAN_BARU,
        self::TIPE_STATUS_LAPORAN,
        self::TIPE_PENUGASAN,
        self::TIPE_LAPORAN_SELESAI,
        self::TIPE_LAPORAN_DITOLAK,
    ];

    protected $table = 'notifikasi';

    protected $primaryKey = 'id_notifikasi';

    protected $fillable = [
        'id_user',
        'id_laporan',
        'judul',
        'pesan',
        'tipe',
        'url_tujuan',
        'is_dibaca',
        'dibaca_pada',
    ];

    protected $attributes = [
        'tipe' => self::TIPE_STATUS_LAPORAN,
        'is_dibaca' => false,
    ];

    protected function casts(): array
    {
        return [
            'is_dibaca' => 'boolean',
            'dibaca_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function scopeMilik(Builder $query, User $user): Builder
    {
        return $query->where('id_user', $user->id_user);
    }

    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->where('is_dibaca', false);
    }

    public function scopeSudahDibaca(Builder $query): Builder
    {
        return $query->where('is_dibaca', true);
    }

    public function scopeFilter(Builder $query, string $statusBaca, string $tipe, string $cari): Builder
    {
        return $query
            ->when($statusBaca === 'belum_dibaca', fn (Builder $q) => $q->belumDibaca())
            ->when($statusBaca === 'sudah_dibaca', fn (Builder $q) => $q->sudahDibaca())
            ->when($tipe !== '', fn (Builder $q) => $q->where('tipe', $tipe))
            ->when($cari !== '', function (Builder $q) use ($cari) {
                if (preg_match('/^URB-\d{4}-(\d+)$/i', $cari, $cocok)) {
                    $q->where('id_laporan', (int) $cocok[1]);

                    return;
                }

                $q->where(function (Builder $sub) use ($cari) {
                    $sub->where('judul', 'like', '%'.$cari.'%')
                        ->orWhere('pesan', 'like', '%'.$cari.'%');
                });
            });
    }

    public function tandaiDibaca(): void
    {
        if ($this->is_dibaca) {
            return;
        }

        $this->update([
            'is_dibaca' => true,
            'dibaca_pada' => now(),
        ]);
    }

    public static function labelTipe(string $tipe): string
    {
        return match ($tipe) {
            self::TIPE_LAPORAN_BARU => 'Laporan Masuk',
            self::TIPE_STATUS_LAPORAN => 'Perubahan Status',
            self::TIPE_PENUGASAN => 'Penugasan Petugas',
            self::TIPE_LAPORAN_SELESAI => 'Penanganan Selesai',
            self::TIPE_LAPORAN_DITOLAK => 'Laporan Ditolak',
            default => 'Pemberitahuan',
        };
    }

    public static function warnaTipe(string $tipe): string
    {
        return match ($tipe) {
            self::TIPE_LAPORAN_BARU => 'bg-amber-100 text-amber-800',
            self::TIPE_STATUS_LAPORAN => 'bg-blue-100 text-blue-700',
            self::TIPE_PENUGASAN => 'bg-purple-100 text-purple-700',
            self::TIPE_LAPORAN_SELESAI => 'bg-emerald-100 text-emerald-800',
            self::TIPE_LAPORAN_DITOLAK => 'bg-red-100 text-red-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }
}
