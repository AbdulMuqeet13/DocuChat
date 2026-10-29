<?php

namespace App\Services\Branding;

final class ColorContrast
{
    /**
     * Return the text color (dark or white) with the better WCAG contrast against the given hex background.
     */
    public static function foregroundFor(string $hexColor): string
    {
        $hex = ltrim($hexColor, '#');

        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return '#ffffff';
        }

        $channels = array_map(function (string $pair): float {
            $value = hexdec($pair) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));

        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        $contrastWithWhite = 1.05 / ($luminance + 0.05);
        $contrastWithDark = ($luminance + 0.05) / 0.05;

        return $contrastWithWhite >= $contrastWithDark ? '#ffffff' : '#0f172a';
    }
}
