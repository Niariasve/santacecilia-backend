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
}
