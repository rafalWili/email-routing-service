<?php

namespace App\Support;

final class TextSanitizer
{
    public static function header(string $value): string
    {
        $value = self::stripControlAndBidiChars($value);
        $value = preg_split('/\r\n|\r|\n/', $value, 2)[0] ?? '';
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return trim($value);
    }

    public static function body(string $value): string
    {
        return trim(self::stripControlAndBidiChars($value));
    }

    public static function stripControlAndBidiChars(string $value): string
    {
        $value = str_replace("\0", '', $value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        $value = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $value) ?? '';

        return $value;
    }
}
