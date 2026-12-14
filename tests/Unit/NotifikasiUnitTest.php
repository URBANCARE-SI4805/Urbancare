<?php

namespace Tests\Unit;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_scope_milik_belum_dibaca_dan_sudah_dibaca_menyaring_dengan_benar(): void
    {
        $wargaA = User::factory()->warga()->create();
        $wargaB = User::factory()->warga()->create();

        $belum = Notifikasi::factory()->belumDibaca()->create(['id_user' => $wargaA->id_user]);
        $sudah = Notifikasi::factory()->sudahDibaca()->create(['id_user' => $wargaA->id_user]);
        Notifikasi::factory()->belumDibaca()->create(['id_user' => $wargaB->id_user]);

        $this->assertSame([$belum->id_notifikasi], Notifikasi::query()->milik($wargaA)->belumDibaca()->pluck('id_notifikasi')->all());
        $this->assertSame([$sudah->id_notifikasi], Notifikasi::query()->milik($wargaA)->sudahDibaca()->pluck('id_notifikasi')->all());
        $this->assertSame(1, $wargaA->notifikasiBelumDibaca()->count());
    }

    public function test_tandai_dibaca_mengubah_status_dan_mengisi_waktu_dibaca(): void
    {
        $notifikasi = Notifikasi::factory()->belumDibaca()->create();

        $this->assertFalse($notifikasi->is_dibaca);
        $this->assertNull($notifikasi->dibaca_pada);

        $notifikasi->tandaiDibaca();
        $notifikasi->refresh();

        $this->assertTrue($notifikasi->is_dibaca);
        $this->assertNotNull($notifikasi->dibaca_pada);
    }

    public function test_label_dan_warna_tipe_notifikasi_sesuai_konstanta(): void
    {
        $this->assertSame('Laporan Masuk', Notifikasi::labelTipe(Notifikasi::TIPE_LAPORAN_BARU));
        $this->assertSame('Penugasan Petugas', Notifikasi::labelTipe(Notifikasi::TIPE_PENUGASAN));
        $this->assertSame('Penanganan Selesai', Notifikasi::labelTipe(Notifikasi::TIPE_LAPORAN_SELESAI));
        $this->assertSame('Laporan Ditolak', Notifikasi::labelTipe(Notifikasi::TIPE_LAPORAN_DITOLAK));

        $this->assertStringContainsString('amber', Notifikasi::warnaTipe(Notifikasi::TIPE_LAPORAN_BARU));
        $this->assertStringContainsString('purple', Notifikasi::warnaTipe(Notifikasi::TIPE_PENUGASAN));
        $this->assertStringContainsString('emerald', Notifikasi::warnaTipe(Notifikasi::TIPE_LAPORAN_SELESAI));
        $this->assertStringContainsString('red', Notifikasi::warnaTipe(Notifikasi::TIPE_LAPORAN_DITOLAK));
    }
}
