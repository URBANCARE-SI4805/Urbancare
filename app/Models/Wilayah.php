<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wilayah extends Model
{
    use HasFactory;

    public const TINGKAT_KECAMATAN = 'kecamatan';
    public const TINGKAT_KELURAHAN = 'kelurahan';

    protected $table = 'wilayah';

    protected $primaryKey = 'id_wilayah';

    protected $fillable = ['nama_wilayah', 'tingkat', 'id_induk'];

    public function induk(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_induk', 'id_wilayah');
    }

    public function kelurahan(): HasMany
    {
        return $this->hasMany(Wilayah::class, 'id_induk', 'id_wilayah');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'id_wilayah', 'id_wilayah');
    }

    public function fasilitasKota(): HasMany
    {
        return $this->hasMany(FasilitasKota::class, 'id_wilayah', 'id_wilayah');
    }

    public function scopeKecamatan(Builder $query): Builder
    {
        return $query->where('tingkat', self::TINGKAT_KECAMATAN);
    }

    public function scopeKelurahan(Builder $query): Builder
    {
        return $query->where('tingkat', self::TINGKAT_KELURAHAN);
    }

    public function isKecamatan(): bool
    {
        return $this->tingkat === self::TINGKAT_KECAMATAN;
    }

    public function isKelurahan(): bool
    {
        return $this->tingkat === self::TINGKAT_KELURAHAN;
    }
}
