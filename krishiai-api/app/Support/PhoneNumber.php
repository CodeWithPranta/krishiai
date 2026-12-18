<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Validation pattern for normalized Bangladeshi mobile numbers.
     */
    public const VALIDATION_REGEX = '/^01[3-9]\d{8}$/';

    /**
     * Bengali numerals mapped to their English digit equivalents.
     *
     * @var array<string, string>
     */
    private const BANGLA_DIGITS = [
        '০' => '0',
        '১' => '1',
        '২' => '2',
        '৩' => '3',
        '৪' => '4',
        '৫' => '5',
        '৬' => '6',
        '৭' => '7',
        '৮' => '8',
        '৯' => '9',
    ];

    /**
     * Normalize a Bangladeshi mobile number to the 11-digit local format (01XXXXXXXXX).
     *
     * Bengali numerals are converted to English digits before normalization.
     */
    public static function normalize(string $value): string
    {
        $digits = strtr(trim($value), self::BANGLA_DIGITS);
        $digits = preg_replace('/[\s\-().]+/', '', $digits) ?? '';

        if (str_starts_with($digits, '+880')) {
            return '0'.substr($digits, 4);
        }

        if (str_starts_with($digits, '880') && strlen($digits) === 13) {
            return '0'.substr($digits, 3);
        }

        return $digits;
    }

    /**
     * Determine whether the value is a valid Bangladeshi mobile number.
     */
    public static function isValid(string $value): bool
    {
        return preg_match(self::VALIDATION_REGEX, self::normalize($value)) === 1;
    }

    /**
     * Every stored variant an existing user record may have for the number.
     *
     * @return array<int, string>
     */
    public static function variants(string $value): array
    {
        $normalized = self::normalize($value);

        if (! self::isValid($normalized)) {
            return [$normalized];
        }

        return array_values(array_unique([
            $normalized,
            '+880'.substr($normalized, 1),
            '880'.substr($normalized, 1),
        ]));
    }
}
