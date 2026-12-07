<?php

namespace App\Support;

/**
 * Amounts are stored as plain numbers plus a currency code:
 * course prices and order lines in USD, Midtrans payments in IDR.
 */
class Money
{
    public static function format($amount, ?string $currency = 'USD'): string
    {
        $amount = (float) $amount;

        return strtoupper((string) $currency) === 'IDR'
            ? 'Rp '.number_format($amount, 0, ',', '.')
            : '$'.number_format($amount, 2, '.', ',');
    }

    /** Converts an amount to USD for reports (IDR uses the configured Midtrans rate). */
    public static function toUsd($amount, ?string $currency = 'USD'): float
    {
        if (strtoupper((string) $currency) === 'IDR') {
            $rate = max((int) config('midtrans.usd_rate'), 1);

            return round((float) $amount / $rate, 2);
        }

        return (float) $amount;
    }
}
