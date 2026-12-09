<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Normalize Indonesian phone numbers (e.g. 0812... or +62 812...) to 628... format.
     */
    public static function normalize(?string $phone): string
    {
        if ($phone === null) {
            return '';
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public static function normalizeOrNull(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        return $normalized !== '' ? $normalized : null;
    }
}
