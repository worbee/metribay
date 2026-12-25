<?php

namespace Metribay\Core\Metrics;

/**
 * Days worth a look in a daily series. A day is high when it is at least twice the median of the 14 days before it,
 * and low when it is half that median or less. At least 10 of those 14 days must be known; an unknown day is never
 * counted as zero. The volume floor keeps small numbers quiet: a high day needs at least that value, a low day a
 * usual day of at least that value. For a low day the usual day is no higher than what its own weekday usually brings
 * (the median of the last four), so a quiet weekend is not a fall. A day that is not final yet can already be high, but
 * never low, and it is left out of the baseline. Uptime has its own rule: a day below 99.5% is marked down.
 * Sparklines, the index cards and project findings share these rules (docs/PROJECT_INDEX.md).
 */
final class UnusualDays
{
    public const BASELINE = 14;

    public const MIN_BASELINE_DAYS = 10;

    /** How many of the same weekday before a day tell what that weekday usually brings. */
    public const WEEKS = 4;

    /** Days worth passing to mark() before the first shown day. */
    public const HISTORY = 7 * self::WEEKS;

    public const HIGH_RATIO = 2.0;

    public const LOW_RATIO = 0.5;

    /** Default volume floor for every metric; editors can override it per metric in project settings. */
    public const DEFAULT_FLOOR = 100;

    public const UPTIME_DOWN_BELOW = 99.5;

    /**
     * Marks for a daily series.
     *
     * @param  list<float|int|null>  $values  Daily values, oldest first: the shown period, optionally preceded by baseline days.
     * @param  int  $from  Index of the first shown day. Earlier values only serve as the baseline.
     * @param  list<int>  $partial  Indexes into $values of days that are not final yet, such as today.
     * @return array<int, 'high'|'low'> Marks keyed by index into $values.
     */
    public static function mark(array $values, float $floor = self::DEFAULT_FLOOR, int $from = 0, array $partial = []): array
    {
        $marks = [];
        $count = count($values);
        $partial = array_fill_keys($partial, true);
        $final = [];
        foreach ($values as $i => $value) {
            $final[] = isset($partial[$i]) ? null : $value;
        }
        for ($i = max(0, $from); $i < $count; $i++) {
            $value = $values[$i];
            if ($value === null) {
                continue;
            }
            $usual = self::usual($final, $i);
            if ($usual === null) {
                continue;
            }
            $value = (float) $value;
            if ($value >= $floor && $value + 1e-9 >= self::HIGH_RATIO * $usual && $value > $usual) {
                $marks[$i] = 'high';
            } elseif (! isset($partial[$i])) {
                $usual = min($usual, self::usualWeekday($final, $i) ?? $usual);
                if ($usual >= $floor && $value <= self::LOW_RATIO * $usual + 1e-9) {
                    $marks[$i] = 'low';
                }
            }
        }

        return $marks;
    }

    /**
     * Uptime days below 99.5%. Unknown days stay unmarked.
     *
     * @param  list<float|int|null>  $values
     * @return array<int, 'down'>
     */
    public static function uptime(array $values, int $from = 0): array
    {
        $marks = [];
        foreach ($values as $i => $value) {
            if ($i >= $from && $value !== null && (float) $value < self::UPTIME_DOWN_BELOW) {
                $marks[$i] = 'down';
            }
        }

        return $marks;
    }

    /**
     * The median of the known days among the 14 before index $i, or null with fewer than 10 known.
     *
     * @param  list<float|int|null>  $values
     */
    public static function usual(array $values, int $i): ?float
    {
        $before = array_values(array_filter(array_slice($values, max(0, $i - self::BASELINE), min($i, self::BASELINE)), fn (mixed $value): bool => $value !== null));
        if (count($before) < self::MIN_BASELINE_DAYS) {
            return null;
        }

        return self::median(array_map(fn (mixed $value): float => (float) $value, $before));
    }

    /**
     * The median of the same weekday in the WEEKS weeks before index $i, or null when none of them is known.
     *
     * @param  list<float|int|null>  $values
     */
    private static function usualWeekday(array $values, int $i): ?float
    {
        $before = [];
        for ($week = 1; $week <= self::WEEKS; $week++) {
            $value = $values[$i - 7 * $week] ?? null;
            if ($value !== null) {
                $before[] = (float) $value;
            }
        }

        return $before === [] ? null : self::median($before);
    }

    /** @param non-empty-list<float> $values */
    public static function median(array $values): float
    {
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        return $count % 2 === 1 ? $values[$middle] : ($values[$middle - 1] + $values[$middle]) / 2;
    }

    /**
     * The most recent mark, as the date it fell on.
     *
     * @param  array<int, string>  $marks  Marks keyed by index into the shown period.
     * @return array{kind: string, date: string}|null
     */
    public static function latest(array $marks, string $startDate): ?array
    {
        if ($marks === []) {
            return null;
        }
        $index = max(array_keys($marks));

        return ['kind' => $marks[$index], 'date' => (new \DateTimeImmutable($startDate))->modify('+'.$index.' days')->format('Y-m-d')];
    }
}
