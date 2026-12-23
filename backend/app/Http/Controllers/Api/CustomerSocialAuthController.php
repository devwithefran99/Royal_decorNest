<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Socialite\Contracts\User as SocialUser;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * "Continue with Google / Facebook". Signing in and signing up are the same button:
 *
 * 1. redirect  sends the browser to Google/Facebook.
 * 2. callback  they send it back here; we find or create the customer, remember them
 *              in the session and return to the website's account page.
 * 3. finish    the account page collects the login token. The token itself is never
 *              put in a web address, where it could leak through history or logs.
 */
class CustomerSocialAuthController extends Controller
{
    private const PROVIDERS = ['google', 'facebook'];

    private const SESSION_KEY = 'customer_social_login';

    /** Which buttons the website should show: only those with keys in .env. */
    public function providers(): JsonResponse
    {
        return response()->json([
            'providers' => array_values(array_filter(self::PROVIDERS, $this->isConfigured(...))),
        ]);
    }

    public function redirect(string $provider): SymfonyRedirect
    {
        if (! $this->isConfigured($provider)) {
            return $this->backWithError('unavailable');
        }

        return Socialite::driver($provider)->redirect();
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        if (! $this->isConfigured($provider)) {
            return $this->backWithError('unavailable');
        }
        if (! $request->has('code')) {
            return $this->backWithError('cancelled');
        }

        try {
            $result = $this->findOrCreate($provider, Socialite::driver($provider)->user());
        } catch (Throwable $e) {
            report($e);

            return $this->backWithError('failed');
        }

        if (is_string($result)) {
            return $this->backWithError($result);
        }

        $request->session()->put(self::SESSION_KEY, [
            'customer_id' => $result->id,
            'expires_at' => now()->addMinutes(2)->getTimestamp(),
        ]);

        return redirect()->away($this->accountPage(['social' => 'done']));
    }

    /** Works once, and only in the browser that came back from Google/Facebook. */
    public function finish(Request $request): JsonResponse
    {
        $login = $request->session()->pull(self::SESSION_KEY);
        $customer = $login && $login['expires_at'] >= now()->getTimestamp()
            ? Customer::active()->find($login['customer_id'])
            : null;

        if (! $customer) {
            return response()->json(['message' => 'Sign-in expired. Please try again.'], 422);
        }

        $customer->forceFill(['last_login_at' => now()])->save();

        return response()->json([
            'customer' => $customer->toPublicArray(),
            'token' => $customer->createToken('storefront')->plainTextToken,
        ]);
    }

    /** @return Customer|string the customer, or an error code for the website */
    private function findOrCreate(string $provider, SocialUser $social): Customer|string
    {
        $idColumn = "{$provider}_id";
        $customer = Customer::where($idColumn, $social->getId())->first();

        if ($customer) {
            return $customer->isBlocked() ? 'blocked' : $customer;
        }

        $email = $social->getEmail() ? mb_strtolower(trim($social->getEmail())) : null;
        // Google says whether the person proved the email is theirs. Facebook does not say.
        $emailIsProven = $provider === 'google' && ($social->user['email_verified'] ?? false) === true;
        $existing = $email ? Customer::where('email', $email)->first() : null;

        if ($existing?->isBlocked()) {
            return 'blocked';
        }
        if ($existing && ! $existing->is_manual && ! $emailIsProven) {
            return 'email_taken';
        }

        $customer = $existing ?? new Customer(['email' => $email]);

        if ($existing?->is_manual) {
            // Added by staff with an order: same rule as registering, what staff typed is cleared.
            $customer->forceFill(['name' => $this->displayName($social), 'is_manual' => false, 'district' => null, 'area' => null, 'address' => null]);
        } elseif ($existing && ! $existing->email_verified_at) {
            // Anyone could have registered with this email. Its real owner is here now, so
            // every older way into the account stops working. They can set a new password.
            $customer->forceFill(['password' => null, 'google_id' => null, 'facebook_id' => null]);
            $customer->tokens()->delete();
        }

        if (! $existing) {
            $customer->name = $this->displayName($social);
        }

        $customer->forceFill([$idColumn => $social->getId()]);
        if ($emailIsProven) {
            $customer->forceFill(['email_verified_at' => $customer->email_verified_at ?? now()]);
        }
        $customer->save();

        return $customer;
    }

    private function displayName(SocialUser $social): string
    {
        return mb_substr(trim((string) $social->getName()), 0, 100) ?: 'Customer';
    }

    private function isConfigured(string $provider): bool
    {
        return filled(config("services.{$provider}.client_id")) && filled(config("services.{$provider}.client_secret"));
    }

    private function backWithError(string $code): RedirectResponse
    {
        return redirect()->away($this->accountPage(['social_error' => $code]));
    }

    private function accountPage(array $query): string
    {
        return rtrim(config('app.frontend_url'), '/').'/account?'.http_build_query($query);
    }
}
