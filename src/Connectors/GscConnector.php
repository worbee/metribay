<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

use Carbon\CarbonImmutable;

final class GscConnector extends AbstractConnector
{
    /** Queries kept per reporting window; Search Console returns them by clicks, most first. */
    public const QUERY_LIMIT = 500;

    /** Rows read from the previous window, only to compare the current queries with it. */
    private const PREVIOUS_LIMIT = 2000;

    /** Queries kept per archived month, so a month compared with another still finds most of the same queries. */
    public const MONTH_LIMIT = 1000;

    /** Search Console keeps 16 months of data; older months would be incomplete. */
    public const ARCHIVE_MONTHS = 16;

    /** Months archived per collection, newest first: a new data source fills its history over its first collections. */
    public const MONTHS_PER_COLLECTION = 4;

    /** Google reports its AI features (AI Overviews and AI Mode) from this day on. */
    public const AI_SINCE = '2026-05-18';

    /** Prefix of a platform property: a YouTube, Instagram, TikTok or X profile instead of a website. */
    public const PLATFORM_PREFIX = 'sc-creator-profile:';

    /** Platforms Search Console has properties for, by the host in the property's address. */
    private const PLATFORMS = ['youtube.com' => 'YouTube', 'instagram.com' => 'Instagram', 'tiktok.com' => 'TikTok', 'x.com' => 'X'];

    /** Whether the property is a social or video profile. Its clicks go to that profile, never to the project's website. */
    public static function isPlatform(mixed $property): bool
    {
        return is_string($property) && str_starts_with($property, self::PLATFORM_PREFIX);
    }

    /** "YouTube · handle" for a platform property; the property itself when its platform is unknown. */
    public static function platformName(string $property, ?string $handle = null): string
    {
        [$host, $profile] = explode('/', substr($property, strlen(self::PLATFORM_PREFIX)), 2) + [1 => ''];
        $platform = self::PLATFORMS[strtolower($host)] ?? null;
        $handle = $handle !== null && trim($handle) !== '' ? trim($handle) : $profile;

        return $platform === null ? $property : ($handle === '' ? $platform : $platform.' · '.$handle);
    }

    public function collect(SourceConfiguration $source, array $credentials, CarbonImmutable $now): CollectionResult
    {
        if ($source->reportingTimezone !== 'America/Los_Angeles') {
            throw new ConnectorException('Search Console daily dates require America/Los_Angeles reporting timezone.');
        }
        [$start, $today] = $this->window($source, $now, 3);
        $site = $this->text($source->config['site_url'] ?? null, 'Search Console property');
        $token = (new GoogleToken($this->http))->fetch($credentials, 'https://www.googleapis.com/auth/webmasters.readonly');
        $headers = ['Authorization' => 'Bearer '.$token];
        $data = $this->json($this->http->request('GET', 'https://searchconsole.googleapis.com/webmasters/v3/sites', ['headers' => $headers]), 'Search Console property list');
        $visible = false;
        foreach ($this->list($data['siteEntry'] ?? [], 'Search Console') as $raw) {
            $entry = $this->object($raw, 'Search Console');
            if (($entry['siteUrl'] ?? null) === $site && ($entry['permissionLevel'] ?? null) !== 'siteUnverifiedUser') {
                $visible = true;
            }
        }
        if (! $visible) {
            throw new SearchConsoleUnverified;
        }
        $query = function (string $state, CarbonImmutable $start, string $scope = 'overall') use ($site, $headers, $today): array {
            $data = $this->json($this->http->request('POST', 'https://searchconsole.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query', [
                'headers' => $headers, 'json' => [
                    'startDate' => $start->toDateString(), 'endDate' => $today->toDateString(),
                    'dimensions' => ['date'], 'rowLimit' => 25000, 'dataState' => $state,
                ] + ($scope === 'overall' ? [] : ['scope' => $scope]),
            ]), 'Search Console');
            $rows = $this->list($data['rows'] ?? [], 'Search Console');
            if (count($rows) >= 25000) {
                throw new ConnectorException('Search Console reached its row limit; incomplete data was rejected.');
            }
            $parsed = [];
            foreach ($rows as $raw) {
                $row = $this->object($raw, 'Search Console');
                $keys = $this->list($row['keys'] ?? null, 'Search Console');
                $date = $this->date($keys[0] ?? null, 'Search Console');
                if (count($keys) !== 1 || isset($parsed[$date]) || $date < $start->toDateString() || $date > $today->toDateString()) {
                    throw new ConnectorException('Search Console returned a duplicate or out-of-window daily dimension.');
                }
                $parsed[$date] = ['impressions' => $this->number($row['impressions'] ?? null, 'Search Console'),
                    'clicks' => $this->number($row['clicks'] ?? null, 'Search Console')];
            }
            ksort($parsed);

            return $parsed;
        };
        $platform = self::isPlatform($site);
        $final = $query('final', $start);
        $all = $query('all', $start);
        $boundary = $final === [] ? null : max(array_keys($final));
        $daily = [];
        foreach ($all as $date => $metrics) {
            foreach ($metrics as $metric => $value) {
                $daily[] = $this->daily($platform ? 'profile_'.$metric : $metric, $date, $value, $boundary === null || $date > $boundary);
            }
        }
        $latest = $all === [] ? null : max(array_keys($all));
        $queries = $this->queries($site, $headers, $latest, $boundary);
        $queryMonths = $this->queryMonths($site, $headers, $boundary, $source->archivedQueryMonths);
        // What follows is extra: when it cannot be read, the metrics above are saved and what is stored stays.
        $errors = [];
        if (! $platform && $latest !== null) {
            try {
                foreach ($query('all', $this->aiStart($source, $now, $start), 'generativeAi') as $date => $metrics) {
                    foreach ($metrics as $metric => $value) {
                        $daily[] = $this->daily('ai_'.$metric, $date, $value, $boundary === null || $date > $boundary);
                    }
                }
            } catch (ConnectorException $exception) {
                $errors['ai'] = $exception->getMessage();
            }
        }
        $lists = [];
        $dimensions = [];
        foreach ($source->breakdownLists && $latest !== null ? SearchLists::DIMENSIONS : [] as $dimension) {
            try {
                array_push($lists, ...$this->lists($site, $headers, $dimension, CarbonImmutable::parse($latest), $boundary));
                $dimensions[] = $dimension;
            } catch (ConnectorException $exception) {
                $errors[$dimension] = $exception->getMessage();
            }
        }

        return new CollectionResult(daily: $daily, queries: $queries, queryMonths: $queryMonths, breakdownErrors: $errors, searchLists: $lists, searchDimensions: $dimensions);
    }

    /**
     * Page evidence for a bounded set of exact queries, with final web-search data only.
     * Separate page and query lists cannot establish which page actually ranked.
     *
     * @param  list<string>  $queries
     * @param  array<string, mixed>  $credentials
     * @return list<array{query: string, page: string, clicks: float, impressions: float, position: float, start: string, end: string}>
     */
    public function improvementTargets(string $site, array $queries, array $credentials, CarbonImmutable $now): array
    {
        if (self::isPlatform($site) || count($queries) > 10) {
            throw new ConnectorException('Invalid Search Console improvement request.');
        }
        if ($queries === []) {
            return [];
        }
        $headers = ['Authorization' => 'Bearer '.(new GoogleToken($this->http))->fetch($credentials, 'https://www.googleapis.com/auth/webmasters.readonly')];
        $end = $now->setTimezone('America/Los_Angeles')->subDays(4)->toDateString();
        $start = CarbonImmutable::parse($end, 'America/Los_Angeles')->subDays(89)->toDateString();
        $targets = [];
        foreach ($queries as $query) {
            $data = $this->json($this->http->request('POST', 'https://searchconsole.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query', [
                'headers' => $headers, 'json' => ['startDate' => $start, 'endDate' => $end, 'dimensions' => ['page'], 'type' => 'web', 'dataState' => 'final', 'rowLimit' => 20,
                    'dimensionFilterGroups' => [['filters' => [['dimension' => 'query', 'operator' => 'equals', 'expression' => $query]]]]],
            ], 12), 'Search Console');
            $rows = $this->list($data['rows'] ?? [], 'Search Console');
            if (count($rows) >= 20) {
                continue; // An incomplete list cannot establish the dominant landing page.
            }
            $pages = [];
            foreach ($rows as $raw) {
                $row = $this->object($raw, 'Search Console');
                $keys = $this->list($row['keys'] ?? null, 'Search Console');
                $page = $this->text($keys[0] ?? null, 'Search Console page', 2048);
                if (count($keys) !== 1 || isset($pages[$page])) {
                    throw new ConnectorException('Search Console returned duplicate page evidence.');
                }
                $pages[$page] = ['query' => $query, 'page' => $page, 'clicks' => $this->number($row['clicks'] ?? null, 'Search Console'),
                    'impressions' => $this->number($row['impressions'] ?? null, 'Search Console'), 'position' => $this->number($row['position'] ?? null, 'Search Console'), 'start' => $start, 'end' => $end];
            }
            usort($pages, fn (array $a, array $b): int => $b['impressions'] <=> $a['impressions']);
            $best = $pages[0] ?? null;
            if ($best !== null && $best['impressions'] > 0 && $best['position'] > 0
                && $best['impressions'] >= 0.6 * array_sum(array_column($pages, 'impressions'))) {
                $targets[] = $best;
            }
        }

        return $targets;
    }

    /** The whole window the first time, so a data source older than this metric gets its history; then only recent days. */
    private function aiStart(SourceConfiguration $source, CarbonImmutable $now, CarbonImmutable $start): CarbonImmutable
    {
        if (! in_array('ai_impressions', $source->storedMetrics, true)) {
            [$start] = $this->window(new SourceConfiguration($source->kind, $source->config, $source->reportingTimezone), $now, 3);
        }

        return $start->max(CarbonImmutable::parse(self::AI_SINCE, $source->reportingTimezone));
    }

    /**
     * Top pages, countries or devices for the 7, 30 and 90 days that end on the latest reported date, and the same
     * items in the window before. Google counts pages one by one, so they can add up to more than the site's total.
     *
     * @param  array<string, string>  $headers
     * @return list<array{dimension: string, days: int, previous: bool, start_date: string, end_date: string, item: string, clicks: float, impressions: float, position: float|null, is_partial: bool}>
     */
    private function lists(string $site, array $headers, string $dimension, CarbonImmutable $end, ?string $boundary): array
    {
        $read = function (CarbonImmutable $from, CarbonImmutable $to, int $limit) use ($site, $headers, $dimension): array {
            $rows = [];
            foreach ($this->rows($site, $headers, $dimension, $from, $to, $limit) as $item => $row) {
                $rows[] = ['item' => (string) $item] + $row;
            }

            return SearchLists::totals($dimension, $rows);
        };
        $lists = [];
        foreach ([7, 30, 90] as $days) {
            $start = $end->subDays($days - 1);
            // A few more rows than are kept, because names that become one (unknown countries) take fewer places.
            $current = array_slice($read($start, $end, SearchLists::PREVIOUS_LIMIT), 0, SearchLists::LIMIT, true);
            $previousEnd = $start->subDay();
            $previousStart = $previousEnd->subDays($days - 1);
            $previous = $current === [] ? [] : array_intersect_key($read($previousStart, $previousEnd, SearchLists::PREVIOUS_LIMIT), $current);
            foreach ([[$current, false, $start, $end], [$previous, true, $previousStart, $previousEnd]] as [$set, $isPrevious, $from, $to]) {
                foreach ($set as $item => $row) {
                    $lists[] = ['dimension' => $dimension, 'days' => $days, 'previous' => $isPrevious, 'start_date' => $from->toDateString(), 'end_date' => $to->toDateString(), 'item' => (string) $item] + $row
                        + ['is_partial' => $boundary === null || $to->toDateString() > $boundary];
                }
            }
        }

        return $lists;
    }

    /**
     * Top queries of complete calendar months whose data is final and that are not archived yet.
     *
     * @param  array<string, string>  $headers
     * @param  list<string>  $archived
     * @return list<array{month: string, start_date: string, end_date: string, weeks: int|null, rows: list<array{query: string, clicks: float, impressions: float, position: float|null}>}>
     */
    private function queryMonths(string $site, array $headers, ?string $boundary, array $archived): array
    {
        if ($boundary === null) {
            return [];
        }
        $final = CarbonImmutable::parse($boundary);
        $earliest = $final->subMonthsNoOverflow(self::ARCHIVE_MONTHS);
        $months = [];
        // The newest month that ends on or before the last final date.
        for ($month = $final->addDay()->startOfMonth()->subMonthNoOverflow(); $month->gte($earliest) && count($months) < self::MONTHS_PER_COLLECTION; $month = $month->subMonthNoOverflow()) {
            if (in_array($month->format('Y-m'), $archived, true)) {
                continue;
            }
            $end = $month->endOfMonth()->startOfDay();
            $rows = [];
            foreach ($this->queryRows($site, $headers, $month, $end, self::MONTH_LIMIT) as $text => $row) {
                $rows[] = ['query' => (string) $text] + $row;
            }
            $months[] = ['month' => $month->toDateString(), 'start_date' => $month->toDateString(), 'end_date' => $end->toDateString(), 'weeks' => null, 'rows' => $rows];
        }

        return $months;
    }

    /**
     * Top queries for the 7, 30 and 90 days that end on the latest reported date, plus the same queries in the window before.
     * Search Console leaves out rare (anonymized) queries, so their clicks can add up to less than the site total.
     *
     * @param  array<string, string>  $headers
     * @return list<array{days: int, previous: bool, start_date: string, end_date: string, query: string, clicks: float, impressions: float, position: float|null, is_partial: bool}>
     */
    private function queries(string $site, array $headers, ?string $latest, ?string $boundary): array
    {
        if ($latest === null) {
            return [];
        }
        $end = CarbonImmutable::parse($latest);
        $rows = [];
        foreach ([7, 30, 90] as $days) {
            $start = $end->subDays($days - 1);
            $current = $this->queryRows($site, $headers, $start, $end, self::QUERY_LIMIT);
            $previousEnd = $start->subDay();
            $previous = $current === [] ? [] : array_intersect_key($this->queryRows($site, $headers, $previousEnd->subDays($days - 1), $previousEnd, self::PREVIOUS_LIMIT), $current);
            foreach ([[$current, false, $start, $end], [$previous, true, $previousEnd->subDays($days - 1), $previousEnd]] as [$set, $isPrevious, $from, $to]) {
                foreach ($set as $text => $row) {
                    $rows[] = ['days' => $days, 'previous' => $isPrevious, 'start_date' => $from->toDateString(), 'end_date' => $to->toDateString(), 'query' => (string) $text] + $row
                        + ['is_partial' => $boundary === null || $to->toDateString() > $boundary];
                }
            }
        }

        return $rows;
    }

    /**
     * @param  array<string, string>  $headers
     * @return array<string, array{clicks: float, impressions: float, position: float|null}>
     */
    private function queryRows(string $site, array $headers, CarbonImmutable $start, CarbonImmutable $end, int $limit): array
    {
        return $this->rows($site, $headers, 'query', $start, $end, $limit);
    }

    /**
     * One report grouped by one dimension, keyed by Google's name for each item.
     *
     * @param  array<string, string>  $headers
     * @return array<string, array{clicks: float, impressions: float, position: float|null}>
     */
    private function rows(string $site, array $headers, string $dimension, CarbonImmutable $start, CarbonImmutable $end, int $limit): array
    {
        $what = $dimension === 'query' ? 'Search Console queries' : 'Search Console '.$dimension.' list';
        $data = $this->json($this->http->request('POST', 'https://searchconsole.googleapis.com/webmasters/v3/sites/'.rawurlencode($site).'/searchAnalytics/query', [
            'headers' => $headers, 'json' => [
                'startDate' => $start->toDateString(), 'endDate' => $end->toDateString(),
                'dimensions' => [$dimension], 'rowLimit' => $limit, 'dataState' => 'all',
            ],
        ]), $what);
        $parsed = [];
        foreach ($this->list($data['rows'] ?? [], $what) as $raw) {
            $row = $this->object($raw, $what);
            $keys = $this->list($row['keys'] ?? null, $what);
            $text = $keys[0] ?? null;
            if (count($keys) !== 1 || ! is_string($text) || trim($text) === '' || ($dimension === 'query' && mb_strlen($text) > 1000) || isset($parsed[$text])) {
                throw new ConnectorException('Search Console returned an invalid or duplicate '.$dimension.'.');
            }
            $impressions = $this->number($row['impressions'] ?? null, $what);
            $position = $row['position'] ?? null;
            $parsed[$text] = ['clicks' => $this->number($row['clicks'] ?? null, $what), 'impressions' => $impressions,
                'position' => $impressions > 0 && (is_int($position) || is_float($position)) && $position > 0 ? (float) $position : null];
        }

        return $parsed;
    }
}
