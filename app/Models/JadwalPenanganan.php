<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalPenanganan extends Model
{
    use HasFactory;

    public const STATUS_TERJADWAL = 'Terjadwal';
    public const STATUS_DIKERJAKAN = 'Dikerjakan';
    public const STATUS_SELESAI = 'Selesai';
    public const STATUS_DITUNDA = 'Ditunda';

    public const DAFTAR_STATUS = [
        self::STATUS_TERJADWAL,
        self::STATUS_DIKERJAKAN,
        self::STATUS_SELESAI,
        self::STATUS_DITUNDA,
    ];

    protected $table = 'jadwal_penanganan';

    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'id_laporan',
        'id_petugas',
        'tanggal_kunjungan',
        'waktu_mulai',
        'estimasi_selesai',
        'rencana_tindakan',
        'status',
    ];

    protected $attributes = [
        'status' => self::STATUS_TERJADWAL,
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kunjungan' => 'date',
            'estimasi_selesai' => 'date',
        ];
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas', 'id_user');
    }

    public static function warnaStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_TERJADWAL => 'bg-blue-100 text-blue-700',
            self::STATUS_DIKERJAKAN => 'bg-amber-100 text-amber-800',
            self::STATUS_SELESAI => 'bg-emerald-100 text-emerald-800',
            self::STATUS_DITUNDA => 'bg-red-100 text-red-700',
            default => 'bg-gray-100 text-gray-700',
        };
    }

    public function scopeFilter(Builder $query, array $filter): Builder
    {
        $cari = $filter['cari'] ?? '';
        $status = $filter['status'] ?? '';
        $tanggal = $filter['tanggal'] ?? '';
        $idTiket = ($cari !== '' && preg_match('/^URB-\d{4}-(\d+)$/i', $cari, $cocok))
            ? (int) $cocok[1]
            : null;

        return $query
            ->when($cari !== '', function (Builder $builder) use ($cari, $idTiket) {
                $kataKunci = '%'.$cari.'%';
                $builder->where(function (Builder $subQuery) use ($kataKunci, $idTiket) {
                    $subQuery->where('rencana_tindakan', 'like', $kataKunci)
                        ->orWhereHas('laporan', function (Builder $laporanQuery) use ($kataKunci, $idTiket) {
                            $laporanQuery->where('judul', 'like', $kataKunci)
                                ->orWhere('alamat_lokasi', 'like', $kataKunci)
                                ->when($idTiket !== null && $idTiket > 0, fn (Builder $q) => $q->orWhere('id_laporan', $idTiket));
                        });
                });
            })
            ->when($status !== '', fn (Builder $builder) => $builder->where('status', $status))
            ->when($tanggal !== '', fn (Builder $builder) => $builder->whereDate('tanggal_kunjungan', $tanggal));
    }
}
