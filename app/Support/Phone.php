<?php

namespace App\Support;

/**
 * Normalizes Jordanian phone numbers to one format (E.164): +962791234567
 * Accepts: 0791234567, 791234567, 00962791234567, +962 79 123 4567, ٠٧٩١٢٣٤٥٦٧ (Arabic digits)
 */
class Phone
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        // Arabic-Indic and Persian digits -> 0-9
        $phone = strtr($phone, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        // Keep digits and a leading +
        $phone = preg_replace('/(?!^\+)[^\d]/', '', trim($phone));

        if (str_starts_with($phone, '00')) {
            $phone = '+'.substr($phone, 2);          // 00962... -> +962...
        } elseif (str_starts_with($phone, '0')) {
            $phone = '+962'.substr($phone, 1);       // 079...   -> +96279...
        } elseif (! str_starts_with($phone, '+')) {
            $phone = '+962'.$phone;                  // 79...    -> +96279...
        }

        return $phone;
    }
}
