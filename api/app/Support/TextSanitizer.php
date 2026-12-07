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

    /**
     * Short subject for email: sanitized header, max 200 chars.
     * Rejects Cyrillic / non-Latin scripts so LLM cannot emit UA/RU titles.
     */
    public static function polishSubject(string $value): ?string
    {
        $value = mb_substr(self::header($value), 0, 200);
        if ($value === '') {
            return null;
        }

        // Letters must be Latin (incl. Polish diacritics); digits/punct/spaces OK.
        if (preg_match('/\p{Cyrillic}|\p{Greek}|\p{Arabic}|\p{Han}|\p{Hiragana}|\p{Katakana}/u', $value)) {
            return null;
        }

        if (! preg_match('/^[\p{Latin}\p{N}\p{P}\p{Zs}]+$/u', $value)) {
            return null;
        }

        return $value;
    }
}
