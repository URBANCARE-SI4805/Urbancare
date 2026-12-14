<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class KontenEdukasi extends Model
{
    use HasFactory;

    public const KATEGORI_JALAN = 'Jalan & Trotoar';
    public const KATEGORI_PENERANGAN = 'Penerangan & Utilitas';
    public const KATEGORI_DRAINASE = 'Drainase & Kebersihan';
    public const KATEGORI_TAMAN = 'Taman & Ruang Publik';
    public const KATEGORI_PANDUAN = 'Panduan Pelaporan';

    public const DAFTAR_KATEGORI = [
        self::KATEGORI_JALAN,
        self::KATEGORI_PENERANGAN,
        self::KATEGORI_DRAINASE,
        self::KATEGORI_TAMAN,
        self::KATEGORI_PANDUAN,
    ];

    protected $table = 'konten_edukasi';

    protected $primaryKey = 'id_edukasi';

    protected $fillable = [
        'id_penulis',
        'judul',
        'slug',
        'kategori',
        'ringkasan',
        'isi',
        'gambar_path',
        'is_terbit',
        'diterbitkan_pada',
    ];

    protected $attributes = [
        'is_terbit' => true,
    ];

    protected function casts(): array
    {
        return [
            'is_terbit' => 'boolean',
            'diterbitkan_pada' => 'datetime',
        ];
    }

    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_penulis', 'id_user');
    }

    public function scopeTerbit(Builder $query): Builder
    {
        return $query->where('is_terbit', true);
    }

    public static function buatSlugUnik(string $judul, ?int $abaikanId = null): string
    {
        $dasar = Str::slug($judul);
        if ($dasar === '') {
            $dasar = 'edukasi-kota';
        }

        $dasar = Str::limit($dasar, 180, '');
        $kandidat = $dasar;
        $urutan = 2;

        while (static::query()
            ->where('slug', $kandidat)
            ->when($abaikanId !== null, fn (Builder $q) => $q->where('id_edukasi', '!=', $abaikanId))
            ->exists()) {
            $kandidat = $dasar.'-'.$urutan;
            $urutan++;
        }

        return $kandidat;
    }

    public static function warnaStatus(bool $isTerbit): string
    {
        return $isTerbit
            ? 'bg-emerald-100 text-emerald-800'
            : 'bg-gray-100 text-gray-700';
    }

    public function labelStatus(): string
    {
        return $this->is_terbit ? 'Tayang' : 'Draf';
    }
}
