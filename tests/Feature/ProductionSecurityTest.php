<?php

namespace Tests\Feature;

use App\Http\Middleware\ProductionSecurity;
use App\Providers\AppServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ProductionSecurityTest extends TestCase
{
    public function test_production_forces_safe_settings_and_canonical_https_links(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://gift.example.test', 'app.debug' => true, 'session.secure' => false, 'session.encrypt' => false, 'session.domain' => '.example.test']);
        $provider = new AppServiceProvider($this->app);
        $provider->register();
        $provider->boot();
        $this->assertFalse(config('app.debug'));
        $this->assertTrue(config('session.secure'));
        $this->assertTrue(config('session.encrypt'));
        $this->assertTrue(config('session.http_only'));
        $this->assertNull(config('session.domain'));
        $this->assertTrue(config('mail.mailers.smtp.require_tls'));
        $this->assertStringStartsWith('https://gift.example.test/login/', route('login.confirm', ['token' => str_repeat('a', 64)]));
    }

    public function test_http_is_redirected_to_canonical_https_and_bad_hosts_are_denied(): void
    {
        $this->productionSettings();
        $middleware = new ProductionSecurity;
        $response = $middleware->handle(Request::create('http://gift.example.test/gift'), fn () => response('private marker'));
        $this->assertSame(308, $response->status());
        $this->assertSame('https://gift.example.test/gift', $response->headers->get('Location'));
        $this->expectException(HttpException::class);
        $middleware->handle(Request::create('https://untrusted.example.test/gift'), fn () => response('private marker'));
    }

    public function test_production_refuses_ephemeral_sqlite(): void
    {
        $this->productionSettings();
        config(['database.default' => 'sqlite']);
        $this->expectException(HttpException::class);
        (new ProductionSecurity)->handle(Request::create('https://gift.example.test/gift'), fn () => response('private marker'));
    }

    public function test_https_responses_receive_hsts_and_private_headers(): void
    {
        $this->productionSettings();
        $this->withoutMiddleware(ProductionSecurity::class);
        config(['session.driver' => 'array', 'cache.default' => 'array']);
        $this->withoutVite();
        $this->get('https://gift.example.test/')->assertOk()
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_readiness_check_fails_safely_with_no_email_delivery(): void
    {
        Mail::fake();
        $this->artisan('gift:production-check')->expectsOutputToContain('FAIL Production environment')->assertFailed();
        Mail::assertNothingSent();
    }

    public function test_smtp_requires_tls_without_connecting_or_sending(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'smtp.example.test', 'mail.mailers.smtp.port' => 587, 'mail.mailers.smtp.scheme' => 'smtp', 'mail.mailers.smtp.require_tls' => true]);
        $transport = Mail::mailer('smtp')->getSymfonyTransport();
        $this->assertTrue($transport->isTlsRequired());
        $this->assertTrue($transport->isAutoTls());
    }

    private function productionSettings(): void
    {
        $this->app['env'] = 'production';
        config(['app.url' => 'https://gift.example.test', 'app.debug' => false, 'database.default' => 'pgsql', 'session.driver' => 'database', 'cache.default' => 'database', 'gift.send_mail' => false]);
    }
}
