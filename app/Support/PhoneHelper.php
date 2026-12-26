<?php

namespace App\Support;

/** Helper normalisasi nomor WhatsApp ke format angka berawalan `62` (D7). */
class PhoneHelper
{
    public static function normalizeWhatsapp(string $input): string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '62')) {
            return $digits;
        }

        return '62'.$digits;
    }
}
