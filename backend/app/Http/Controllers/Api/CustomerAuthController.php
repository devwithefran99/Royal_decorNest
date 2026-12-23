<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/**
 * Website sign-up / sign-in. The form has one "Mobile number or email" field
 * (`login`): text with "@" is an email, anything else must be a BD mobile number.
 */
class CustomerAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', Password::min(8)],
        ], [
            'login.required' => 'Enter your mobile number or email.',
        ]);

        [$field, $value] = $this->identify($data['login']);

        $existing = Customer::where($field, $value)->first();

        if ($existing?->is_manual && ! $existing->isBlocked()) {
            return $this->claim($existing, $data);
        }

        if ($existing) {
            throw ValidationException::withMessages([
                'login' => [$field === 'phone'
                    ? 'An account with this mobile number already exists. Try signing in.'
                    : 'An account with this email already exists. Try signing in.'],
            ]);
        }

        $customer = Customer::create([
            'name' => trim($data['name']),
            $field => $value,
            'password' => $data['password'],
        ]);
        $customer->forceFill(['last_login_at' => now()])->save();

        return $this->signedIn($customer, 201);
    }

    /**
     * Staff added this customer with an order; now they make their own account.
     * We have not checked that the number is really theirs, so what staff typed
     * (address) is cleared instead of shown to them.
     */
    private function claim(Customer $customer, array $data): JsonResponse
    {
        $customer->forceFill([
            'name' => trim($data['name']),
            'password' => $data['password'],
            'is_manual' => false,
            'district' => null,
            'area' => null,
            'address' => null,
            'last_login_at' => now(),
        ])->save();

        return $this->signedIn($customer, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Enter your mobile number or email.',
        ]);

        [$field, $value] = $this->identify($data['login']);
        $customer = Customer::where($field, $value)->first();

        if (! $customer?->password || ! Hash::check($data['password'], $customer->password)) {
            throw ValidationException::withMessages([
                'login' => ['The mobile number/email or password is incorrect.'],
            ]);
        }

        if ($customer->isBlocked()) {
            throw ValidationException::withMessages([
                'login' => ['This account has been blocked. Please contact us for help.'],
            ]);
        }

        $customer->forceFill(['last_login_at' => now()])->save();

        return $this->signedIn($customer);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['customer' => $request->user('customer')->toPublicArray()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user('customer')->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out']);
    }

    /**
     * @return array{0: 'email'|'phone', 1: string}
     */
    private function identify(string $login): array
    {
        $login = trim($login);

        if (str_contains($login, '@')) {
            if (! filter_var($login, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['login' => ['Enter a valid email address.']]);
            }

            return ['email', mb_strtolower($login)];
        }

        $phone = Phone::normalize($login);

        if (! $phone) {
            throw ValidationException::withMessages([
                'login' => ['Enter a valid mobile number, like 01712345678, or an email.'],
            ]);
        }

        return ['phone', $phone];
    }

    private function signedIn(Customer $customer, int $status = 200): JsonResponse
    {
        return response()->json([
            'customer' => $customer->toPublicArray(),
            'token' => $customer->createToken('storefront')->plainTextToken,
        ], $status);
    }
}
