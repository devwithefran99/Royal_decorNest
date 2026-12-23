<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerProfileTest extends TestCase
{
    use RefreshDatabase;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customer = Customer::factory()->create([
            'name' => 'Rahim Uddin',
            'phone' => '01712345678',
            'email' => 'rahim@example.com',
        ]);
    }

    private function signIn(): string
    {
        $token = $this->customer->createToken('storefront')->plainTextToken;
        $this->withToken($token);

        return $token;
    }

    private function profile(array $changes = []): array
    {
        return [...['name' => 'Rahim Uddin', 'phone' => '01712345678', 'email' => 'rahim@example.com'], ...$changes];
    }

    public function test_name_can_be_changed_without_password(): void
    {
        $this->signIn();

        $this->patchJson('/api/customer/profile', $this->profile(['name' => 'Rahim Ahmed']))
            ->assertOk()->assertJsonPath('customer.name', 'Rahim Ahmed');

        $this->assertNotNull($this->customer->fresh()->email_verified_at);
    }

    public function test_changing_mobile_or_email_needs_the_current_password(): void
    {
        $this->signIn();
        $changes = $this->profile(['phone' => '+88 ০১৮১২-৩৪৫৬৭৮', 'email' => 'New@Example.com']);

        $this->patchJson('/api/customer/profile', $changes)
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->patchJson('/api/customer/profile', [...$changes, 'current_password' => 'wrong-pass'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertSame('01712345678', $this->customer->fresh()->phone);

        $this->patchJson('/api/customer/profile', [...$changes, 'current_password' => 'password'])
            ->assertOk()
            ->assertJsonPath('customer.phone', '01812345678')
            ->assertJsonPath('customer.email', 'new@example.com');
        $this->assertNull($this->customer->fresh()->email_verified_at);
    }

    public function test_mobile_and_email_of_another_account_are_rejected(): void
    {
        Customer::factory()->create(['phone' => '01912345678', 'email' => 'taken@example.com']);
        $this->signIn();

        $this->patchJson('/api/customer/profile', $this->profile(['phone' => '01912345678', 'current_password' => 'password']))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->patchJson('/api/customer/profile', $this->profile(['email' => 'Taken@example.com', 'current_password' => 'password']))
            ->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_mobile_must_be_valid_and_one_contact_must_remain(): void
    {
        $this->signIn();

        $this->patchJson('/api/customer/profile', $this->profile(['phone' => '12345', 'current_password' => 'password']))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->patchJson('/api/customer/profile', $this->profile(['phone' => '', 'email' => '', 'current_password' => 'password']))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->patchJson('/api/customer/profile', $this->profile(['email' => '', 'current_password' => 'password']))
            ->assertOk()->assertJsonPath('customer.email', null);
    }

    public function test_address_can_be_saved_and_removed(): void
    {
        $this->signIn();

        $this->putJson('/api/customer/address', ['district' => 'Dhaka'])
            ->assertUnprocessable()->assertJsonValidationErrors(['area', 'address']);

        $this->putJson('/api/customer/address', ['district' => 'Dhaka', 'area' => 'Mugda', 'address' => 'House 1, Road 2'])
            ->assertOk()->assertJsonPath('customer.area', 'Mugda');
        $this->getJson('/api/customer/me')->assertJsonPath('customer.address', 'House 1, Road 2');

        $this->putJson('/api/customer/address', ['district' => null, 'area' => null, 'address' => null])
            ->assertOk()->assertJsonPath('customer.district', null);
    }

    public function test_changing_password_signs_out_other_devices_only(): void
    {
        $this->customer->createToken('storefront');
        $this->signIn();

        $this->putJson('/api/customer/password', ['current_password' => 'wrong-pass', 'password' => 'new-secret'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/api/customer/password', ['current_password' => 'password', 'password' => 'short'])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertSame(2, $this->customer->tokens()->count());

        $this->putJson('/api/customer/password', ['current_password' => 'password', 'password' => 'new-secret'])->assertOk();

        $this->assertTrue(Hash::check('new-secret', $this->customer->fresh()->password));
        $this->assertSame(1, $this->customer->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/customer/me')->assertOk();
    }

    public function test_updates_require_sign_in(): void
    {
        $this->patchJson('/api/customer/profile', $this->profile())->assertUnauthorized();
        $this->putJson('/api/customer/address', [])->assertUnauthorized();
        $this->putJson('/api/customer/password', [])->assertUnauthorized();
    }
}
