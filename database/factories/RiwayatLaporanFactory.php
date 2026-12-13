<?php

namespace Database\Factories;

use App\Models\Laporan;
use App\Models\RiwayatLaporan;
use App\Models\StatusLaporan;
use App\Models\User;
use Database\Seeders\StatusLaporanSeeder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiwayatLaporan>
 */
class RiwayatLaporanFactory extends Factory
{
    protected $model = RiwayatLaporan::class;

    public function configure(): static
    {
        return $this->afterMaking(function () {
            (new StatusLaporanSeeder)->run();
        });
    }

    public function definition(): array
    {
        return [
            'id_laporan' => Laporan::factory()->diverifikasi(),
            'id_user' => User::factory()->admin(),
            'id_status' => StatusLaporan::DIVERIFIKASI,
            'catatan' => 'Laporan telah diperiksa dan dinyatakan memenuhi kriteria.',
        ];
    }

    public function dibuatWarga(): static
    {
        return $this->state(fn () => [
            'id_user' => User::factory()->warga(),
            'id_status' => StatusLaporan::MENUNGGU_VERIFIKASI,
            'catatan' => 'Laporan baru dikirim oleh warga.',
        ]);
    }

    public function ditugaskan(): static
    {
        return $this->state(fn () => [
            'id_user' => User::factory()->admin(),
            'id_status' => StatusLaporan::DITUGASKAN,
            'catatan' => 'Laporan ditugaskan kepada petugas lapangan.',
        ]);
    }

    public function diproses(): static
    {
        return $this->state(fn () => [
            'id_user' => User::factory()->petugas(),
            'id_status' => StatusLaporan::DIPROSES,
            'catatan' => 'Penanganan lapangan sedang dilakukan oleh petugas.',
        ]);
    }

    public function selesai(): static
    {
        return $this->state(fn () => [
            'id_user' => User::factory()->petugas(),
            'id_status' => StatusLaporan::SELESAI,
            'catatan' => 'Perbaikan fasilitas selesai dengan unggahan bukti lapangan.',
        ]);
    }

    public function ditolak(): static
    {
        return $this->state(fn () => [
            'id_user' => User::factory()->admin(),
            'id_status' => StatusLaporan::DITOLAK,
            'catatan' => 'Laporan ditolak karena tidak termasuk kerusakan fasilitas.',
        ]);
    }
}
