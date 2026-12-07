<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureRoutingApiToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MessageRoutingThrottleTest extends TestCase
{
    protected bool $disableThrottle = false;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_invalid_token_attempts_are_rate_limited(): void
    {
        config(['routing.api_token' => 'correct-token']);

        // Throttle runs before token checks, so brute-force guesses hit 429.
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/messages', [
                'email' => 'jan.nowak@example.com',
                'message' => 'probe '.$i,
            ], [
                'Authorization' => 'Bearer wrong-token',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/messages', [
            'email' => 'jan.nowak@example.com',
            'message' => 'probe overflow',
        ], [
            'Authorization' => 'Bearer wrong-token',
        ])->assertStatus(429);
    }

    public function test_middleware_order_is_throttle_then_token(): void
    {
        $route = Route::getRoutes()->getByName('scramble.docs.ui'); // warm routes
        unset($route);

        $route = collect(Route::getRoutes())->first(
            fn ($r) => $r->uri() === 'api/v1/messages' && in_array('POST', $r->methods(), true)
        );

        $this->assertNotNull($route);

        $middleware = $route->gatherMiddleware();

        $throttleIndex = null;
        $tokenIndex = null;

        foreach ($middleware as $index => $name) {
            if (is_string($name) && str_starts_with($name, 'throttle:')) {
                $throttleIndex = $index;
            }
            if ($name === EnsureRoutingApiToken::class) {
                $tokenIndex = $index;
            }
        }

        $this->assertNotNull($throttleIndex);
        $this->assertNotNull($tokenIndex);
        $this->assertLessThan($tokenIndex, $throttleIndex, 'throttle must run before token middleware');
    }

    public function test_spoofed_x_forwarded_for_does_not_bypass_throttle(): void
    {
        // Default TRUSTED_PROXIES is empty — spoofed X-Forwarded-For must not change the client IP.
        config(['routing.api_token' => 'correct-token']);

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/messages', [
                'email' => 'jan.nowak@example.com',
                'message' => 'probe '.$i,
            ], [
                'Authorization' => 'Bearer wrong-token',
                'X-Forwarded-For' => '203.0.113.'.($i + 1),
            ])->assertUnauthorized();
        }

        $this->postJson('/api/v1/messages', [
            'email' => 'jan.nowak@example.com',
            'message' => 'probe overflow',
        ], [
            'Authorization' => 'Bearer wrong-token',
            'X-Forwarded-For' => '203.0.113.99',
        ])->assertStatus(429);
    }
}
