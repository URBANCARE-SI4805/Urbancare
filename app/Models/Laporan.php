<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Laporan extends Model
{
    use HasFactory;

    public const PESAN_TIDAK_BISA_DIUBAH = 'Laporan yang sudah diproses admin tidak dapat diubah atau dihapus.';

    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    protected $fillable = [
        'id_pelapor',
        'id_kategori',
        'id_wilayah',
        'id_fasilitas',
        'id_status',
        'id_prioritas',
        'id_unit',
        'id_petugas',
        'judul',
        'deskripsi',
        'alamat_lokasi',
        'latitude',
        'longitude',
        'alasan_penolakan',
    ];

    protected $attributes = [
        'id_status' => StatusLaporan::MENUNGGU_VERIFIKASI,
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pelapor', 'id_user');
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_petugas', 'id_user');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriMasalah::class, 'id_kategori', 'id_kategori');
    }

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'id_wilayah', 'id_wilayah');
    }

    public function fasilitas(): BelongsTo
    {
        return $this->belongsTo(FasilitasKota::class, 'id_fasilitas', 'id_fasilitas');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(StatusLaporan::class, 'id_status', 'id_status');
    }

    public function prioritas(): BelongsTo
    {
        return $this->belongsTo(Prioritas::class, 'id_prioritas', 'id_prioritas');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(UnitPenanganan::class, 'id_unit', 'id_unit');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class, 'id_laporan', 'id_laporan');
    }

    public function fotoKerusakan(): HasMany
    {
        return $this->lampiran()->where('jenis', Lampiran::JENIS_KERUSAKAN);
    }

    public function fotoBukti(): HasMany
    {
        return $this->lampiran()->where('jenis', Lampiran::JENIS_BUKTI);
    }

    public function progresPenanganan(): HasMany
    {
        return $this->hasMany(ProgresPenanganan::class, 'id_laporan', 'id_laporan');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(UlasanPenanganan::class, 'id_laporan', 'id_laporan');
    }

    public function jadwalPenanganan(): HasMany
    {
        return $this->hasMany(JadwalPenanganan::class, 'id_laporan', 'id_laporan');
    }

    public function riwayatLaporan(): HasMany
    {
        return $this->hasMany(RiwayatLaporan::class, 'id_laporan', 'id_laporan');
    }

    public function bisaDiubahWarga(): bool
    {
        return (int) $this->id_status === StatusLaporan::MENUNGGU_VERIFIKASI;
    }

    protected function nomorTiket(): Attribute
    {
        return Attribute::get(fn () => sprintf(
            'URB-%s-%04d',
            ($this->created_at ?? now())->format('Y'),
            $this->id_laporan
        ));
    }

    public function scopeMilik(Builder $query, User $user): Builder
    {
        return $query->where('id_pelapor', $user->id_user);
    }
}
