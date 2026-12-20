<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InventarisMaterial extends Model
{
    use HasFactory;

    public const BATAS_STOK_MENIPIS = 5;

    protected $table = 'inventaris_material';

    protected $primaryKey = 'id_material';

    protected $fillable = ['nama_material', 'satuan', 'stok', 'keterangan'];

    protected $casts = [
        'stok' => 'integer',
    ];

    public function stokMenipis(): bool
    {
        return $this->stok <= self::BATAS_STOK_MENIPIS;
    }

    public function statusStok(): string
    {
        if ($this->stok <= 0) {
            return 'habis';
        }

        return $this->stok <= self::BATAS_STOK_MENIPIS ? 'menipis' : 'tersedia';
    }

    public function scopeFilter(Builder $query, string $cari, string $statusStok, bool $hanyaMenipis): Builder
    {
        return $query
            ->when($cari !== '', function (Builder $builder) use ($cari) {
                $kataKunci = '%'.$cari.'%';
                $builder->where(function (Builder $subQuery) use ($kataKunci) {
                    $subQuery->where('nama_material', 'like', $kataKunci)
                        ->orWhere('satuan', 'like', $kataKunci);
                });
            })
            ->when($statusStok !== '', function (Builder $builder) use ($statusStok) {
                match ($statusStok) {
                    'tersedia' => $builder->where('stok', '>', self::BATAS_STOK_MENIPIS),
                    'menipis' => $builder->whereBetween('stok', [1, self::BATAS_STOK_MENIPIS]),
                    'habis' => $builder->where('stok', 0),
                };
            })
            ->when($statusStok === '' && $hanyaMenipis, fn (Builder $builder) => $builder->where('stok', '<=', self::BATAS_STOK_MENIPIS));
    }
}
