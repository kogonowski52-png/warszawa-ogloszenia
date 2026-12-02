<?php

namespace App\Modules\Listings;

final class ListingPrice
{
    public static function parse(string $value): ?int
    {
        $value = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim($value));
        if (! preg_match('/\A[0-9]{1,7}(?:\.[0-9]{1,2})?\z/D', $value)) {
            return null;
        }
        [$zlotys, $grosze] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $zlotys * 100) + (int) str_pad($grosze, 2, '0', STR_PAD_RIGHT);
    }

    public static function format(int $price): string
    {
        $whole = number_format(intdiv($price, 100), 0, ',', ' ');
        $fraction = $price % 100;

        return $whole.($fraction === 0 ? '' : ','.str_pad((string) $fraction, 2, '0', STR_PAD_LEFT)).' zł';
    }

    public static function input(?int $price): string
    {
        return $price === null ? '' : intdiv($price, 100).','.str_pad((string) ($price % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function label(string $mode, ?int $from, ?int $to): string
    {
        if (in_array($mode, ['free', 'quote', 'swap'], true)) {
            return (string) config('listings.price_modes.'.$mode);
        }
        if ($from === null) {
            return 'Do uzgodnienia';
        }
        $amount = self::format($from);

        return match ($mode) {
            'negotiable' => $amount.' · do negocjacji',
            'from' => 'od '.$amount,
            'range' => $amount.' – '.self::format($to ?? $from),
            'hour' => $amount.' / godz.',
            'day' => $amount.' / dzień',
            'month' => $amount.' / mies.',
            'm2' => $amount.' / m²',
            'piece' => $amount.' / szt.',
            'service' => $amount.' / usługę',
            default => $amount,
        };
    }
}
