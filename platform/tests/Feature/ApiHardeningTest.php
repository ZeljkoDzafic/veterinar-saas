<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ApiHardeningTest extends TestCase
{
    #[Test]
    public function sanctumTokensExpire(): void
    {
        $this->assertNotNull(config('sanctum.expiration'));
        $this->assertLessThanOrEqual(60 * 24 * 90, config('sanctum.expiration'));
    }

    #[Test]
    public function otpLoginIsReachableWithoutAToken(): void
    {
        // Validation error (422), not 401: the route is outside auth:sanctum.
        $this->postJson('/api/portal/auth/otp/send', [])->assertStatus(422);
        $this->postJson('/api/portal/auth/otp/verify', [])->assertStatus(422);
    }

    #[Test]
    public function everyPublicAndOtpRouteIsThrottled(): void
    {
        $unthrottled = [];
        foreach (RouteFacade::getRoutes() as $route) {
            /** @var Route $route */
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/public') && ! str_starts_with($uri, 'api/portal')) {
                continue;
            }
            $hasThrottle = collect($route->gatherMiddleware())
                ->contains(fn ($m) => is_string($m) && str_starts_with($m, 'throttle'));
            if (! $hasThrottle) {
                $unthrottled[] = implode('|', $route->methods()).' '.$uri;
            }
        }

        $this->assertSame([], $unthrottled);
    }

    #[Test]
    public function emergencyCreationHasTheStrictestThrottle(): void
    {
        $route = RouteFacade::getRoutes()->match(
            Request::create('/api/public/emergency', 'POST')
        );

        $this->assertContains('throttle:10,1', $route->gatherMiddleware());
    }
}
