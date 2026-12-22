<?php

namespace App\Support;

use InvalidArgumentException;

final class PhoneNumber
{
    /** Returns 2547XXXXXXXX or 2541XXXXXXXX, or null when the input is not a Kenyan mobile number. */
    public static function tryNormalise(string $input): ?string
    {
        $compact = preg_replace('/[\s\-().]+/', '', $input) ?? '';

        if (preg_match('/^(?:\+?254|0)?([17]\d{8})$/D', $compact, $parts) !== 1) {
            return null;
        }

        return '254'.$parts[1];
    }

    public static function normalise(string $input): string
    {
        return self::tryNormalise($input)
            ?? throw new InvalidArgumentException('Not a valid Kenyan mobile number.');
    }

    /** For application logs: keeps the prefix and the last three digits. */
    public static function mask(string $input): string
    {
        $phone = self::tryNormalise($input);

        return $phone === null ? '***' : substr($phone, 0, 4).'*****'.substr($phone, -3);
    }
}
