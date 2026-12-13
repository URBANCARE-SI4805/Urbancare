<?php

namespace Tests\Unit;

use App\Models\KontenEdukasi;
use App\Models\PercakapanBantuan;
use App\Models\PesanBantuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KontenEdukasiDanChatUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_buat_slug_unik_menambahkan_akhiran_angka_saat_duplikat(): void
    {
        $artikel = KontenEdukasi::factory()->create([
            'judul' => 'Tips Merawat Taman Kota',
            'slug' => 'tips-merawat-taman-kota',
        ]);

        $slugBaru = KontenEdukasi::buatSlugUnik('Tips Merawat Taman Kota');
        $slugAbaikanDiriSendiri = KontenEdukasi::buatSlugUnik('Tips Merawat Taman Kota', $artikel->id_edukasi);

        $this->assertSame('tips-merawat-taman-kota-2', $slugBaru);
        $this->assertSame('tips-merawat-taman-kota', $slugAbaikanDiriSendiri);
    }

    public function test_scope_terbit_hanya_mengembalikan_konten_yang_tayang(): void
    {
        $tayang = KontenEdukasi::factory()->terbit()->create();
        KontenEdukasi::factory()->draf()->create();

        $daftarId = KontenEdukasi::query()->terbit()->pluck('id_edukasi')->all();

        $this->assertSame([$tayang->id_edukasi], $daftarId);
        $this->assertSame('Tayang', $tayang->labelStatus());
    }

    public function test_percakapan_bantuan_hanya_bisa_dibalas_saat_status_terbuka(): void
    {
        $terbuka = PercakapanBantuan::factory()->terbuka()->make();
        $selesai = PercakapanBantuan::factory()->selesai()->make();
        $diarsipkan = PercakapanBantuan::factory()->diarsipkan()->make();

        $this->assertTrue($terbuka->bisaDibalas());
        $this->assertFalse($selesai->bisaDibalas());
        $this->assertFalse($diarsipkan->bisaDibalas());
        $this->assertTrue($diarsipkan->isDiarsipkan());
    }

    public function test_pesan_bantuan_mendeteksi_pengirim_admin_dan_warga(): void
    {
        $pesanAdmin = PesanBantuan::factory()->dariAdmin()->create();
        $pesanWarga = PesanBantuan::factory()->create();

        $this->assertTrue($pesanAdmin->dikirimOlehAdmin());
        $this->assertFalse($pesanWarga->dikirimOlehAdmin());
    }
}
