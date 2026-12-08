<?php

namespace App\Support;

class SafeCssSanitizer
{
    /**
     * Sanitize custom CSS intended for inline <style> injection.
     *
     * Strips null bytes/control characters, iteratively decodes ASCII CSS escapes,
     * removes HTML tags and every '<' character so HTML5 RAWTEXT mode cannot break out
     * via nested payloads like "</st</styleyle>", strips CSS block comments to prevent
     * token splitting, and removes scriptable CSS directives.
     */
    public static function clean(?string $css): string
    {
        if ($css === null) {
            return '';
        }

        $cleaned = trim(str_replace("\0", '', $css));
        if ($cleaned === '') {
            return '';
        }

        // Strip ASCII control characters except tab, LF, and CR
        $cleaned = preg_replace('/[\x01-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $cleaned) ?? '';

        // Decode printable ASCII CSS hex escapes (\6a, \00003c) and backslash-escaped ASCII letters
        // before running HTML-breakout and keyword filters so obfuscated payloads cannot evade.
        $cleaned = preg_replace_callback('/\\\\([0-9a-fA-F]{1,6})\s?/', static function (array $matches): string {
            $codePoint = hexdec($matches[1]);
            if ($codePoint >= 0x20 && $codePoint <= 0x7E) {
                return chr((int) $codePoint);
            }

            return $matches[0];
        }, $cleaned) ?? '';

        $cleaned = preg_replace('/\\\\([a-zA-Z])/i', '$1', $cleaned) ?? '';

        // Iteratively remove HTML/XML tag sequences so nested </st</styleyle> collapses cleanly
        do {
            $previous = $cleaned;
            $cleaned = preg_replace('/<\s*\/?\s*[a-zA-Z!][^>]*>?/', '', $cleaned) ?? '';
        } while ($cleaned !== $previous);

        // Unconditionally strip any leftover '<' byte so HTML5 RAWTEXT <style> cannot close
        $cleaned = str_replace('<', '', $cleaned);

        // Strip CSS comments that can split dangerous tokens like java/*comment*/script:
        do {
            $previous = $cleaned;
            $cleaned = preg_replace('/\/\*.*?\*\//s', '', $cleaned) ?? '';
        } while ($cleaned !== $previous);

        // Strip dangerous directives / scriptable CSS URL schemes iteratively
        $patterns = [
            '/@import\b[^;\r\n]*(?:;|$)/i',
            '/expression\s*\(/i',
            '/javascript\s*:/i',
            '/vbscript\s*:/i',
            '/data\s*:\s*text\s*\/\s*html/i',
            '/-moz-binding\s*:[^;\r\n]*(?:;|$)/i',
            '/behavior\s*:[^;\r\n]*(?:;|$)/i',
        ];

        do {
            $previous = $cleaned;
            foreach ($patterns as $pattern) {
                $cleaned = preg_replace($pattern, '', $cleaned) ?? '';
            }
        } while ($cleaned !== $previous);

        return trim($cleaned);
    }

    /**
     * Allowlist-sanitize font family names interpolated into Google Fonts URLs and --font-sans.
     */
    public static function cleanFontFamily(?string $fontFamily, string $fallback = 'Inter'): string
    {
        $sanitized = preg_replace('/[^A-Za-z0-9 _-]/', '', (string) $fontFamily) ?? '';
        $sanitized = trim(preg_replace('/\s+/', ' ', $sanitized) ?? '');

        return $sanitized !== '' ? $sanitized : $fallback;
    }
}
