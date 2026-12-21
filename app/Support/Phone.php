<?php

namespace App\Support;

class Phone
{
    /** 0712 345 678, +254712345678, 712345678 -> 254712345678 */
    public static function normalize(?string $phone): string
    {
        $p = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($p, '0')) {
            return '254' . substr($p, 1);
        }

        if (preg_match('/^[17]\d{8}$/', $p)) {
            return '254' . $p;
        }

        return $p;
    }
}
