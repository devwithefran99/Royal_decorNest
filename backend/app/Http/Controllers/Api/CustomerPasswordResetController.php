<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Notifications\PasswordResetCode;
use App\Support\CustomerLogin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * "Forgot password": sendCode emails a 6-digit code, reset swaps it for a new password.
 *
 * The answers never tell whether an account exists. Codes go to the email on the
 * account, also when the customer typed their mobile number (there is no SMS yet).
 */
class CustomerPasswordResetController extends Controller
{
    private const CODE_MINUTES = 10;

    private const MAX_GUESSES = 5;

    private const RESEND_SECONDS = 60;

    private const MAX_CODES_PER_DAY = 8;

    public function sendCode(Request $request): JsonResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:255']], [
            'login.required' => 'Enter your mobile number or email.',
        ]);
        [$field, $value] = CustomerLogin::identify($data['login']);

        $this->limitSending("{$field}:{$value}");

        $customer = $this->account($field, $value);

        if ($customer?->email) {
            // Sent after the answer, so a slower answer does not reveal that the account exists
            defer(fn () => $this->issueCode($customer));
        }

        return response()->json(['resend_after' => self::RESEND_SECONDS]);
    }

    public function reset(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', Password::min(8)],
        ], [
            'login.required' => 'Enter your mobile number or email.',
            'code.required' => 'Enter the 6-digit code.',
        ]);
        [$field, $value] = CustomerLogin::identify($data['login']);

        $customer = $this->account($field, $value);

        if (! $customer || ! $this->useCode($customer, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => ['This code is wrong or has expired. Check it, or ask for a new one.'],
            ]);
        }

        if (! $customer->email_verified_at) {
            // Anyone could have put this email on the account. Its real owner is here now,
            // so older ways in stop working (same rule as in CustomerSocialAuthController).
            $customer->forceFill(['google_id' => null, 'facebook_id' => null, 'email_verified_at' => now()]);
        }
        $customer->forceFill(['password' => $data['password'], 'last_login_at' => now()])->save();
        $customer->tokens()->delete(); // signed out everywhere else

        return response()->json([
            'customer' => $customer->toPublicArray(),
            'token' => $customer->createToken('storefront')->plainTextToken,
        ]);
    }

    /** Customers staff added have no account yet: they register instead. */
    private function account(string $field, string $value): ?Customer
    {
        return Customer::active()->where('is_manual', false)->where($field, $value)->first();
    }

    private function limitSending(string $login): void
    {
        $wait = 'password-code-wait:'.sha1($login);
        $day = 'password-code-day:'.sha1($login);

        if (RateLimiter::tooManyAttempts($day, self::MAX_CODES_PER_DAY)) {
            throw ValidationException::withMessages(['login' => ['Too many codes today. Please message us on WhatsApp for help.']]);
        }
        if (RateLimiter::tooManyAttempts($wait, 1)) {
            throw ValidationException::withMessages(['login' => ['Please wait a minute before asking for another code.']]);
        }

        RateLimiter::hit($wait, self::RESEND_SECONDS);
        RateLimiter::hit($day, 86400);
    }

    private function issueCode(Customer $customer): void
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        RateLimiter::clear($this->guessKey($customer));
        Cache::put($this->codeKey($customer), $this->fingerprint($customer, $code), now()->addMinutes(self::CODE_MINUTES));

        $customer->notify(new PasswordResetCode($code, self::CODE_MINUTES));
    }

    /** True once for the right code. */
    private function useCode(Customer $customer, string $code): bool
    {
        $saved = Cache::get($this->codeKey($customer));

        if (! $saved || RateLimiter::hit($this->guessKey($customer), self::CODE_MINUTES * 60) > self::MAX_GUESSES) {
            return false;
        }

        return hash_equals($saved, $this->fingerprint($customer, $code))
            && Cache::pull($this->codeKey($customer)) === $saved;
    }

    /** Includes the email, so a code stops working when the account's email changes. */
    private function fingerprint(Customer $customer, string $code): string
    {
        return hash_hmac('sha256', "{$customer->id}|{$customer->email}|{$code}", config('app.key'));
    }

    private function codeKey(Customer $customer): string
    {
        return "password-code:{$customer->id}";
    }

    private function guessKey(Customer $customer): string
    {
        return "password-code-guesses:{$customer->id}";
    }
}
