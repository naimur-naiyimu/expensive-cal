<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact BDT decimal arithmetic powered by BCMath (never PHP float).
 */
final class Money
{
    public const SCALE = 2;

    public static function normalize(string|int $amount): string
    {
        $raw = trim((string) $amount);

        if (! preg_match('/^-?\d+(\.\d+)?$/', $raw)) {
            throw new InvalidArgumentException("Invalid monetary amount: {$raw}");
        }

        return bcadd($raw, '0', self::SCALE);
    }

    public static function add(string|int $left, string|int $right): string
    {
        return bcadd(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function sub(string|int $left, string|int $right): string
    {
        return bcsub(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function compare(string|int $left, string|int $right): int
    {
        return bccomp(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function isNegative(string|int $amount): bool
    {
        return self::compare($amount, '0') < 0;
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

    private static function formatWithCommas(string $digits): string
    {
        $digits = ltrim($digits, '0');
        if ($digits === '') {
            return '0';
        }

        return preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $digits) ?? $digits;
    }
}
