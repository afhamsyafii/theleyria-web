<?php

namespace App\Services;

class OfferingPrice
{
    public const MODES = ['exact', 'starting', 'quotation', 'hidden'];

    public static function format(string $amount, string $currency): string
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);

        return $currency.' '.$whole.'.'.str_pad($fraction, 2, '0');
    }

    public static function label(string $mode, ?string $amount, string $currency): ?string
    {
        return match ($mode) {
            'exact' => $amount === null ? null : self::format($amount, $currency),
            'starting' => $amount === null ? null : 'Starting from '.self::format($amount, $currency),
            'quotation' => 'Request quotation',
            default => null,
        };
    }
}
