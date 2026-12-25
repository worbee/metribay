<?php

namespace Metribay\Core\Tests\Unit;

use Metribay\Core\Metrics\UnusualDays;
use PHPUnit\Framework\TestCase;

class UnusualDaysTest extends TestCase
{
    /** @return list<float|null> */
    private function steady(int $days, float $value = 200.0): array
    {
        return array_fill(0, $days, $value);
    }

    public function test_a_day_at_least_twice_the_usual_day_is_high(): void
    {
        $values = [...$this->steady(14), 400.0, 399.0];

        $this->assertSame([14 => 'high'], UnusualDays::mark($values));
    }

    public function test_a_day_at_half_the_usual_day_or_less_is_low(): void
    {
        $values = [...$this->steady(14), 100.0, 101.0];

        $this->assertSame([14 => 'low'], UnusualDays::mark($values));
    }

    public function test_the_volume_floor_keeps_small_numbers_quiet(): void
    {
        $quiet = [...$this->steady(14, 20.0), 60.0, 5.0];
        $this->assertSame([], UnusualDays::mark($quiet));
        // A lower floor, set for a small site, marks the same days.
        $this->assertSame([14 => 'high', 15 => 'low'], UnusualDays::mark($quiet, 10));
    }

    public function test_too_few_known_days_before_mark_nothing(): void
    {
        $values = [...array_fill(0, 5, null), ...$this->steady(9), 900.0];
        $this->assertSame([], UnusualDays::mark($values));

        // Ten known days among the fourteen are enough; missing days are left out, never counted as zero.
        $values = [null, null, null, null, ...$this->steady(10), 900.0];
        $this->assertSame([14 => 'high'], UnusualDays::mark($values));
    }

    public function test_missing_days_are_never_marked_and_baseline_days_are_not_shown(): void
    {
        $values = [...$this->steady(14), null, 0.0];

        $this->assertSame([15 => 'low'], UnusualDays::mark($values));
        $this->assertSame([], UnusualDays::mark([...$this->steady(14), 500.0], from: 15));
    }

    public function test_a_day_that_is_not_final_can_be_high_but_never_low(): void
    {
        $this->assertSame([], UnusualDays::mark([...$this->steady(14), 72.0], partial: [14]));
        $this->assertSame([14 => 'high'], UnusualDays::mark([...$this->steady(14), 900.0], partial: [14]));
        // Only the unfinished day is spared; a final fall before it still counts.
        $this->assertSame([14 => 'low'], UnusualDays::mark([...$this->steady(14), 72.0, 10.0], partial: [15]));
    }

    public function test_days_that_are_not_final_do_not_join_the_baseline(): void
    {
        // Nine final days are too few, even though fourteen have a value.
        $values = [...$this->steady(14), 900.0];
        $this->assertSame([14 => 'high'], UnusualDays::mark($values, partial: [10, 11, 12, 13]));
        $this->assertSame([], UnusualDays::mark($values, partial: [9, 10, 11, 12, 13]));
    }

    /**
     * Weeks of five days at 300 and a weekend at 90.
     *
     * @return list<float|null>
     */
    private function weeks(int $weeks, float $weekend = 90.0): array
    {
        return array_merge(...array_fill(0, $weeks, [300.0, 300.0, 300.0, 300.0, 300.0, $weekend, $weekend]));
    }

    public function test_a_quiet_weekend_is_not_low(): void
    {
        $this->assertSame([], UnusualDays::mark($this->weeks(6), 50));
        // One earlier week is enough to know the weekday, as in a seven-day period.
        $this->assertSame([], UnusualDays::mark(array_slice($this->weeks(6), -14), 50));
    }

    public function test_a_fall_on_a_quiet_weekend_or_a_busy_weekday_is_still_low(): void
    {
        $values = $this->weeks(6);
        $values[37] = 140.0;
        $values[40] = 45.0;
        $this->assertSame([37 => 'low', 40 => 'low'], UnusualDays::mark($values, 50));
    }

    public function test_one_odd_week_does_not_change_what_a_weekday_usually_brings(): void
    {
        // A busy Saturday does not make the next ordinary one low, and a holiday does not hide the next fall.
        $values = $this->weeks(6);
        $values[26] = 290.0;
        $values[28] = 20.0;
        $values[35] = 30.0;
        $this->assertSame([28 => 'low', 35 => 'low'], UnusualDays::mark($values, 50));
    }

    public function test_the_floor_also_applies_to_a_quiet_weekday(): void
    {
        $values = $this->weeks(6);
        $values[40] = 10.0;
        // Ninety on a usual Saturday is under the default floor of 100.
        $this->assertSame([], UnusualDays::mark($values));
        $this->assertSame([40 => 'low'], UnusualDays::mark($values, 90));
    }

    public function test_without_an_earlier_known_weekday_the_usual_day_decides(): void
    {
        $values = [...$this->steady(14), 90.0];
        $values[0] = $values[7] = null;
        $this->assertSame([14 => 'low'], UnusualDays::mark($values));
    }

    public function test_uptime_below_99_5_percent_is_down(): void
    {
        $this->assertSame([1 => 'down', 3 => 'down'], UnusualDays::uptime([100.0, 99.4, null, 12.0, 99.5]));
    }

    public function test_the_latest_mark_carries_its_date(): void
    {
        $this->assertSame(['kind' => 'low', 'date' => '2026-11-26'], UnusualDays::latest([3 => 'high', 25 => 'low'], '2026-11-01'));
        $this->assertNull(UnusualDays::latest([], '2026-11-01'));
    }
}
