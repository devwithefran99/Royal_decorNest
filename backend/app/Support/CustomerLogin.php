<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/** The website's one "Mobile number or email" field: text with "@" is an email, anything else must be a BD mobile number. */
class CustomerLogin
{
    /**
     * @return array{0: 'email'|'phone', 1: string}
     */
    public static function identify(string $login): array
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
}
