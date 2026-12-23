<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaksaHttpsTest extends TestCase
{
    use RefreshDatabase;

    private const HTTP = ['CF-Visitor' => '{"scheme":"http"}'];

    private const HTTPS = ['CF-Visitor' => '{"scheme":"https"}'];

    public function test_pengunjung_http_dialihkan_ke_https_di_production(): void
    {
        $this->app['env'] = 'production';

        $this->get('http://urbancare.my.id/lacak?tiket=URB-2026-0001', self::HTTP)
            ->assertStatus(301)
            ->assertHeader('Location', 'https://urbancare.my.id/lacak?tiket=URB-2026-0001');
    }

    public function test_pengunjung_https_tidak_dialihkan_berulang_dan_mendapat_url_serta_cookie_aman(): void
    {
        $this->app['env'] = 'production';

        // Koneksi dari proxy ke aplikasi tetap HTTP.
        $response = $this->get('http://urbancare.my.id/login', self::HTTPS)
            ->assertOk()
            ->assertSee('action="https://urbancare.my.id/login"', false);

        $this->assertNotEmpty($response->headers->getCookies());
        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertTrue($cookie->isSecure());
        }

        $this->get('http://urbancare.my.id/admin/dashboard', self::HTTPS)
            ->assertRedirect('https://urbancare.my.id/login');
    }

    public function test_health_check_tanpa_header_dan_lingkungan_lokal_tidak_dialihkan(): void
    {
        $this->get('http://127.0.0.1:8000/login', self::HTTP)->assertOk();

        $this->app['env'] = 'production';

        $this->get('http://urbancare.my.id/up')->assertOk();
    }
}
