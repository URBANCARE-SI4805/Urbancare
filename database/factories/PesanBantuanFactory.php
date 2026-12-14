<?php

namespace Database\Factories;

use App\Models\PercakapanBantuan;
use App\Models\PesanBantuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PesanBantuan>
 */
class PesanBantuanFactory extends Factory
{
    protected $model = PesanBantuan::class;

    public function definition(): array
    {
        return [
            'id_percakapan' => PercakapanBantuan::factory(),
            'id_pengirim' => User::factory()->warga(),
            'isi_pesan' => fake()->paragraph(2),
            'is_dibaca' => false,
        ];
    }

    public function dariAdmin(): static
    {
        return $this->state(fn () => [
            'id_pengirim' => User::factory()->admin(),
        ]);
    }

    public function sudahDibaca(): static
    {
        return $this->state(fn () => [
            'is_dibaca' => true,
        ]);
    }
}
