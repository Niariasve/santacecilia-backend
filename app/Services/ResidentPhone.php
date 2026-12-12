<?php

namespace App\Services;

class ResidentPhone
{
    public static function normalize(string $value): ?string
    {
        $phone = preg_replace('/[\s().-]+/', '', $value);
        if (preg_match('/^09[0-9]{8}$/D', $phone)) {
            $phone = '+593'.substr($phone, 1);
        }

        return preg_match('/^\+[1-9][0-9]{7,14}$/D', $phone) ? $phone : null;
    }

    /** SMS goes only to Ecuadorian mobiles to keep costs bounded. */
    public static function isEcuadorianMobile(string $normalized): bool
    {
        return preg_match('/^\+5939[0-9]{8}$/D', $normalized) === 1;
    }
}
