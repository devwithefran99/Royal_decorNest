<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_login_and_logout(): void
    {
        $this->postJson('/api/customer/register', [
            'name' => 'Rahim',
            'email' => 'rahim@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertCreated()->assertJsonStructure(['customer' => ['id', 'email'], 'token']);

        $token = $this->postJson('/api/customer/login', [
            'email' => 'rahim@example.com',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/customer/me')
            ->assertOk()->assertJsonPath('customer.email', 'rahim@example.com');

        $this->withToken($token)->postJson('/api/customer/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1); // register er token ta baki
    }

    public function test_wrong_password_is_rejected(): void
    {
        Customer::factory()->create(['email' => 'a@example.com']);

        $this->postJson('/api/customer/login', ['email' => 'a@example.com', 'password' => 'wrong-pass'])
            ->assertUnprocessable();
    }

    public function test_me_requires_token(): void
    {
        $this->getJson('/api/customer/me')->assertUnauthorized();
    }

    public function test_admin_session_does_not_count_as_customer(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->getJson('/api/customer/me')
            ->assertUnauthorized();
    }
}
