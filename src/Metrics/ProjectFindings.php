<?php

namespace Metribay\Core\Metrics;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Metribay\Core\Models\ChannelDay;
use Metribay\Core\Models\DailyMetric;
use Metribay\Core\Models\ProjectEvent;
use Metribay\Core\Models\SearchQuery;
use Metribay\Core\Services\AudienceBreakdowns;
use Metribay\Core\Services\ProviderCatalog;
use Metribay\Core\Services\SearchQueries;

/**
 * Up to three recent findings for a project, from data already stored in the workspace.
 * A current monitor incident comes first, then the largest qualifying fall in Google search clicks,
 * then the largest day of visits that jumped mostly through one channel.
 * See docs/PROJECT_PAGE.md for the thresholds and display rules.
 */
class ProjectFindings
{
    public const MIN_CLICK_LOSS = 25;

    public const MIN_CLICK_RATIO = 0.20;

    /** A traffic spike: a day with at least this many visits above the usual day ... */
    public const MIN_SPIKE_VISITS = 100;

    /** ... at least this many times the usual day ... */
    public const MIN_SPIKE_RATIO = UnusualDays::HIGH_RATIO;

    /** ... where one channel brought at least this share of the extra visits, and the other channels together stayed under MIN_SPIKE_RATIO of their usual day. */
    public const MIN_SPIKE_CHANNEL_SHARE = 0.6;

    /** The usual day is the median of this many days before the spike, ... */
    private const BASELINE = UnusualDays::BASELINE;

    /** ... of which at least this many must be known and final (the same rule as the unusual days on charts). */
    private const MIN_BASELINE_DAYS = UnusualDays::MIN_BASELINE_DAYS;

    private const WINDOW = 7;

    private const MAX = 3;

    /** @var list<string> */
    private const DEPLOY_ORIGINS = ['github_release', 'github_deployment', 'azure_devops_deployment'];

    /**
     * @param  list<array<string, mixed>>  $sources  Project sources from DashboardData, including current_monitor and hidden_keys.
     * @return array{findings: list<array<string, mixed>>, checked: bool, notes: list<string>}
     */
    public function forSources(array $sources, int $projectId, ?CarbonImmutable $now = null): array
    {
        $now = ($now ?? CarbonImmutable::now('UTC'))->utc();
        $notes = [];
        $checked = false;
        $incidents = [];
        foreach ($sources as $source) {
            if (($source['kind'] ?? '') !== 'uptimerobot') {
                continue;
            }
            $monitor = $source['current_monitor'] ?? null;
            if (! is_array($monitor)) {
                continue;
            }
            if ($monitor['withheld'] === null && in_array($monitor['value'], [2, 8, 9], true)) {
                $checked = true;
            }
            if (! empty($monitor['incident'])) {
                $incidents[] = $this->incident($source, $monitor);
            } elseif ($note = $this->monitorNote($source, $monitor)) {
                $notes[] = $note;
            }
        }

        $losses = [];
        foreach ($sources as $source) {
            if (! self::isSearchSite($source)) {
                continue;
            }
            $result = $this->search($source, $projectId, $now);
            $checked = $checked || $result['checked'];
            if ($result['note'] !== null) {
                $notes[] = $result['note'];
            }
            if ($result['finding'] !== null) {
                $losses[] = $result['finding'];
            }
        }
        usort($losses, fn (array $a, array $b): int => [$b['loss'], $a['source_id']] <=> [$a['loss'], $b['source_id']]);

        $trafficIds = $this->channelSourceIds($sources);
        $spikes = [];
        foreach ($sources as $source) {
            if (! in_array((int) $source['id'], $trafficIds, true) || ($source['status'] ?? '') !== 'healthy' || ! ($source['enabled'] ?? false)) {
                continue;
            }
            $result = $this->spike($source, $now);
            $checked = $checked || $result['checked'];
            if ($result['finding'] !== null) {
                $spikes[] = $result['finding'];
            }
        }
        usort($spikes, fn (array $a, array $b): int => [$b['loss'], $a['source_id']] <=> [$a['loss'], $b['source_id']]);

        $hasMonitor = array_filter($sources, fn (array $source): bool => ($source['kind'] ?? '') === 'uptimerobot') !== [];
        $hasSearch = array_filter($sources, self::isSearchSite(...)) !== [];
        if ($sources !== [] && ! $hasMonitor && ! $hasSearch && $trafficIds === []) {
            $notes[] = __('These checks look for a current UptimeRobot incident, a fall in Google Search Console clicks and a jump in visits from one channel. Connect UptimeRobot, Search Console or an analytics source with channels to see them.');
        }

        $findings = array_values(array_filter([$incidents ? $this->monitorFinding($incidents) : null, $losses[0] ?? null, $spikes[0] ?? null]));

        return ['findings' => array_slice($findings, 0, self::MAX), 'checked' => $checked, 'notes' => $notes];
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array{value: int, date: string, checked_at: ?string, incident: bool, withheld: ?string}  $monitor
     * @return array<string, mixed>
     */
    private function incident(array $source, array $monitor): array
    {
        $hidden = $source['hidden_keys'] ?? [];

        return [
            'source_id' => (int) $source['id'],
            'label' => (string) $source['label'],
            'value' => (int) $monitor['value'],
            'checked' => $this->checked($monitor['checked_at'] ?? null, (string) $monitor['date']),
            'anchor' => in_array('monitor_status', $hidden, true) ? 'source-attention-'.$source['id'] : 'chart-'.$source['id'].'-monitor_status',
        ];
    }

    /**
     * @param  list<array{source_id: int, label: string, value: int, checked: string, anchor: string}>  $incidents
     * @return array<string, mixed>
     */
    private function monitorFinding(array $incidents): array
    {
        $titles = [];
        $evidence = [];
        foreach ($incidents as $incident) {
            $status = $this->statusLabel($incident['value']);
            $titles[] = __(':label: :status.', ['label' => $incident['label'], 'status' => $status]);
            $checked = __(':provider · checked :time', ['provider' => 'UptimeRobot', 'time' => $incident['checked']]);
            $evidence[] = count($incidents) > 1 ? $incident['label'].' · '.$checked : $checked;
        }

        return [
            'kind' => 'monitor_incident', 'source_id' => $incidents[0]['source_id'], 'loss' => 0.0,
            'title' => implode(' ', $titles), 'evidence' => implode(' ', $evidence), 'extra' => null, 'context' => null,
            'action' => __('Open Reliability'), 'anchor' => count($incidents) === 1 ? $incidents[0]['anchor'] : 'group-reliability', 'period' => ['days' => self::WINDOW],
        ];
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  array{value: int, date: string, checked_at: ?string, withheld: ?string}  $monitor
     */
    private function monitorNote(array $source, array $monitor): ?string
    {
        if ($monitor['withheld'] === null && in_array($monitor['value'], [0, 1], true)) {
            return 'UptimeRobot · '.$source['label'].' · '.$this->statusLabel($monitor['value']);
        }
        if (! in_array((int) $monitor['value'], [8, 9], true)) {
            return null;
        }
        $replace = ['label' => (string) $source['label'], 'status' => $this->statusLabel((int) $monitor['value']), 'time' => $this->checked($monitor['checked_at'] ?? null, (string) $monitor['date'])];

        return match ($monitor['withheld'] ?? null) {
            'disabled' => __('Last known result for :label: :status, checked :time. The monitor is paused, so this is not a current incident.', $replace),
            'failed' => __('Last known result for :label: :status, checked :time. The latest check failed, so this is not a current incident.', $replace),
            'stale' => __('Last known result for :label: :status, checked :time. The data is stale, so this is not a current incident.', $replace),
            default => __('Last known result for :label: :status. The monitor has not reported a current check, so this is not a current incident.', $replace),
        };
    }

    /**
     * @param  array<string, mixed>  $source
     * @return array{checked: bool, note: ?string, finding: ?array<string, mixed>}
     */
    private function search(array $source, int $projectId, CarbonImmutable $now): array
    {
        $property = (string) $source['label'];
        if (($source['status'] ?? '') !== 'healthy' || ! ($source['enabled'] ?? false)) {
            $note = match ($source['status'] ?? '') {
                'disabled' => __('Google Search Console for :property is paused, so clicks were not compared.', ['property' => $property]),
                'pending' => __('Google Search Console for :property is still importing, so clicks were not compared.', ['property' => $property]),
                'delayed' => __('Google Search Console for :property is delayed, so clicks were not compared.', ['property' => $property]),
                default => __('Google Search Console for :property needs attention, so clicks were not compared.', ['property' => $property]),
            };

            return ['checked' => false, 'note' => $note, 'finding' => null];
        }

        $today = $now->setTimezone((string) $source['reporting_timezone'])->startOfDay();
        $rows = DailyMetric::query()->where('source_id', $source['id'])->where('metric', 'clicks')
            ->where('date', '>=', $today->subDays(21)->toDateString())->where('date', '<=', $today->toDateString())->orderBy('date')->get();
        $end = $rows->filter(fn (DailyMetric $row): bool => ! $row->is_partial)->last();
        if ($end === null) {
            return ['checked' => false, 'note' => __('Google Search Console for :property has no final daily click total in the last 7 days.', ['property' => $property]), 'finding' => null];
        }
        $endDate = $end->date->toDateString();
        if ($endDate < $today->subDays(self::WINDOW - 1)->toDateString()) {
            return ['checked' => false, 'note' => __('The latest final click day for :property is :end, which is outside the last 7 days, so the change was not checked.', ['property' => $property, 'end' => $this->day($endDate)]), 'finding' => null];
        }

        $endDay = CarbonImmutable::parse($endDate);
        $currentStart = $endDay->subDays(self::WINDOW - 1);
        $previousEnd = $currentStart->subDay();
        $previousStart = $previousEnd->subDays(self::WINDOW - 1);
        $byDate = $rows->keyBy(fn (DailyMetric $row): string => $row->date->toDateString());
        $current = $this->sum($byDate, $currentStart);
        $previous = $this->sum($byDate, $previousStart);
        if ($current === null || $previous === null) {
            return ['checked' => false, 'note' => __('Google Search Console for :property is missing final daily click totals for the 14 days ending :end.', ['property' => $property, 'end' => $this->day($endDate)]), 'finding' => null];
        }
        if ($previous <= 0) {
            return ['checked' => false, 'note' => __('Google Search Console for :property was not compared because the previous 7 days (:range) had no clicks.', ['property' => $property, 'range' => $this->range($previousStart->toDateString(), $previousEnd->toDateString())]), 'finding' => null];
        }
        $loss = $previous - $current;
        if (! $this->qualifies($previous, $current)) {
            return ['checked' => true, 'note' => null, 'finding' => null];
        }

        $named = $this->namedLoss((int) $source['id'], $currentStart->toDateString(), $endDate, $previousStart->toDateString(), $previousEnd->toDateString());
        $hidden = $source['hidden_keys'] ?? [];
        $range = $this->range($currentStart->toDateString(), $endDate);
        $opensQueries = $named !== null && ! in_array(SearchQueries::CHART_KEY, $hidden, true);
        $clicksHidden = in_array('clicks', $hidden, true);
        $anchor = match (true) {
            $opensQueries => 'queries-search-'.$source['id'].'-ranked',
            $clicksHidden => 'hidden-charts',
            default => 'chart-'.$source['id'].'-clicks',
        };
        $action = match (true) {
            $opensQueries => __('Open Top queries, :range', ['range' => $range]),
            $clicksHidden => __('Hidden charts'),
            default => __('Open Search, :range', ['range' => $range]),
        };

        return ['checked' => true, 'note' => null, 'finding' => [
            'kind' => 'search_clicks', 'source_id' => (int) $source['id'], 'loss' => $loss,
            'title' => __('Search clicks fell on :property', ['property' => $property]),
            'evidence' => __(':provider recorded :current clicks from :start to :end, down from :previous in the previous 7 days (:previous_range).', [
                'provider' => 'Google Search Console', 'current' => $this->count($current), 'previous' => $this->count($previous),
                'start' => $this->day($currentStart->toDateString()), 'end' => $this->day($endDate),
                'previous_range' => $this->range($previousStart->toDateString(), $previousEnd->toDateString()),
            ]),
            'extra' => $named ? __('“:query” fell from :previous to :current clicks over those same dates.', ['query' => $named['query'], 'previous' => $this->count($named['previous']), 'current' => $this->count($named['current'])]) : null,
            'context' => $this->context($projectId, $currentStart->toDateString(), $endDate),
            'action' => $action,
            'anchor' => $anchor,
            'period' => ['from' => $currentStart->toDateString(), 'to' => $endDate],
        ]];
    }

    /**
     * A Search Console source of a website. A social profile's source has clicks of its own that these checks leave out.
     *
     * @param  array<string, mixed>  $source
     */
    private static function isSearchSite(array $source): bool
    {
        return ($source['kind'] ?? '') === 'gsc' && in_array('clicks', $source['metric_keys'] ?? ['clicks'], true);
    }

    /**
     * Sources that store visits per channel and day (Google Analytics 4 and Matomo; PostHog in the samples).
     *
     * @param  list<array<string, mixed>>  $sources
     * @return list<int>
     */
    private function channelSourceIds(array $sources): array
    {
        $ids = array_map(fn (array $source): int => (int) $source['id'], $sources);
        if ($ids === []) {
            return [];
        }

        return ChannelDay::query()->whereIn('source_id', $ids)->distinct()->pluck('source_id')->map(fn ($id): int => (int) $id)->values()->all();
    }

    /**
     * The largest day in the last seven final days whose visits jumped well above the usual day, mostly through one channel.
     * Bot traffic and a link tagged with the wrong source both look like this. The usual day is the median of the 14 days before.
     *
     * @param  array<string, mixed>  $source
     * @return array{checked: bool, finding: ?array<string, mixed>}
     */
    private function spike(array $source, CarbonImmutable $now): array
    {
        $today = $now->setTimezone((string) $source['reporting_timezone'])->startOfDay();
        $from = $today->subDays(self::WINDOW + self::BASELINE)->toDateString();
        $rows = ChannelDay::query()->where('source_id', $source['id'])->where('date', '>=', $from)->where('date', '<=', $today->toDateString())->get()
            ->groupBy(fn (ChannelDay $row): string => $row->date->toDateString());
        // A day without visits has no channel rows; a final zero in the daily visits makes it a known day.
        $quiet = DailyMetric::query()->where('source_id', $source['id'])->where('metric', 'visits')->where('value', 0)->where('is_partial', false)
            ->where('date', '>=', $from)->where('date', '<=', $today->toDateString())->get()
            ->map(fn (DailyMetric $row): string => $row->date->toDateString())->flip();
        $day = function (string $date) use ($rows, $quiet): ?array {
            $day = $rows->get($date);
            if ($day === null) {
                return $quiet->has($date) ? [] : null;
            }
            if ($day->contains(fn (ChannelDay $row): bool => $row->is_partial)) {
                return null;
            }

            return $day->mapWithKeys(fn (ChannelDay $row): array => [$row->channel => $row->visits])->all();
        };

        $checked = false;
        $spikes = [];
        for ($i = self::WINDOW; $i >= 1; $i--) {
            $date = $today->subDays($i);
            $channels = $day($date->toDateString());
            if ($channels === null) {
                continue;
            }
            $baseline = [];
            for ($j = 1; $j <= self::BASELINE; $j++) {
                $before = $day($date->subDays($j)->toDateString());
                if ($before !== null) {
                    $baseline[] = $before;
                }
            }
            if (count($baseline) < self::MIN_BASELINE_DAYS) {
                continue;
            }
            $checked = true;
            $visits = array_sum($channels);
            $usual = $this->median(array_map(fn (array $before): float => (float) array_sum($before), $baseline));
            $extra = $visits - $usual;
            if ($extra < self::MIN_SPIKE_VISITS || $visits + 1e-9 < self::MIN_SPIKE_RATIO * $usual) {
                continue;
            }
            $lead = null;
            foreach ($channels as $channel => $count) {
                $channelUsual = $this->median(array_map(fn (array $before): float => (float) ($before[$channel] ?? 0.0), $baseline));
                $gain = $count - $channelUsual;
                if ($lead === null || $gain > $lead['gain'] || ($gain === $lead['gain'] && strcmp((string) $channel, $lead['channel']) < 0)) {
                    $lead = ['channel' => (string) $channel, 'visits' => $count, 'usual' => $channelUsual, 'gain' => $gain];
                }
            }
            if ($lead === null || self::MIN_SPIKE_CHANNEL_SHARE * $extra > $lead['gain'] + 1e-9) {
                continue;
            }
            // When the other channels jumped as well, the rise is broad, not one channel's.
            $restUsual = $this->median(array_map(fn (array $before): float => (float) array_sum($before) - (float) ($before[$lead['channel']] ?? 0.0), $baseline));
            if ($visits - $lead['visits'] + 1e-9 >= self::MIN_SPIKE_RATIO * $restUsual) {
                continue;
            }
            $spikes[] = ['date' => $date->toDateString(), 'visits' => $visits, 'usual' => $usual, 'extra' => $extra, 'lead' => $lead];
        }
        if ($spikes === []) {
            return ['checked' => $checked, 'finding' => null];
        }
        // The largest jump wins; on a tie, the earlier day.
        usort($spikes, fn (array $a, array $b): int => [$b['extra'], $a['date']] <=> [$a['extra'], $b['date']]);
        $best = $spikes[0];

        $channel = __(AudienceBreakdowns::CHANNEL_LABELS[$best['lead']['channel']] ?? 'Other');
        $hidden = in_array('acquisition', $source['hidden_keys'] ?? [], true);
        $date = $this->day($best['date']);

        return ['checked' => true, 'finding' => [
            'kind' => 'traffic_spike', 'source_id' => (int) $source['id'], 'loss' => $best['extra'],
            'title' => __('Visits jumped through one channel on :property', ['property' => (string) $source['label']]),
            'evidence' => __(':provider recorded :visits visits on :date, against a usual :usual a day in the 14 days before. :channel brought :channel_visits of them, usually :channel_usual.', [
                'provider' => ProviderCatalog::all()[$source['kind']]['label'] ?? (string) $source['kind'], 'visits' => $this->count($best['visits']), 'date' => $date, 'usual' => $this->count($best['usual']),
                'channel' => $channel, 'channel_visits' => $this->count($best['lead']['visits']), 'channel_usual' => $this->count($best['lead']['usual']),
            ]),
            'extra' => __('A jump from one channel is often automated traffic or a link tagged with the wrong source. Check that day’s referrers and landing pages before reading it as growth.'),
            'context' => null,
            'action' => $hidden ? __('Hidden charts') : __('Open Acquisition, :range', ['range' => $date]),
            'anchor' => $hidden ? 'hidden-charts' : 'breakdown-acquisition',
            'period' => ['from' => $best['date'], 'to' => $best['date']],
        ]];
    }

    /** @param non-empty-list<float> $values */
    private function median(array $values): float
    {
        return UnusualDays::median($values);
    }

    /** @param Collection<string, DailyMetric> $rows */
    private function sum($rows, CarbonImmutable $start): ?float
    {
        $total = 0.0;
        for ($i = 0; $i < self::WINDOW; $i++) {
            $row = $rows->get($start->addDays($i)->toDateString());
            if ($row === null || $row->is_partial) {
                return null;
            }
            $total += (float) $row->value;
        }

        return $total;
    }

    private function qualifies(float $previous, float $current): bool
    {
        if ($previous <= 0) {
            return false;
        }
        $loss = $previous - $current;

        return $loss >= self::MIN_CLICK_LOSS && ($loss / $previous) + 1e-9 >= self::MIN_CLICK_RATIO;
    }

    /** @return array{query: string, previous: float, current: float}|null */
    private function namedLoss(int $sourceId, string $currentStart, string $currentEnd, string $previousStart, string $previousEnd): ?array
    {
        $rows = SearchQuery::query()->where('source_id', $sourceId)->where('days', self::WINDOW)->where('is_partial', false)
            ->where(function ($query) use ($currentStart, $currentEnd, $previousStart, $previousEnd): void {
                $query->where(fn ($query) => $query->where('previous', false)->whereDate('start_date', $currentStart)->whereDate('end_date', $currentEnd))
                    ->orWhere(fn ($query) => $query->where('previous', true)->whereDate('start_date', $previousStart)->whereDate('end_date', $previousEnd));
            })->get();
        $best = null;
        foreach ($rows->where('previous', false)->groupBy('query') as $text => $currentRows) {
            if ($currentRows->count() !== 1) {
                continue;
            }
            $previousRows = $rows->where('previous', true)->whereStrict('query', (string) $text);
            if ($previousRows->count() !== 1) {
                continue;
            }
            $current = (float) $currentRows->first()->clicks;
            $previous = (float) $previousRows->first()->clicks;
            if (! $this->qualifies($previous, $current)) {
                continue;
            }
            $loss = $previous - $current;
            if ($best === null || $loss > $best['loss'] || ($loss === $best['loss'] && strcmp((string) $text, $best['query']) < 0)) {
                $best = ['query' => (string) $text, 'previous' => $previous, 'current' => $current, 'loss' => $loss];
            }
        }

        return $best === null ? null : ['query' => $best['query'], 'previous' => $best['previous'], 'current' => $best['current']];
    }

    private function context(int $projectId, string $from, string $to): ?string
    {
        $start = CarbonImmutable::parse($from);
        $end = CarbonImmutable::parse($to);
        $hits = [];
        foreach (ProjectEvent::query()->where('project_id', $projectId)->whereIn('origin', self::DEPLOY_ORIGINS)->orderBy('date')->get() as $event) {
            foreach ($event->occurrencesBetween($start, $end) as $date) {
                $hits[] = $event->title.' ('.$this->day($date).')';
            }
        }
        if ($hits === []) {
            return null;
        }

        return __('Also recorded in this window: :items.', ['items' => implode(', ', array_slice($hits, 0, 2))]);
    }

    private function statusLabel(int $value): string
    {
        return [0 => __('Paused'), 1 => __('Not checked yet'), 8 => __('Seems down'), 9 => __('Down')][$value] ?? __('Unknown');
    }

    private function checked(?string $iso, string $date): string
    {
        return $iso ? CarbonImmutable::parse($iso)->utc()->translatedFormat('j M Y, H:i').' UTC' : $this->day($date);
    }

    private function day(string $date): string
    {
        return CarbonImmutable::parse($date)->translatedFormat('j M Y');
    }

    private function range(string $from, string $to): string
    {
        $start = CarbonImmutable::parse($from);
        $end = CarbonImmutable::parse($to);
        if ($from === $to) {
            return $end->translatedFormat('j M Y');
        }

        return $start->translatedFormat($start->year === $end->year ? 'j M' : 'j M Y').' – '.$end->translatedFormat('j M Y');
    }

    private function count(float $value): string
    {
        return Number::format($value, 0, locale: app()->getLocale());
    }
}
