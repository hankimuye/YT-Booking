<?php
declare(strict_types=1);
namespace YTBooking\POC01C;

if (!defined('ABSPATH')) { exit; }

/** Synthetic POC primitive rejection; no input values in messages. */
final class ProofFailure extends \RuntimeException {}

/**
 * Bounded unsigned decimal intermediates, signed BIGINT final values.
 * No currency registry or actual booking/financial API in this proof.
 */
final class ExactMoney
{
    private const MAX = '9223372036854775807';
    private const MIN_MAG = '9223372036854775808';
    // Selected ISO 4217 exponent fixtures only; not a production registry.
    private const EXP = ['VND' => 0, 'JPY' => 0, 'EUR' => 2, 'USD' => 2, 'KWD' => 3];

    private static function require(bool $ok, string $reason): void
    {
        if (!$ok) { throw new ProofFailure($reason); }
    }
    private static function norm(string $digits): string { return ltrim($digits, '0') ?: '0'; }

    /** Inputs to these private helpers are normalized unsigned decimal digits. */
    private static function cmp(string $a, string $b): int
    {
        $lengthOrder = strlen($a) <=> strlen($b);
        return $lengthOrder !== 0 ? $lengthOrder : (strcmp($a, $b) <=> 0);
    }

    private static function addMag(string $a, string $b): string
    {
        $i = strlen($a) - 1; $j = strlen($b) - 1; $carry = 0; $out = '';
        while ($i >= 0 || $j >= 0 || $carry > 0) {
            $x = ($i >= 0 ? ord($a[$i--]) - 48 : 0) + ($j >= 0 ? ord($b[$j--]) - 48 : 0) + $carry;
            $out .= chr(48 + $x % 10); $carry = intdiv($x, 10);
        }
        return self::norm(strrev($out));
    }

    private static function subMag(string $a, string $b): string
    {
        self::require(self::cmp($a, $b) >= 0, 'unsigned_underflow');
        $i = strlen($a) - 1; $j = strlen($b) - 1; $borrow = 0; $out = '';
        while ($i >= 0) {
            $x = ord($a[$i--]) - 48 - $borrow - ($j >= 0 ? ord($b[$j--]) - 48 : 0);
            $borrow = $x < 0 ? 1 : 0;
            $out .= chr(48 + ($x < 0 ? $x + 10 : $x));
        }
        return self::norm(strrev($out));
    }

    private static function mulMag(string $a, string $b): string
    {
        // A 64-digit bound is sufficient for DECIMAL(19,6) × quantity × ratio × exponent.
        self::require(strlen($a) + strlen($b) <= 64, 'intermediate_bound');
        if ($a === '0' || $b === '0') { return '0'; }
        $n = strlen($a); $m = strlen($b);
        $digits = array_fill(0, $n + $m, 0);
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $digits[$i + $j + 1] += (ord($a[$i]) - 48) * (ord($b[$j]) - 48);
            }
        }
        for ($i = count($digits) - 1; $i > 0; $i--) {
            $digits[$i - 1] += intdiv($digits[$i], 10);
            $digits[$i] %= 10;
        }
        return self::norm(implode('', $digits));
    }

    /** Decimal long division, <=9 subtractions per digit, no float. */
    private static function divMod(string $a, string $b): array
    {
        self::require($b !== '0' && strlen($a) <= 64 && strlen($b) <= 64, 'invalid_division');
        $q = ''; $r = '0';
        for ($i = 0, $n = strlen($a); $i < $n; $i++) {
            $r = self::norm($r . $a[$i]);
            $digit = 0;
            while (self::cmp($r, $b) >= 0) {
                $r = self::subMag($r, $b);
                $digit++;
                self::require($digit <= 9, 'division_invariant');
            }
            $q .= chr(48 + $digit);
        }
        return [self::norm($q), $r];
    }

    private static function roundedMag(string $numerator, string $denominator): string
    {
        [$q, $r] = self::divMod($numerator, $denominator);
        if (self::cmp(self::addMag($r, $r), $denominator) >= 0) {
            $q = self::addMag($q, '1');
        }
        return $q;
    }

    private static function signed(string $mag, bool $negative): string
    {
        $mag = self::norm($mag);
        self::require(self::cmp($mag, $negative ? self::MIN_MAG : self::MAX) <= 0, 'minor_overflow');
        return $negative && $mag !== '0' ? '-' . $mag : $mag;
    }

    public static function minor(mixed $value): string
    {
        self::require(is_string($value) && strlen($value) <= 20 &&
            preg_match('/^(?:0|[1-9][0-9]*|-[1-9][0-9]*)$/D', $value) === 1, 'invalid_minor');
        $negative = str_starts_with($value, '-');
        return self::signed($negative ? substr($value, 1) : $value, $negative);
    }

    private static function nonnegative(mixed $value): string
    {
        $value = self::minor($value);
        self::require(!str_starts_with($value, '-'), 'negative_input');
        return $value;
    }

    private static function positive(mixed $value): string
    {
        $value = self::nonnegative($value);
        self::require($value !== '0', 'zero_input');
        return $value;
    }

    public static function exponent(string $currency): int
    {
        self::require(isset(self::EXP[$currency]), 'unknown_currency_fixture');
        return self::EXP[$currency];
    }

    /** Strict major-unit strings, no exponent/scientific notation, no rounding on input. */
    public static function fromMajor(string $currency, mixed $decimal): string
    {
        $exponent = self::exponent($currency);
        self::require(is_string($decimal) && strlen($decimal) <= 24 &&
            preg_match('/^(-?)(0|[1-9][0-9]*)(?:\\.([0-9]+))?$/D', $decimal, $m) === 1, 'invalid_decimal');
        $fraction = $m[3] ?? '';
        self::require(strlen($fraction) <= $exponent, 'currency_precision');
        $mag = self::norm($m[2] . str_pad($fraction, $exponent, '0'));
        self::require($m[1] !== '-' || $mag !== '0', 'negative_zero');
        return self::signed($mag, $m[1] === '-');
    }

    /** Lossless fixed-exponent display fixture, not localized formatting. */
    public static function toMajor(string $currency, mixed $minor): string
    {
        $exponent = self::exponent($currency); $minor = self::minor($minor);
        $negative = str_starts_with($minor, '-'); $mag = $negative ? substr($minor, 1) : $minor;
        if ($exponent > 0) {
            $mag = str_pad($mag, $exponent + 1, '0', STR_PAD_LEFT);
            $mag = substr($mag, 0, -$exponent) . '.' . substr($mag, -$exponent);
        }
        return ($negative ? '-' : '') . $mag;
    }

    public static function add(mixed $left, mixed $right): string
    {
        $left = self::minor($left); $right = self::minor($right);
        $lneg = str_starts_with($left, '-'); $rneg = str_starts_with($right, '-');
        $a = $lneg ? substr($left, 1) : $left; $b = $rneg ? substr($right, 1) : $right;
        if ($lneg === $rneg) { return self::signed(self::addMag($a, $b), $lneg); }
        return self::cmp($a, $b) >= 0 ? self::signed(self::subMag($a, $b), $lneg) : self::signed(self::subMag($b, $a), $rneg);
    }

    /** Signed amount, nonnegative ratio, positive divisor; half away from zero exactly once. */
    public static function mulDivRound(mixed $amount, mixed $numerator, mixed $denominator): string
    {
        $amount = self::minor($amount); $numerator = self::nonnegative($numerator); $denominator = self::positive($denominator);
        $negative = str_starts_with($amount, '-');
        return self::signed(self::roundedMag(self::mulMag($negative ? substr($amount, 1) : $amount, $numerator), $denominator), $negative);
    }

    /** DECIMAL(p,s) nonnegative input exact, including intentional zero. */
    private static function decimalParts(mixed $value, int $precision, int $scale): array
    {
        self::require(is_string($value) && strlen($value) <= $precision + 1 &&
            preg_match('/^(0|[1-9][0-9]*)(?:\\.([0-9]+))?$/D', $value, $m) === 1, 'invalid_rate');
        $f = $m[2] ?? '';
        self::require(strlen($m[1]) <= $precision - $scale && strlen($f) <= $scale, 'rate_precision');
        return [self::norm($m[1] . $f), '1' . str_repeat('0', strlen($f))];
    }

    /** Exact grouped base/partial cycle line, DECIMAL(19,6); one final rounding. */
    public static function rateLine(string $currency, mixed $rate, mixed $quantity, mixed $used = '1', mixed $full = '1'): string
    {
        [$r, $scale] = self::decimalParts($rate, 19, 6);
        $qty = self::positive($quantity); $used = self::positive($used); $full = self::positive($full);
        self::require(self::cmp($used, $full) <= 0, 'invalid_period_ratio');
        $p = self::mulMag(self::mulMag($r, $qty), $used);
        $p = self::mulMag($p, '1' . str_repeat('0', self::exponent($currency)));
        return self::signed(self::roundedMag($p, self::mulMag($scale, $full)), false);
    }

    /** DECIMAL(9,4) in percentage units; example 25 means one quarter. */
    public static function percent(mixed $amount, mixed $percent): string
    {
        [$p, $scale] = self::decimalParts($percent, 9, 4);
        return self::mulDivRound($amount, $p, self::mulMag('100', $scale));
    }

    /** Deterministic largest remainder, stable input order on equal remainder. */
    public static function allocate(mixed $total, array $weights): array
    {
        $total = self::nonnegative($total);
        self::require(array_is_list($weights) && count($weights) >= 1 && count($weights) <= 32, 'allocation_bound');
        $sum = '0';
        foreach ($weights as &$weight) { $weight = self::nonnegative($weight); $sum = self::addMag($sum, $weight); }
        unset($weight);
        self::require($sum !== '0', 'zero_weight_sum');
        $out = []; $remainders = []; $allocated = '0';
        foreach ($weights as $i => $weight) {
            [$q, $r] = self::divMod(self::mulMag($total, $weight), $sum);
            $out[$i] = $q; $remainders[$i] = $r; $allocated = self::addMag($allocated, $q);
        }
        $remainder = self::subMag($total, $allocated);
        self::require(self::cmp($remainder, (string) count($weights)) < 0, 'allocation_invariant');
        $order = array_keys($weights);
        usort($order, static fn(int $a, int $b): int => self::cmp($remainders[$b], $remainders[$a]) ?: ($a <=> $b));
        for ($i = 0; $i < (int) $remainder; $i++) { $out[$order[$i]] = self::addMag($out[$order[$i]], '1'); }
        return $out;
    }

    public static function sumForCurrency(string $currency, array $lines): string
    {
        self::exponent($currency);
        self::require(array_is_list($lines) && count($lines) <= 64, 'line_bound');
        $total = '0';
        foreach ($lines as $line) {
            self::require(is_array($line) && ($line['currency'] ?? null) === $currency, 'mixed_currency');
            $total = self::add($total, $line['minor'] ?? null);
        }
        return $total;
    }
}
