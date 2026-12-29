<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RequestLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_looking_at_pages_does_not_use_up_the_tries_of_a_form(): void
    {
        foreach (range(1, 15) as $page) {
            $this->getJson('/api/seo?path=/shop')->assertOk();
            $this->getJson('/api/catalog')->assertOk();
        }

        // Empty forms: refused for what is missing, not for too many tries
        foreach (['orders', 'orders/track', 'contact', 'newsletter', 'customer/login', 'customer/register'] as $form) {
            $this->postJson("/api/{$form}")->assertUnprocessable();
        }
    }

    public function test_sending_many_orders_is_still_stopped(): void
    {
        foreach (range(1, 5) as $try) {
            $this->postJson('/api/orders')->assertUnprocessable();
        }

        $this->postJson('/api/orders')->assertTooManyRequests();
        $this->postJson('/api/contact')->assertUnprocessable(); // has its own count
    }

    /** Laravel counts all limits without a name together. */
    public function test_every_limit_has_a_name(): void
    {
        $limits = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route): bool => str_starts_with($route->uri(), 'api/'))
            ->flatMap(fn ($route): array => $route->middleware())
            ->filter(fn ($middleware): bool => is_string($middleware) && str_starts_with($middleware, 'throttle:'))
            ->unique();

        $this->assertNotEmpty($limits);
        foreach ($limits as $limit) {
            $this->assertMatchesRegularExpression('/^throttle:\d+,\d+,[a-z-]+$/', $limit);
        }
    }
}
