<?php

namespace App\Support;

class CustomerIdentity
{
    public static function nameKey(?string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', (string) $name));

        return mb_strtolower($name);
    }

    public static function mobileKey(?string $mobile): string
    {
        $digits = preg_replace('/\D/', '', (string) $mobile);

        if (str_starts_with($digits, '880')) {
            $rest = substr($digits, 3);
            if (strlen($rest) === 11) {
                return $rest;
            }
            if (strlen($rest) === 10) {
                return '0' . $rest;
            }
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '1')) {
            return '0' . $digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return $digits;
        }

        return $digits;
    }
}
