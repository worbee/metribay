<?php

namespace Metribay\Core\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Metribay\Core\Metrics\MetricRegistry;
use Metribay\Core\Metrics\Period;
use Metribay\Core\Models\DailyMetric;
use Metribay\Core\Models\PeriodMetric;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;

class DashboardData
{
    /** Overview columns in display order, matched by metric capability rather than provider. */
    public const CATEGORIES = ['traffic' => 'visits', 'followers' => 'followers', 'search' => 'clicks', 'development' => 'commits', 'issues' => 'open_issues', 'downloads' => 'downloads', 'release_downloads' => 'release_downloads', 'content' => 'published_items', 'new_urls' => 'new_urls', 'published_urls' => 'published_urls', 'uptime' => 'uptime_24h', 'speed' => 'lab_score'];

    /** Most points an overview sparkline keeps: it is 56 pixels wide, so more would not show. */
    public const SPARKLINE_POINTS = 60;

    /**
     * Every source with every metric and its daily points, for a project page.
     *
     * @param  Period|int  $period  A Period, or the number of days that end today.
     * @return list<array<string, mixed>>
     */
    public function projects(Period|int $period = 30, ?int $projectId = null): array
    {
        return $this->build($period instanceof Period ? $period : Period::preset($period), $projectId, false);
    }

    /**
     * The active projects as the overview shows them: each source's status and each project's summary. Only the
     * metrics the summary reads are loaded, and their daily values stay plain numbers, so a range of two years
     * fits in memory for a whole portfolio. Totals, comparisons and partial flags are the same as projects() gives.
     *
     * @param  Period|int  $period  A Period, or the number of days that end today.
     * @return list<array<string, mixed>>
     */
    public function overview(Period|int $period = 30): array
    {
        return $this->build($period instanceof Period ? $period : Period::preset($period), null, true);
    }

    /** @return list<array<string, mixed>> */
    private function build(Period $period, ?int $projectId, bool $overview): array
    {
        $days = $period->days;
        $projects = Project::query()->with(['group', 'sources'])->when($projectId, fn ($q) => $q->whereKey($projectId))->when(! $projectId, fn ($q) => $q->where('archived', false))->orderBy('name')->get();
        $ids = $projects->flatMap(fn ($project) => $project->sources->pluck('id'))->all();
        $wanted = $overview ? self::overviewMetrics() : null;
        $now = CarbonImmutable::now('UTC');
        $start = $period->earliestDate($now);
        $last = $period->latestDate($now);
        $daily = $this->dailyRows($ids, $start, $last, $wanted);
        $periods = PeriodMetric::query()->whereIn('source_id', $ids)->where('start_date', '>=', $start)->when($wanted !== null, fn ($q) => $q->whereIn('metric', $wanted))->get()->groupBy('source_id');
        // A bounded recent window: the last two days can confirm a current incident, and the last 45 keep a last-known result.
        $monitors = DailyMetric::query()->whereIn('source_id', $ids)->where('metric', 'monitor_status')->where('date', '>=', $now->subDays(45)->toDateString())->orderBy('date')->get()->groupBy('source_id');
        $recentMonitorSince = $now->subDays(2)->toDateString();

        return $projects->map(function ($project) use ($period, $days, $now, $daily, $periods, $monitors, $recentMonitorSince, $wanted, $overview) {
            $sources = $project->sources->map(function ($source) use ($period, $days, $now, $daily, $periods, $monitors, $recentMonitorSince, $wanted, $overview) {
                [$start, $end] = $period->window($source->reporting_timezone, $now);
                [$previousStart, $previousEnd] = $period->previousWindow($source->reporting_timezone, $now);
                $dates = [];
                $previousDates = [];
                for ($i = 0; $i < $days; $i++) {
                    $dates[] = $start->addDays($i)->toDateString();
                    $previousDates[] = $previousStart->addDays($i)->toDateString();
                }
                $rows = $daily[$source->id] ?? [];
                $periodRows = $periods->get($source->id, collect());
                $metrics = [];
                $metricKeys = ProviderCatalog::metricKeys($source->kind, $source->config ?? []);
                foreach ($metricKeys as $key) {
                    if ($wanted !== null && ! in_array($key, $wanted, true)) {
                        continue;
                    }
                    $definition = MetricRegistry::get($key);
                    $byDate = $rows[$key] ?? [];
                    $ratio = $definition->ratio;
                    $parts = $ratio === null ? [] : [$rows[$ratio[0]] ?? [], $rows[$ratio[1]] ?? []];
                    // The overview reads a context only to compare currencies.
                    $withContext = ! $overview || $definition->unit === 'currency';
                    $series = [];
                    $previous = [];
                    foreach ([[$dates, false], [$previousDates, true]] as [$windowDates, $isPrevious]) {
                        foreach ($windowDates as $date) {
                            if ($ratio !== null) {
                                // A ratio exists on a date only when both parts were recorded and something was counted.
                                $numerator = $parts[0][$date] ?? null;
                                $denominator = $parts[1][$date] ?? null;
                                $known = $numerator !== null && $denominator !== null && $denominator['value'] > 0;
                                $point = ['date' => $date, 'value' => $known ? $this->ratio((float) $numerator['value'], (float) $denominator['value'], $ratio[2], $definition->unit) : null,
                                    'partial' => $known && ($numerator['partial'] || $denominator['partial']), 'context' => [],
                                    'parts' => $known ? [(float) $numerator['value'], (float) $denominator['value']] : null];
                            } else {
                                $row = $byDate[$date] ?? null;
                                $point = ['date' => $date, 'value' => $row['value'] ?? null, 'partial' => $row['partial'] ?? false, 'context' => $withContext && $row !== null ? $this->context($row['context']) : []];
                            }
                            if ($isPrevious) {
                                $previous[] = $point;
                            } else {
                                $series[] = $point;
                            }
                        }
                    }
                    if ($ratio !== null) {
                        $value = $this->ratioTotal($series, $ratio[2], $definition->unit);
                        $prior = $this->ratioTotal($previous, $ratio[2], $definition->unit);
                        $series = array_map(fn (array $point): array => array_diff_key($point, ['parts' => true]), $series);
                        $previous = array_map(fn (array $point): array => array_diff_key($point, ['parts' => true]), $previous);
                    } else {
                        $value = $this->aggregate($definition->aggregation, $series, $periodRows, $key, $start->toDateString(), $end->toDateString());
                        $prior = $this->aggregate($definition->aggregation, $previous, $periodRows, $key, $previousStart->toDateString(), $previousEnd->toDateString());
                    }
                    $known = count(array_filter($series, fn ($point) => $point['value'] !== null));
                    $periodRow = $periodRows->first(fn ($row) => $row->metric === $key && $row->start_date->toDateString() === $start->toDateString() && $row->end_date->toDateString() === $end->toDateString());
                    $partial = $definition->aggregation === 'period' ? ($periodRow ? (bool) $periodRow->is_partial : ($days === 1 && $value !== null ? (bool) $series[0]['partial'] : true)) : (! $definition->snapshot && ($known < $days || count(array_filter($series, fn ($p) => $p['partial'])) > 0));
                    $last = array_values(array_filter($series, fn ($point) => $point['value'] !== null));
                    $observedDate = $last ? end($last)['date'] : null;
                    if ($definition->unit === 'currency') {
                        $currencies = array_unique(array_column(array_column($last, 'context'), 'currency'));
                        $previousCurrencies = array_unique(array_column(array_column($previous, 'context'), 'currency'));
                        $currency = $last ? (end($last)['context']['currency'] ?? null) : null;
                        if ($definition->aggregation === 'sum' && count($currencies) > 1) {
                            $value = null;
                        }
                        if ($currency === null || $previousCurrencies !== [$currency] || count($currencies) > 1) {
                            $prior = null;
                            $previous = [];
                        }
                    }
                    // Snapshots compare their latest value with the last one of the previous period, as a difference.
                    $delta = $definition->snapshot && $definition->unit !== 'status' && $prior !== null && $value !== null ? $value - $prior : null;
                    $metric = ['key' => $key, 'label' => $key === 'key_events' && isset($source->config['event']) ? __($definition->label).' · '.$source->config['event'] : __($definition->label), 'unit' => $definition->unit, 'value' => $value, 'display_value' => $this->format($key, $value), 'previous' => $prior, 'change' => ! $definition->snapshot && $prior !== null && $prior > 0 && $value !== null ? 100 * ($value - $prior) / $prior : null, 'delta' => $delta, 'partial' => $partial, 'series' => $series, 'previous_series' => $previous, 'coverage' => ['known' => $known, 'total' => $days], 'observed_date' => $observedDate, 'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(), 'timezone' => $source->reporting_timezone, 'snapshot' => $definition->snapshot, 'context' => $observedDate && isset($byDate[$observedDate]) ? $this->context($byDate[$observedDate]['context']) : []];
                    if ($overview) {
                        // The summary needs only each day's value; dates, flags and the previous period's points stay behind.
                        $metric['values'] = array_column($series, 'value');
                        unset($metric['series'], $metric['previous_series']);
                    }
                    $metrics[] = $metric;
                }
                // Health always looks at today, whatever period is shown.
                $today = $now->setTimezone($source->reporting_timezone)->startOfDay();
                $status = ! $source->enabled ? 'disabled' : ($source->consecutive_failures > 0 ? 'failed' : (! $source->last_success_at ? 'pending' : ($this->overdue($source, $now) ? 'failed' : ($this->delayed($source, $today) ? 'delayed' : 'healthy'))));
                // The current monitor status, also when the period lies in the past. Only a recent observation counts.
                $monitorRows = $monitors->get($source->id, collect());
                $recentMonitor = $monitorRows->last(fn (DailyMetric $row): bool => $row->date->toDateString() >= $recentMonitorSince);
                if ($source->enabled && in_array($recentMonitor?->value, [8, 9, 8.0, 9.0], true)) {
                    $status = 'failed';
                }
                $currentMonitor = $this->currentMonitor($source, $monitorRows->last(), $now, $recentMonitorSince);

                return ['id' => $source->id, 'label' => $source->label, 'kind' => $source->kind, 'reporting_timezone' => $source->reporting_timezone, 'enabled' => $source->enabled, 'status' => $status, 'last_success_at' => $source->last_success_at ? $source->last_success_at->utc()->translatedFormat('j M Y, H:i').' UTC' : null, 'last_success_timestamp' => $source->last_success_at?->getTimestamp(), 'latest_date' => $source->latest_data_date, 'error_code' => $source->error_code, 'connection_id' => $source->connection_id, 'metrics' => $metrics, 'metric_keys' => $metricKeys, 'current_monitor' => $currentMonitor, 'page_speed' => $source->kind === 'pagespeed' ? $source->config : null];
            })->all();

            return ['id' => $project->id, 'name' => $project->name, 'slug' => $project->slug, 'domain' => $project->domain, 'group' => $project->group?->name, 'archived' => $project->archived, 'sources' => $sources, 'status' => $this->projectStatus($sources), 'summary' => $this->summary($sources, $days)];
        })->all();
    }

    /**
     * The metrics the overview summary reads, with the stored parts of any ratio among them.
     *
     * @return list<string>
     */
    private static function overviewMetrics(): array
    {
        $keys = [...array_values(self::CATEGORIES), 'prs_merged', 'monitor_status'];
        foreach ($keys as $key) {
            $ratio = MetricRegistry::get($key)->ratio;
            if ($ratio !== null) {
                array_push($keys, $ratio[0], $ratio[1]);
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Stored daily values as plain arrays by source, metric and date. Context stays its stored JSON until a point needs it.
     *
     * @param  list<int>  $sourceIds
     * @param  list<string>|null  $metrics  Only these metrics; null for all.
     * @return array<int, array<string, array<string, array{value: float|null, partial: bool, context: mixed}>>>
     */
    private function dailyRows(array $sourceIds, string $start, string $end, ?array $metrics): array
    {
        $rows = [];
        DailyMetric::query()->toBase()->select(['source_id', 'metric', 'date', 'value', 'is_partial', 'context'])
            ->whereIn('source_id', $sourceIds)->where('date', '>=', $start)->where('date', '<=', $end)
            ->when($metrics !== null, fn ($query) => $query->whereIn('metric', $metrics))
            ->orderBy('date')->cursor()
            ->each(function (object $row) use (&$rows): void {
                $rows[(int) $row->source_id][$row->metric][substr((string) $row->date, 0, 10)] = ['value' => $row->value === null ? null : (float) $row->value, 'partial' => (bool) $row->is_partial, 'context' => $row->context];
            });

        return $rows;
    }

    /** @return array<string, mixed> */
    private function context(mixed $stored): array
    {
        if (is_string($stored)) {
            $stored = json_decode($stored, true);
        }

        return is_array($stored) ? $stored : [];
    }

    /**
     * Each day's value of a metric, from projects() or overview().
     *
     * @param  array<string, mixed>  $metric
     * @return list<float|null>
     */
    private function values(array $metric): array
    {
        return $metric['values'] ?? array_column($metric['series'], 'value');
    }

    /**
     * At most SPARKLINE_POINTS points for a sparkline. Each averages the known days it covers, or takes the lowest of
     * them for a line that shows the lowest value. A stretch without any known day stays a gap, never a zero.
     *
     * @param  list<float|null>  $series
     * @return list<float|null>
     */
    private function sparkline(array $series, bool $lowest = false): array
    {
        $count = count($series);
        if ($count <= self::SPARKLINE_POINTS) {
            return $series;
        }
        $points = [];
        for ($bucket = 0; $bucket < self::SPARKLINE_POINTS; $bucket++) {
            $from = intdiv($bucket * $count, self::SPARKLINE_POINTS);
            $known = array_filter(array_slice($series, $from, intdiv(($bucket + 1) * $count, self::SPARKLINE_POINTS) - $from), fn (?float $value): bool => $value !== null);
            $points[] = $known ? (float) ($lowest ? min($known) : array_sum($known) / count($known)) : null;
        }

        return $points;
    }

    /**
     * One headline value per kind of data, so the overview can show each project on a single row.
     * Additive metrics are summed across sources; visitors are never summed, so traffic uses visits.
     *
     * @param  list<array{label: string, kind: string, enabled: bool, status: string, metrics: list<array<string, mixed>>}>  $sources
     * @return array<string, array<string, mixed>>
     */
    private function summary(array $sources, int $days): array
    {
        $summary = [];
        foreach (self::CATEGORIES as $category => $key) {
            $members = array_values(array_filter($sources, fn (array $source): bool => $this->metric($source, $key) !== null));
            if (! $members) {
                continue;
            }
            $summary[$category] = match ($category) {
                'uptime' => $this->uptime($members), 'speed' => $this->speed($members, $days), default => $this->combine($members, $key, $days)
            };
            if ($category === 'development') {
                $summary[$category]['secondary'] = $this->combine($members, 'prs_merged', $days)['value'];
            }
        }

        return $summary;
    }

    /** @param list<array<string,mixed>> $sources
     * @return array<string,mixed>
     */
    private function speed(array $sources, int $days): array
    {
        $metrics = array_map(fn (array $source): array => $this->metric($source, 'lab_score'), $sources);
        $values = array_values(array_filter(array_column($metrics, 'value'), fn ($value) => $value !== null));
        $daily = array_map(fn (array $metric): array => $this->values($metric), $metrics);
        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $points = array_values(array_filter(array_map(fn (array $values) => $values[$i] ?? null, $daily), fn ($value) => $value !== null));
            $series[] = count($points) === count($metrics) ? (float) min($points) : null;
        }

        return ['key' => 'lab_score', 'unit' => 'score', 'value' => $values ? min($values) : null, 'previous' => null, 'change' => null,
            'partial' => count($values) !== count($metrics), 'series' => $this->sparkline($series, true),
            'parts' => array_map(fn (array $source): array => ['label' => $source['label'].' · '.__(($source['page_speed']['strategy'] ?? 'mobile') === 'desktop' ? 'Desktop' : 'Mobile'), 'value' => $this->metric($source, 'lab_score')['display_value']], $sources)];
    }

    /**
     * Sums one metric across sources. Daily points are aligned by position in each source's own reporting window.
     *
     * @param  list<array{label: string, kind: string, enabled: bool, status: string, metrics: list<array<string, mixed>>}>  $sources
     * @return array<string, mixed>
     */
    private function combine(array $sources, string $key, int $days): array
    {
        $metrics = [];
        $parts = [];
        foreach ($sources as $source) {
            $metric = $this->metric($source, $key);
            if ($metric === null) {
                continue;
            }
            $metrics[] = $metric;
            $parts[] = ['label' => $source['label'], 'value' => $metric['display_value']];
        }
        $reported = array_values(array_filter($metrics, fn (array $metric): bool => $metric['value'] !== null));
        $snapshot = MetricRegistry::get($key)->snapshot;
        $value = $reported ? (float) array_sum(array_column($reported, 'value')) : null;
        $previous = $reported && ! in_array(null, array_column($reported, 'previous'), true) ? (float) array_sum(array_column($reported, 'previous')) : null;
        $daily = array_map(fn (array $metric): array => $this->values($metric), $metrics);
        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $day = array_filter(array_map(fn (array $values): ?float => $values[$i] ?? null, $daily), fn (?float $point): bool => $point !== null);
            // A snapshot total needs an observation from every source on that date.
            // Otherwise it would suggest an artificial rise/fall as sources report.
            $series[] = $day && (! $snapshot || count($day) === count($metrics)) ? (float) array_sum($day) : null;
        }

        return ['key' => $key, 'unit' => MetricRegistry::get($key)->unit, 'value' => $value, 'previous' => $previous, 'change' => ! $snapshot && $value !== null && $previous !== null && $previous > 0 ? 100 * ($value - $previous) / $previous : null, 'partial' => in_array(true, array_column($metrics, 'partial'), true), 'series' => $this->sparkline($series), 'parts' => $parts];
    }

    /**
     * @param  list<array{label: string, kind: string, enabled: bool, status: string, metrics: list<array<string, mixed>>}>  $sources
     * @return array<string, mixed>
     */
    private function uptime(array $sources): array
    {
        $active = array_values(array_filter($sources, fn (array $source): bool => (bool) $source['enabled']));
        $statuses = array_map(fn (array $source): ?int => ($status = $this->metric($source, 'monitor_status')['value'] ?? null) === null ? null : (int) $status, $active);
        $uptimes = array_values(array_filter(array_map(fn (array $source): ?float => $this->metric($source, 'uptime_24h')['value'] ?? null, $active), fn (?float $value): bool => $value !== null));
        $up = count(array_filter($statuses, fn (?int $status): bool => $status === 2));
        $down = count(array_filter($statuses, fn (?int $status): bool => in_array($status, [8, 9], true)));
        $parts = array_map(fn (array $source): array => ['label' => $source['label'], 'value' => $this->metric($source, 'monitor_status')['display_value'] ?? '—'], $sources);
        // The lowest daily uptime among the monitors, on dates when every one of them reported.
        $metrics = array_values(array_filter(array_map(fn (array $source): ?array => $this->metric($source, 'uptime_24h'), $active)));
        $daily = array_map(fn (array $metric): array => $this->values($metric), $metrics);
        $series = [];
        foreach ($daily ? array_keys($daily[0]) : [] as $i) {
            $points = array_values(array_filter(array_map(fn (array $values) => $values[$i] ?? null, $daily), fn ($value) => $value !== null));
            $series[] = $points && count($points) === count($metrics) ? (float) min($points) : null;
        }

        return ['key' => 'uptime_24h', 'unit' => 'percent', 'value' => $uptimes ? min($uptimes) : null, 'up' => $up, 'down' => $down, 'total' => count($active), 'state' => $down ? 'down' : ($active && $up === count($active) ? 'up' : 'unknown'), 'parts' => $parts, 'series' => $this->sparkline($series, true)];
    }

    /** @param list<array{label: string, kind: string, enabled: bool, status: string, metrics: list<array<string, mixed>>}> $sources */
    private function projectStatus(array $sources): string
    {
        return self::worstStatus(array_column($sources, 'status'));
    }

    /**
     * The project status from its sources' statuses: a problem first, then importing, then healthy.
     *
     * @param  list<string>  $statuses
     */
    public static function worstStatus(array $statuses): string
    {
        foreach (['failed', 'delayed', 'pending', 'healthy'] as $status) {
            if (in_array($status, $statuses, true)) {
                return $status;
            }
        }

        return $statuses ? 'disabled' : 'empty';
    }

    /**
     * @param  array{metrics: list<array<string, mixed>>}  $source
     * @return array<string, mixed>|null
     */
    private function metric(array $source, string $key): ?array
    {
        return collect($source['metrics'])->firstWhere('key', $key);
    }

    /** @param list<array{date: string, value: float|null, partial: bool}> $series
     * @param  Collection<int, PeriodMetric>  $periods
     */
    private function aggregate(string $aggregation, array $series, Collection $periods, string $metric, string $start, string $end): ?float
    {
        if ($aggregation === 'period') {
            $row = $periods->first(fn ($row) => $row->metric === $metric && $row->start_date->toDateString() === $start && $row->end_date->toDateString() === $end);

            // A single day's daily value is already that day's unique count.
            return $row !== null ? $row->value : ($start === $end ? ($series[0]['value'] ?? null) : null);
        }
        $values = array_values(array_filter(array_column($series, 'value'), fn ($value) => $value !== null));
        if (! $values) {
            return null;
        }

        return $aggregation === 'latest' ? (float) end($values) : (float) array_sum($values);
    }

    private function ratio(float $numerator, float $denominator, float $scale, string $unit): float
    {
        // Rounded past display precision, so 14 of 100 is 14, not 14.000000000000002.
        $value = round($numerator / $denominator * $scale, 6);

        // Parts come from separate provider counts; a rate never shows more than everything.
        return $unit === 'percent' ? min(100.0, $value) : $value;
    }

    /**
     * A ratio over a period: the sum of its numerators over the sum of its denominators, on the dates that have both.
     *
     * @param  list<array<string, mixed>>  $series
     */
    private function ratioTotal(array $series, float $scale, string $unit): ?float
    {
        $numerator = 0.0;
        $denominator = 0.0;
        foreach ($series as $point) {
            if ($point['parts'] !== null) {
                $numerator += $point['parts'][0];
                $denominator += $point['parts'][1];
            }
        }

        return $denominator > 0 ? $this->ratio($numerator, $denominator, $scale, $unit) : null;
    }

    private function format(string $metric, ?float $value): string
    {
        if ($value === null) {
            return '—';
        }if ($metric === 'monitor_status') {
            return [0 => __('Paused'), 1 => __('Not checked yet'), 2 => __('Up'), 8 => __('Seems down'), 9 => __('Down')][(int) $value] ?? __('Unknown');
        }

        return match (MetricRegistry::get($metric)->unit) {
            'ratio' => Number::format($value, 3, locale: app()->getLocale()), 'seconds' => Number::format($value, 0, locale: app()->getLocale()).' s', 'score' => Number::format($value, 0, locale: app()->getLocale()).'/100', 'percent' => Number::format($value, 2, locale: app()->getLocale()).'%', 'ms' => Number::format($value, 1, locale: app()->getLocale()).' ms',default => Number::format($value, 0, locale: app()->getLocale())
        };
    }

    /**
     * Whether the last successful collection is older than the source's schedule allows.
     * With collection switched off (the demo) nothing refreshes a source, so its age alone is not a fault.
     */
    /**
     * Data older than three days means the provider is behind. A feed is different: its newest
     * entry is simply the last post, and a blog that posts weekly is not late. A successful recent
     * collection is all a feed can show, and overdue() already covers that.
     */
    private function delayed(Source $source, CarbonImmutable $today): bool
    {
        if ($source->kind === 'feed') {
            return false;
        }

        return $source->latest_data_date && $source->latest_data_date < $today->subDays(3)->toDateString();
    }

    private function overdue(Source $source, CarbonImmutable $now): bool
    {
        if (! config('metribay.collection.enabled', true)) {
            return false;
        }

        return $source->last_success_at->lt($now->subHours(match ($source->kind) {
            'pagespeed' => 36,
            'uptimerobot' => 2,
            default => 8,
        }));
    }

    /**
     * The latest stored monitor observation, independent of the selected reporting period.
     * Down or Seems down is a current incident only when that observation is recent and the fetch is fresh.
     *
     * @return array{value: int, date: string, checked_at: string|null, incident: bool, withheld: 'disabled'|'pending'|'failed'|'stale'|null}|null
     */
    private function currentMonitor(Source $source, ?DailyMetric $latest, CarbonImmutable $now, string $recentSince): ?array
    {
        if ($source->kind !== 'uptimerobot' || $latest === null) {
            return null;
        }
        $today = $now->setTimezone($source->reporting_timezone)->startOfDay();
        $recent = $latest->date->toDateString() >= $recentSince;
        $stale = $source->latest_data_date && $source->latest_data_date < $today->subDays(3)->toDateString();
        $withheld = match (true) {
            ! $source->enabled => 'disabled',
            ! $source->last_success_at => 'pending',
            $source->consecutive_failures > 0 || $this->overdue($source, $now) => 'failed',
            $stale || ! $recent => 'stale',
            default => null,
        };
        $value = (int) $latest->value;
        $checked = $latest->window_end ?? $latest->observed_at;

        return [
            'value' => $value,
            'date' => $latest->date->toDateString(),
            'checked_at' => $checked?->utc()->toIso8601String(),
            'incident' => $withheld === null && in_array($value, [8, 9], true),
            'withheld' => $withheld,
        ];
    }
}
