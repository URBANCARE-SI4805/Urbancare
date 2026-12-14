<?php

namespace Database\Factories;

use App\Models\KontenEdukasi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KontenEdukasi>
 */
class KontenEdukasiFactory extends Factory
{
    protected $model = KontenEdukasi::class;

    public function definition(): array
    {
        $judul = rtrim(fake()->unique()->sentence(6), '.');

        return [
            'id_penulis' => User::factory()->admin(),
            'judul' => $judul,
            'slug' => Str::slug($judul).'-'.fake()->unique()->numberBetween(100, 9999),
            'kategori' => fake()->randomElement(KontenEdukasi::DAFTAR_KATEGORI),
            'ringkasan' => fake()->sentence(14),
            'isi' => implode("\n\n", fake()->paragraphs(3)),
            'gambar_path' => null,
            'is_terbit' => true,
            'diterbitkan_pada' => now(),
        ];
    }

    public function terbit(): static
    {
        return $this->state(fn () => [
            'is_terbit' => true,
            'diterbitkan_pada' => now(),
        ]);
    }

    public function draf(): static
    {
        return $this->state(fn () => [
            'is_terbit' => false,
            'diterbitkan_pada' => null,
        ]);
    }
}
