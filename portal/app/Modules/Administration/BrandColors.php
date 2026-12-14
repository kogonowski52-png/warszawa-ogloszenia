<?php

namespace App\Modules\Administration;

use Illuminate\Validation\ValidationException;

final class BrandColors
{
    public const LABELS = ['navy' => 'Granat marki', 'blue' => 'Kolor dodatkowy', 'gold-ink' => 'Kolor akcentu'];

    /**
     * @param  array<string,string|null>  $input
     * @return array<string,string>
     */
    public static function validated(array $input): array
    {
        $colors = array_filter($input, 'is_string');
        foreach ($colors as $name => $value) {
            if (! isset(self::LABELS[$name]) || ! preg_match('/\A#[0-9a-f]{6}\z/i', $value)
                || (1.05 / (self::luminance($value) + .05)) < 4.5) {
                throw ValidationException::withMessages(['colors.'.$name => 'Wybierz kolor o kontraście z bielą co najmniej 4,5:1.']);
            }
        }

        return $colors;
    }

    private static function luminance(string $hex): float
    {
        [$red, $green, $blue] = array_map(static function (string $pair): float {
            $channel = hexdec($pair) / 255;

            return $channel <= .04045 ? $channel / 12.92 : (($channel + .055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return .2126 * $red + .7152 * $green + .0722 * $blue;
    }
}
