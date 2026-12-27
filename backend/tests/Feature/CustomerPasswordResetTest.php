<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Notifications\PasswordResetCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomerPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_customer_sets_a_new_password_with_the_emailed_code(): void
    {
        $customer = $this->customer();
        $oldToken = $customer->createToken('storefront')->plainTextToken;

        $token = $this->reset('Rahim@Example.com', $this->requestCode($customer, 'Rahim@Example.com'))
            ->assertOk()->assertJsonPath('customer.id', $customer->id)->json('token');

        $this->withToken($token)->getJson('/api/customer/me')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/customer/me')->assertUnauthorized();
        $this->postJson('/api/customer/login', ['login' => 'rahim@example.com', 'password' => 'password'])->assertUnprocessable();
        $this->postJson('/api/customer/login', ['login' => 'rahim@example.com', 'password' => 'new-secret'])->assertOk();
    }

    public function test_mobile_number_sends_the_code_to_the_email_on_the_account(): void
    {
        $customer = $this->customer();

        $this->reset('01712345678', $this->requestCode($customer, '+88 01712-345678'))->assertOk();
    }

    public function test_answer_is_the_same_when_no_code_can_be_sent(): void
    {
        $this->customer();
        Customer::factory()->create(['phone' => '01811111111', 'email' => null]);
        Customer::factory()->create(['email' => 'blocked@example.com'])->block();
        Customer::factory()->create(['email' => 'staff@example.com'])->forceFill(['is_manual' => true, 'password' => null])->save();

        $real = $this->sendCode('rahim@example.com')->assertOk()->json();
        Notification::assertCount(1);

        foreach (['01811111111', 'blocked@example.com', 'staff@example.com', 'nobody@example.com'] as $login) {
            $this->travel(2)->minutes();
            $this->assertSame($real, $this->sendCode($login)->assertOk()->json());
            $this->reset($login, '123456')->assertJsonValidationErrors('code');
        }
        Notification::assertCount(1);
    }

    public function test_code_works_only_once(): void
    {
        $customer = $this->customer();
        $code = $this->requestCode($customer, 'rahim@example.com');

        $this->reset('rahim@example.com', $code)->assertOk();
        $this->reset('rahim@example.com', $code)->assertJsonValidationErrors('code');
    }

    public function test_code_expires(): void
    {
        $code = $this->requestCode($this->customer(), 'rahim@example.com');

        $this->travel(11)->minutes();
        $this->reset('rahim@example.com', $code)->assertJsonValidationErrors('code');
    }

    public function test_code_stops_working_after_five_wrong_guesses(): void
    {
        $customer = $this->customer();
        $code = $this->requestCode($customer, 'rahim@example.com');
        $wrong = $code === '111111' ? '222222' : '111111';

        foreach (range(1, 5) as $try) {
            $this->reset('rahim@example.com', $wrong)->assertJsonValidationErrors('code');
        }
        $this->reset('rahim@example.com', $code)->assertJsonValidationErrors('code');

        $this->travel(2)->minutes();
        $this->reset('rahim@example.com', $this->requestCode($customer, 'rahim@example.com'))->assertOk();
    }

    public function test_code_stops_working_when_the_email_changes(): void
    {
        $customer = $this->customer();
        $code = $this->requestCode($customer, '01712345678');
        $customer->update(['email' => 'other@example.com']);

        $this->reset('01712345678', $code)->assertJsonValidationErrors('code');
    }

    public function test_short_password_does_not_use_up_the_code(): void
    {
        $code = $this->requestCode($this->customer(), 'rahim@example.com');

        $this->reset('rahim@example.com', $code, 'short')->assertJsonValidationErrors('password');
        $this->reset('rahim@example.com', $code)->assertOk();
    }

    public function test_sending_is_limited_per_minute_and_per_day(): void
    {
        $this->customer();

        $this->sendCode('rahim@example.com')->assertOk();
        $this->sendCode('rahim@example.com')->assertJsonValidationErrors('login');

        foreach (range(2, 8) as $n) {
            $this->travel(2)->minutes();
            $this->sendCode('rahim@example.com')->assertOk();
        }
        $this->travel(2)->minutes();
        $this->sendCode('rahim@example.com')->assertJsonValidationErrors('login');
        Notification::assertCount(8);
    }

    public function test_unproven_email_loses_older_social_logins_and_becomes_proven(): void
    {
        $customer = $this->customer();
        $customer->forceFill(['email_verified_at' => null, 'google_id' => 'g-1'])->save();

        $this->reset('rahim@example.com', $this->requestCode($customer, 'rahim@example.com'))->assertOk();

        $customer->refresh();
        $this->assertNull($customer->google_id);
        $this->assertNotNull($customer->email_verified_at);
    }

    public function test_email_shows_the_code(): void
    {
        $html = (string) (new PasswordResetCode('048213', 10))->toMail($this->customer())->render();

        $this->assertStringContainsString('048213', $html);
        $this->assertStringContainsString('10 minutes', $html);
    }

    private function customer(): Customer
    {
        return Customer::factory()->create(['email' => 'rahim@example.com', 'phone' => '01712345678']);
    }

    private function sendCode(string $login): TestResponse
    {
        return $this->postJson('/api/customer/password/code', ['login' => $login]);
    }

    private function requestCode(Customer $customer, string $login): string
    {
        $this->sendCode($login)->assertOk();

        return Notification::sent($customer, PasswordResetCode::class)->last()->code;
    }

    private function reset(string $login, string $code, string $password = 'new-secret'): TestResponse
    {
        return $this->postJson('/api/customer/password/reset', compact('login', 'code', 'password'));
    }
}
