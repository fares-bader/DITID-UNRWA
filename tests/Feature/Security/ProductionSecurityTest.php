<?php

namespace Tests\Feature\Security;

use App\Providers\AppServiceProvider;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use RuntimeException;
use Tests\TestCase;

class ProductionSecurityTest extends TestCase
{
    public function test_production_disables_debug_even_when_configured_on(): void
    {
        $this->app->instance('env', 'production');
        config(['app.debug' => true, 'debugbar.enabled' => true]);

        (new AppServiceProvider($this->app))->register();

        $this->assertFalse(config('app.debug'));
        $this->assertFalse(config('debugbar.enabled'));
        $response = $this->app->make(ExceptionHandler::class)->render(
            Request::create('/api/failure', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json']),
            new RuntimeException('PRIVATE DATABASE DETAILS')
        );
        $this->assertSame(500, $response->getStatusCode());
        $this->assertStringNotContainsString('PRIVATE DATABASE DETAILS', $response->getContent());
        $this->assertStringNotContainsString('trace', $response->getContent());
    }

    public function test_local_debug_configuration_is_preserved(): void
    {
        $this->app->instance('env', 'testing');
        config(['app.debug' => true]);
        (new AppServiceProvider($this->app))->register();
        $this->assertTrue(config('app.debug'));
    }

    public function test_session_cookie_cannot_be_read_by_javascript(): void
    {
        $this->assertTrue(config('session.http_only'));
    }
}
