<?php
declare(strict_types=1);
namespace YTBooking\POC01C;

if (!defined('ABSPATH')) { exit; }

/** Property civil DATE arithmetic; UTC is used only as a civil-day calculation frame. */
final class CalendarMath
{
    private static function require(bool $ok, string $reason): void
    {
        if (!$ok) { throw new ProofFailure($reason); }
    }

    private static function utc(): \DateTimeZone { return new \DateTimeZone('UTC'); }

    public static function date(mixed $input): \DateTimeImmutable
    {
        // MySQL-compatible candidate storage DATE range, no zero date or rollover.
        self::require(is_string($input) && preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}$/D', $input) === 1, 'invalid_date');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $input, self::utc());
        self::require($date instanceof \DateTimeImmutable && $date->format('Y-m-d') === $input, 'invalid_date');
        return $date;
    }

    public static function nights(mixed $start, mixed $end): int
    {
        $s = self::date($start); $e = self::date($end);
        self::require($e > $s, 'invalid_interval');
        $days = $s->diff($e)->days;
        self::require(is_int($days) && $days > 0, 'invalid_interval');
        return $days;
    }

    public static function stay(mixed $start, mixed $end, bool $open): array
    {
        self::date($start);
        if ($open) {
            self::require($end === null, 'open_requires_null');
            return ['start' => $start, 'end' => null, 'nights' => null, 'open_ended' => true];
        }
        return ['start' => $start, 'end' => $end, 'nights' => self::nights($start, $end), 'open_ended' => false];
    }

    /** One finite anchored cycle portion, with explicit partial permission. */
    public static function cyclePortion(string $start, string $fullEnd, string $usedEnd, bool $allowPartial): array
    {
        $full = self::nights($start, $fullEnd);
        $used = self::nights($start, $usedEnd);
        self::require($used <= $full, 'invalid_period_ratio');
        self::require($allowPartial || $used === $full, 'partial_not_allowed');
        return ['used' => (string) $used, 'full' => (string) $full];
    }

    public static function month(mixed $anchor, int $offset): string
    {
        $a = self::date($anchor);
        self::require($offset >= 0 && $offset <= 108000, 'month_bound');
        $index = (int) $a->format('Y') * 12 + (int) $a->format('n') - 1 + $offset;
        $y = intdiv($index, 12); $m = $index % 12 + 1;
        self::require($y >= 1000 && $y <= 9999, 'date_overflow');
        $first = self::date(sprintf('%04d-%02d-01', $y, $m));
        return sprintf('%04d-%02d-%02d', $y, $m, min((int) $a->format('j'), (int) $first->format('t')));
    }

    public static function week(mixed $anchor, int $weeks): string
    {
        $a = self::date($anchor);
        self::require($weeks >= 0 && $weeks <= 470000, 'week_bound');
        $result = $a->add(new \DateInterval('P' . ($weeks * 7) . 'D'))->format('Y-m-d');
        self::date($result);
        return $result;
    }

    public static function utcInstant(mixed $input): \DateTimeImmutable
    {
        self::require(is_string($input) && preg_match('/^[1-9][0-9]{3}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2}Z$/D', $input) === 1, 'invalid_utc');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i:s\\Z', $input, self::utc());
        self::require($date instanceof \DateTimeImmutable && $date->format('Y-m-d\\TH:i:s\\Z') === $input, 'invalid_utc');
        return $date;
    }

    private static function zone(string $id): \DateTimeZone
    {
        self::require($id === 'UTC' || (str_contains($id, '/') &&
            in_array($id, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL), true)), 'invalid_zone');
        return new \DateTimeZone($id);
    }

    public static function localDate(string $instant, string $zone): string
    {
        $result = self::utcInstant($instant)->setTimezone(self::zone($zone))->format('Y-m-d');
        self::date($result);
        return $result;
    }

    /** DD-09 local reminder policy: earliest repeated occurrence, gap to first valid instant. */
    public static function resolveLocal(string $date, string $time, string $zone): string
    {
        self::date($date);
        self::require(preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$/D', $time) === 1, 'invalid_local_time');
        $tz = self::zone($zone);
        // Interpret the civil components in UTC solely to form a comparable naive scalar.
        $naive = self::utcInstant($date . 'T' . $time . 'Z')->getTimestamp();
        $transitions = $tz->getTransitions($naive - 172800, $naive + 172800);
        self::require(is_array($transitions) && count($transitions) >= 1, 'zone_transition_unavailable');
        $candidates = [];
        foreach (array_unique(array_column($transitions, 'offset')) as $offset) {
            $ts = $naive - (int) $offset;
            $local = (new \DateTimeImmutable('@' . $ts))->setTimezone($tz)->format('Y-m-d H:i:s');
            if ($local === $date . ' ' . $time) { $candidates[] = $ts; }
        }
        if ($candidates !== []) {
            $ts = min($candidates);
        } else {
            $ts = null;
            for ($i = 1, $n = count($transitions); $i < $n; $i++) {
                $transition = $transitions[$i]['ts']; $old = $transitions[$i - 1]['offset']; $new = $transitions[$i]['offset'];
                if ($new > $old && $naive >= $transition + $old && $naive < $transition + $new) {
                    $ts = $transition; break;
                }
            }
            self::require(is_int($ts), 'unresolved_local_time');
        }
        $result = (new \DateTimeImmutable('@' . $ts))->setTimezone(self::utc())->format('Y-m-d\\TH:i:s\\Z');
        self::utcInstant($result);
        return $result;
    }
}
