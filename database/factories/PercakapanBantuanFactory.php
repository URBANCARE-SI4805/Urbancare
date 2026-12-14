<?php

namespace Database\Factories;

use App\Models\PercakapanBantuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PercakapanBantuan>
 */
class PercakapanBantuanFactory extends Factory
{
    protected $model = PercakapanBantuan::class;

    public function definition(): array
    {
        return [
            'id_warga' => User::factory()->warga(),
            'subjek' => rtrim(fake()->sentence(6), '.'),
            'status' => PercakapanBantuan::STATUS_TERBUKA,
            'pesan_terakhir_pada' => now(),
        ];
    }

    public function terbuka(): static
    {
        return $this->state(fn () => ['status' => PercakapanBantuan::STATUS_TERBUKA]);
    }

    public function selesai(): static
    {
        return $this->state(fn () => ['status' => PercakapanBantuan::STATUS_SELESAI]);
    }

    public function diarsipkan(): static
    {
        return $this->state(fn () => ['status' => PercakapanBantuan::STATUS_DIARSIPKAN]);
    }
}
