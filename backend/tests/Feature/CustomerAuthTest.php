<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_with_mobile_number_then_login_and_logout(): void
    {
        $this->postJson('/api/customer/register', [
            'name' => 'Rahim Uddin',
            'login' => '+88 01712-345678',
            'password' => 'secret123',
        ])->assertCreated()
            ->assertJsonPath('customer.phone', '01712345678')
            ->assertJsonPath('customer.email', null)
            ->assertJsonStructure(['customer' => ['id', 'name', 'phone', 'email', 'created_at'], 'token']);

        $token = $this->postJson('/api/customer/login', [
            'login' => '01712345678',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $this->withToken($token)->getJson('/api/customer/me')
            ->assertOk()->assertJsonPath('customer.name', 'Rahim Uddin')
            ->assertJsonMissingPath('customer.password');

        $this->withToken($token)->postJson('/api/customer/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 1); // the register token remains
    }

    public function test_customer_can_register_with_email(): void
    {
        $this->postJson('/api/customer/register', [
            'name' => 'Karim',
            'login' => 'Karim@Example.com',
            'password' => 'secret123',
        ])->assertCreated()->assertJsonPath('customer.email', 'karim@example.com');

        $this->postJson('/api/customer/login', ['login' => 'karim@example.com', 'password' => 'secret123'])->assertOk();
    }

    public function test_bangla_digit_mobile_number_is_normalized(): void
    {
        $this->postJson('/api/customer/register', [
            'name' => 'Rahim',
            'login' => '০১৭১২৩৪৫৬৭৮',
            'password' => 'secret123',
        ])->assertCreated()->assertJsonPath('customer.phone', '01712345678');
    }

    public function test_duplicate_mobile_number_is_rejected(): void
    {
        Customer::factory()->create(['phone' => '01712345678']);

        $this->postJson('/api/customer/register', [
            'name' => 'Rahim',
            'login' => '01712345678',
            'password' => 'secret123',
        ])->assertUnprocessable()->assertJsonValidationErrors('login');
    }

    public function test_invalid_mobile_number_is_rejected(): void
    {
        $this->postJson('/api/customer/register', [
            'name' => 'Rahim',
            'login' => '12345',
            'password' => 'secret123',
        ])->assertUnprocessable()->assertJsonValidationErrors('login');
    }

    public function test_wrong_password_is_rejected(): void
    {
        Customer::factory()->create(['email' => 'a@example.com']);

        $this->postJson('/api/customer/login', ['login' => 'a@example.com', 'password' => 'wrong-pass'])
            ->assertUnprocessable()->assertJsonValidationErrors('login');
    }

    public function test_blocked_customer_cannot_login_and_is_signed_out(): void
    {
        $customer = Customer::factory()->create(['phone' => '01812345678']);
        $token = $customer->createToken('storefront')->plainTextToken;

        $customer->block('Fake orders');

        $this->withToken($token)->getJson('/api/customer/me')->assertUnauthorized();
        $this->postJson('/api/customer/login', ['login' => '01812345678', 'password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('login');

        $customer->unblock();
        $this->postJson('/api/customer/login', ['login' => '01812345678', 'password' => 'password'])->assertOk();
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
