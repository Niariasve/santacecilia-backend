<?php

namespace App\Services;

class ResidentCedula
{
    /** Ecuadorian national ID: province, third digit and modulo 10 check digit. */
    public static function isValid(string $value): bool
    {
        if (! preg_match('/^[0-9]{10}$/D', $value)) {
            return false;
        }

        $province = (int) substr($value, 0, 2);
        if (! (($province >= 1 && $province <= 24) || $province === 30) || (int) $value[2] >= 6) {
            return false;
        }

        $sum = 0;
        for ($position = 0; $position < 9; $position++) {
            $product = (int) $value[$position] * ($position % 2 === 0 ? 2 : 1);
            $sum += $product > 9 ? $product - 9 : $product;
        }

        return (10 - $sum % 10) % 10 === (int) $value[9];
    }
}
