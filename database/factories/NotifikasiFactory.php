<?php

namespace Database\Factories;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Notifikasi>
 */
class NotifikasiFactory extends Factory
{
    protected $model = Notifikasi::class;

    public function definition(): array
    {
        return [
            'id_user' => User::factory()->warga(),
            'id_laporan' => null,
            'judul' => 'Pembaruan Status Laporan',
            'pesan' => fake()->sentence(12),
            'tipe' => Notifikasi::TIPE_STATUS_LAPORAN,
            'url_tujuan' => null,
            'is_dibaca' => false,
            'dibaca_pada' => null,
        ];
    }

    public function belumDibaca(): static
    {
        return $this->state(fn () => [
            'is_dibaca' => false,
            'dibaca_pada' => null,
        ]);
    }

    public function sudahDibaca(): static
    {
        return $this->state(fn () => [
            'is_dibaca' => true,
            'dibaca_pada' => now(),
        ]);
    }

    public function denganLaporan(?Laporan $laporan = null): static
    {
        return $this->state(fn () => [
            'id_laporan' => $laporan?->id_laporan ?? Laporan::factory(),
        ]);
    }
}
