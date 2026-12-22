<?php

namespace App\Support;

/**
 * Bangladeshi mobile numbers. Same rules as the storefront's
 * toEnDigits + isValidBdPhone (frontend/src/lib/format.js).
 */
class Phone
{
    /** "+88 ০১৭১২-৩৪৫৬৭৮" → "01712345678", or null when it is not a valid BD mobile number. */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = strtr($value, ['০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4', '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9']);
        $digits = preg_replace('/[\s\-().]/', '', $digits);
        $digits = preg_replace('/^(\+?88)(?=01)/', '', $digits);

        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }

    /** "01712345678" → "8801712345678" (for wa.me links). */
    public static function toInternational(?string $phone): string
    {
        return '88'.ltrim((string) $phone, '+');
    }

    /** "01712345678" → "01712-345678", easier to read aloud. */
    public static function format(?string $phone): ?string
    {
        return $phone && strlen($phone) === 11 ? substr($phone, 0, 5).'-'.substr($phone, 5) : $phone;
    }
}
