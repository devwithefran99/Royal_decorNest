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

/** The signed-in customer updates their own details, address and password. */
class CustomerProfileController extends Controller
{
    /** Mobile and email are used to sign in, so changing either needs the current password (if they have one). */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'current_password' => ['nullable', 'string'],
        ]);

        /** @var Customer $customer */
        $customer = $request->user('customer');
        $email = isset($data['email']) ? mb_strtolower($data['email']) : null;
        $phone = Phone::normalize($data['phone'] ?? null);

        if (isset($data['phone']) && ! $phone) {
            $this->fail('phone', 'Enter a valid mobile number, like 01712345678.');
        }
        if (! $phone && ! $email && ! $customer->hasSocialLogin()) {
            $this->fail('phone', 'Keep a mobile number or an email, you need one to sign in.');
        }

        $customer->fill(['name' => $data['name'], 'phone' => $phone, 'email' => $email]);

        if ($customer->isDirty(['phone', 'email'])) {
            $this->confirmPassword($customer, $data['current_password'] ?? null);

            if ($phone && $this->isTaken($customer, 'phone', $phone)) {
                $this->fail('phone', 'Another account already uses this mobile number.');
            }
            if ($email && $this->isTaken($customer, 'email', $email)) {
                $this->fail('email', 'Another account already uses this email.');
            }
            if ($customer->isDirty('email')) {
                $customer->forceFill(['email_verified_at' => null]);
            }
        }

        $customer->save();

        return $this->updated($customer);
    }

    /** Send all three fields, or none of them to remove the saved address. */
    public function updateAddress(Request $request): JsonResponse
    {
        $data = $request->validate([
            'district' => ['nullable', 'required_with:area,address', 'string', 'max:50'],
            'area' => ['nullable', 'required_with:district,address', 'string', 'min:2', 'max:100'],
            'address' => ['nullable', 'required_with:district,area', 'string', 'min:6', 'max:500'],
        ], [
            'district.required_with' => 'Choose your district.',
            'area.required_with' => 'Enter your area or thana.',
            'address.required_with' => 'Enter your house, road and a nearby landmark.',
            'address.min' => 'Enter your house, road and a nearby landmark.',
        ]);

        $customer = $request->user('customer');
        $customer->update([
            'district' => $data['district'] ?? null,
            'area' => $data['area'] ?? null,
            'address' => $data['address'] ?? null,
        ]);

        return $this->updated($customer);
    }

    /** Also sets the first password after a Google/Facebook sign-up. Signs out every other device. */
    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['nullable', 'string'],
            'password' => ['required', 'string', Password::min(8)],
        ]);

        $customer = $request->user('customer');
        $this->confirmPassword($customer, $data['current_password'] ?? null);

        $customer->update(['password' => $data['password']]);
        $customer->tokens()->whereKeyNot($customer->currentAccessToken()->getKey())->delete();

        return $this->updated($customer);
    }

    private function confirmPassword(Customer $customer, ?string $password): void
    {
        // Signed up with Google/Facebook and never set a password: nothing to check
        if (! $customer->password) {
            return;
        }
        if (! $password) {
            $this->fail('current_password', 'Enter your current password to save this change.');
        }
        if (! Hash::check($password, $customer->password)) {
            $this->fail('current_password', 'Your current password is incorrect.');
        }
    }

    private function isTaken(Customer $customer, string $field, string $value): bool
    {
        return Customer::where($field, $value)->whereKeyNot($customer->id)->exists();
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }

    private function updated(Customer $customer): JsonResponse
    {
        return response()->json(['customer' => $customer->toPublicArray()]);
    }
}
