<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialUser;
use Tests\TestCase;

class CustomerSocialAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.frontend_url' => 'https://shop.test',
            'services.google.client_id' => 'gid', 'services.google.client_secret' => 'gsecret',
            'services.facebook.client_id' => 'fid', 'services.facebook.client_secret' => 'fsecret',
        ]);
    }

    private function comeBackFrom(string $provider, array $user)
    {
        $user += ['id' => '1001', 'name' => 'Rahim Uddin', 'email' => 'rahim@example.com', 'email_verified' => true];
        $social = (new SocialUser)->setRaw($user)->map(['id' => $user['id'], 'name' => $user['name'], 'email' => $user['email']]);
        Socialite::shouldReceive('driver->user')->andReturn($social);

        return $this->get("/api/customer/social/{$provider}/callback?code=abc&state=xyz");
    }

    private function assertSignedIn($response): void
    {
        $response->assertRedirect('https://shop.test/account?social=done');
    }

    public function test_only_configured_providers_are_listed(): void
    {
        config(['services.facebook.client_secret' => null]);

        $this->getJson('/api/customer/social/providers')->assertOk()->assertExactJson(['providers' => ['google']]);
        $this->get('/api/customer/social/facebook')->assertRedirect('https://shop.test/account?social_error=unavailable');
        $this->get('/api/customer/social/twitter')->assertNotFound();
    }

    public function test_redirect_goes_to_google_with_a_state(): void
    {
        $url = $this->get('/api/customer/social/google')->assertRedirect()->headers->get('Location');

        $this->assertStringStartsWith('https://accounts.google.com/', $url);
        $this->assertStringContainsString('state=', $url);
        $this->assertStringContainsString(urlencode('/api/customer/social/google/callback'), $url);
    }

    public function test_new_customer_signs_up_and_collects_the_token_once(): void
    {
        $this->assertSignedIn($this->comeBackFrom('google', []));

        $token = $this->postJson('/api/customer/social/finish')->assertOk()
            ->assertJsonPath('customer.email', 'rahim@example.com')
            ->assertJsonPath('customer.has_password', false)
            ->json('token');
        $this->withToken($token)->getJson('/api/customer/me')->assertOk()->assertJsonPath('customer.name', 'Rahim Uddin');

        $this->postJson('/api/customer/social/finish')->assertUnprocessable();
        $this->assertNotNull(Customer::sole()->email_verified_at);
    }

    public function test_finish_expires(): void
    {
        $this->comeBackFrom('google', []);
        $this->travel(3)->minutes();

        $this->postJson('/api/customer/social/finish')->assertUnprocessable();
    }

    public function test_returning_customer_is_found_by_id_even_after_changing_email(): void
    {
        $customer = Customer::factory()->create(['email' => 'new@example.com']);
        $customer->forceFill(['facebook_id' => '1001'])->save();

        $this->assertSignedIn($this->comeBackFrom('facebook', ['email' => 'old@example.com']));
        $this->assertDatabaseCount('customers', 1);
    }

    public function test_facebook_without_email_works(): void
    {
        $this->assertSignedIn($this->comeBackFrom('facebook', ['email' => null]));
        $this->assertDatabaseHas('customers', ['facebook_id' => '1001', 'email' => null]);
    }

    public function test_google_joins_an_account_with_a_verified_email_and_keeps_its_password(): void
    {
        $customer = Customer::factory()->create(['email' => 'rahim@example.com']);

        $this->assertSignedIn($this->comeBackFrom('google', []));
        $customer->refresh();
        $this->assertSame('1001', $customer->google_id);
        $this->assertNotNull($customer->password);
    }

    public function test_google_owner_takes_over_an_account_someone_registered_with_their_email(): void
    {
        $customer = Customer::factory()->create(['email' => 'rahim@example.com', 'email_verified_at' => null]);
        $token = $customer->createToken('storefront')->plainTextToken;

        $this->assertSignedIn($this->comeBackFrom('google', []));

        $this->withToken($token)->getJson('/api/customer/me')->assertUnauthorized();
        $this->postJson('/api/customer/login', ['login' => 'rahim@example.com', 'password' => 'password'])->assertUnprocessable();
    }

    public function test_unproven_email_cannot_open_an_existing_account(): void
    {
        $customer = Customer::factory()->create(['email' => 'rahim@example.com']);

        $this->comeBackFrom('facebook', [])->assertRedirect('https://shop.test/account?social_error=email_taken');
        $this->assertNull($customer->refresh()->facebook_id);
        $this->postJson('/api/customer/social/finish')->assertUnprocessable();
    }

    public function test_unverified_google_email_cannot_open_an_existing_account(): void
    {
        $customer = Customer::factory()->create(['email' => 'rahim@example.com']);

        $this->comeBackFrom('google', ['email_verified' => false])->assertRedirect('https://shop.test/account?social_error=email_taken');
        $this->assertNull($customer->refresh()->google_id);
    }

    public function test_customer_added_by_staff_becomes_a_real_account_without_the_staff_address(): void
    {
        $customer = Customer::factory()->create(['email' => 'rahim@example.com', 'address' => 'House 1, Road 2']);
        $customer->forceFill(['is_manual' => true, 'password' => null])->save();

        $this->assertSignedIn($this->comeBackFrom('google', []));
        $this->assertFalse($customer->refresh()->is_manual);
        $this->assertNull($customer->address);
    }

    public function test_blocked_customer_cannot_sign_in(): void
    {
        $customer = Customer::factory()->create(['email' => 'rahim@example.com']);
        $customer->block();

        $this->comeBackFrom('google', [])->assertRedirect('https://shop.test/account?social_error=blocked');
    }

    public function test_cancelled_and_forged_returns_go_back_with_an_error(): void
    {
        $this->get('/api/customer/social/google/callback?error=access_denied')
            ->assertRedirect('https://shop.test/account?social_error=cancelled');

        Socialite::shouldReceive('driver->user')->andThrow(new InvalidStateException);
        $this->get('/api/customer/social/google/callback?code=abc&state=wrong')
            ->assertRedirect('https://shop.test/account?social_error=failed');
    }

    public function test_customer_without_password_can_add_a_mobile_and_set_a_password(): void
    {
        $customer = Customer::factory()->create(['email' => null, 'phone' => null, 'password' => null]);
        $customer->forceFill(['facebook_id' => '1001'])->save();
        $this->withToken($customer->createToken('storefront')->plainTextToken);

        $this->patchJson('/api/customer/profile', ['name' => 'Rahim'])->assertOk();
        $this->patchJson('/api/customer/profile', ['name' => 'Rahim', 'phone' => '01712345678'])->assertOk();
        $this->putJson('/api/customer/password', ['password' => 'secret123'])->assertOk()->assertJsonPath('customer.has_password', true);
        // From now on the current password is needed again
        $this->putJson('/api/customer/password', ['password' => 'another123'])->assertJsonValidationErrors('current_password');
    }
}
