<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            WilayahSeeder::class,
            KategoriMasalahSeeder::class,
            StatusLaporanSeeder::class,
            PrioritasSeeder::class,
            FasilitasKotaSeeder::class,
            UnitPenangananSeeder::class,
            MaterialSeeder::class,
            LaporanContohSeeder::class,
            InspeksiFasilitasSeeder::class,
            JadwalPenangananSeeder::class,
            RiwayatLaporanSeeder::class,
            KontenEdukasiSeeder::class,
            PercakapanBantuanSeeder::class,
            NotifikasiSeeder::class,
        ]);
    }
}
