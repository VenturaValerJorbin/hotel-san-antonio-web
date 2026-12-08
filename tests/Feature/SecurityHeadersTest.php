<?php
namespace Tests\Feature;
use Tests\TestCase;
class SecurityHeadersTest extends TestCase
{
    public function test_security_headers_cover_pages_redirects_and_errors(): void
    {
        foreach (['/login','/admin/usuarios','/ruta-inexistente'] as $url) {
            $response=$this->get($url);
            $response->assertHeader('X-Content-Type-Options','nosniff')->assertHeader('X-Frame-Options','DENY');
            $csp=$response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self';", $csp);
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);
            $this->assertStringContainsString("form-action 'self';", $csp);
            $this->assertStringContainsString('frame-src https://www.google.com', $csp);
            $response->assertHeaderMissing('Strict-Transport-Security');
        }
        $this->app['env']='local';
        $this->post('/login')->assertStatus(419)->assertHeader('X-Frame-Options','DENY');
    }
    public function test_sensitive_pages_are_not_cached(): void
    {
        $response=$this->get('/login');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $response->assertHeader('Referrer-Policy','no-referrer');
    }
    public function test_hsts_is_only_sent_in_production_over_https(): void
    {
        $this->app['env']='production';
        $this->get('/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security','max-age=31536000');
    }
}
