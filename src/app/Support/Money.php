<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact BDT decimal arithmetic.
 *
 * Values are parsed into integer minor units (paisa) so every operation is
 * exact without relying on the BCMath extension, which is not available on
 * every shared host (for example InfinityFree free hosting). PHP's 64-bit
 * integers comfortably cover DECIMAL(15,2) amounts.
 */
final class Money
{
    public const SCALE = 2;

    /** Maximum whole-number digits supported by DECIMAL(15,2). */
    private const MAX_WHOLE_DIGITS = 13;

    public static function normalize(string|int $amount): string
    {
        return self::fromCents(self::toCents(trim((string) $amount)));
    }

    public static function add(string|int $left, string|int $right): string
    {
        return self::fromCents(self::toCents(self::normalize($left)) + self::toCents(self::normalize($right)));
    }

    public static function sub(string|int $left, string|int $right): string
    {
        return self::fromCents(self::toCents(self::normalize($left)) - self::toCents(self::normalize($right)));
    }

    public static function compare(string|int $left, string|int $right): int
    {
        return self::toCents(self::normalize($left)) <=> self::toCents(self::normalize($right));
    }

    public static function isNegative(string|int $amount): bool
    {
        return self::toCents(self::normalize($amount)) < 0;
    }

    /**
     * Percentage of $part relative to $whole, rounded to $scale decimals.
     * Returns 0.0 when $whole is zero.
     */
    public static function percentOf(string|int $part, string|int $whole, int $scale = 2): float
    {
        $wholeCents = self::toCents(self::normalize($whole));

        if ($wholeCents === 0) {
            return 0.0;
        }

        return round(self::toCents(self::normalize($part)) * 100 / $wholeCents, $scale);
    }

    public static function formatBdt(string|int $amount, bool $showZeroDecimals = false): string
    {
        $normalized = self::normalize($amount);
        $negative = str_starts_with($normalized, '-');
        $unsigned = $negative ? substr($normalized, 1) : $normalized;

        [$whole, $fraction] = explode('.', $unsigned);
        $formattedWhole = self::formatWithCommas($whole);

        $value = (! $showZeroDecimals && $fraction === '00')
            ? $formattedWhole
            : "{$formattedWhole}.{$fraction}";

        return ($negative ? '-' : '') . '৳' . $value;
    }

    /**
     * Convert a validated decimal string to integer minor units (paisa).
     */
    private static function toCents(string $raw): int
    {
        if (! preg_match('/^-?\d+(\.\d+)?$/', $raw)) {
            throw new InvalidArgumentException("Invalid monetary amount: {$raw}");
        }

        $negative = str_starts_with($raw, '-');
        $unsigned = $negative ? substr($raw, 1) : $raw;

        [$whole, $fraction] = array_pad(explode('.', $unsigned, 2), 2, '');
        $fraction = str_pad(substr($fraction, 0, self::SCALE), self::SCALE, '0');

        $whole = ltrim($whole, '0');
        if ($whole === '') {
            $whole = '0';
        }

        if (strlen($whole) > self::MAX_WHOLE_DIGITS) {
            throw new InvalidArgumentException("Monetary amount exceeds DECIMAL(15,2) capacity: {$raw}");
        }

        $cents = (int) ($whole . $fraction);

        return $negative ? -$cents : $cents;
    }

    private static function fromCents(int $cents): string
    {
        $negative = $cents < 0;
        $absolute = $negative ? -$cents : $cents;

        $whole = intdiv($absolute, 100);
        $fraction = $absolute % 100;

        if (strlen((string) $whole) > self::MAX_WHOLE_DIGITS) {
            throw new InvalidArgumentException('Monetary result exceeds DECIMAL(15,2) capacity.');
        }

        return ($negative ? '-' : '') . $whole . '.' . str_pad((string) $fraction, self::SCALE, '0', STR_PAD_LEFT);
    }

    private static function formatWithCommas(string $digits): string
    {
        $digits = ltrim($digits, '0');
        if ($digits === '') {
            return '0';
        }

        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $digits) ?? $digits;
    }
}
