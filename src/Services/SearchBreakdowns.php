<?php

namespace Metribay\Core\Services;

use Illuminate\Support\Collection;
use Metribay\Core\Connectors\BingConnector;
use Metribay\Core\Connectors\SearchLists;
use Metribay\Core\Metrics\Period;
use Metribay\Core\Models\SearchBreakdown;

/**
 * The project page's Top pages, countries and devices block: per Search Console or Bing data source, the stored 7, 30
 * or 90-day window closest to the period, compared with the window before it. Bing reports pages only.
 * See docs/PROJECT_PAGE.md.
 */
class SearchBreakdowns
{
    /** Block and hidden-chart key; it is not a metric. */
    public const BLOCK = 'search_lists';

    public const LABEL = 'Top pages, countries and devices';

    public const DIMENSION_LABELS = ['page' => 'Pages', 'country' => 'Countries', 'device' => 'Devices'];

    /** Rows shown before "Show all". */
    public const TOP = 10;

    public function __construct(private readonly AudienceBreakdowns $names) {}

    /**
     * Reports per data source and dimension. Dimensions without stored rows are left out.
     *
     * @param  list<array<string, mixed>>  $sources  Project sources from DashboardData.
     * @return array<int, array<string, array<string, mixed>>>
     */
    public function forSources(array $sources, Period|int $period): array
    {
        $period = $period instanceof Period ? $period : Period::preset($period);
        $sources = array_values(array_filter($sources, fn (array $source): bool => ProviderCatalog::searchDimensions($source['kind']) !== []));
        if ($sources === []) {
            return [];
        }
        $days = SearchQueries::storedDays($period);
        $stored = SearchBreakdown::query()->whereIn('source_id', array_map(fn (array $source): int => (int) $source['id'], $sources))->where('days', $days)->get()->groupBy(['source_id', 'dimension']);
        $reports = [];
        foreach ($sources as $source) {
            $byDimension = $stored->get((int) $source['id'], collect());
            foreach (SearchLists::DIMENSIONS as $dimension) {
                $report = $byDimension->has($dimension) ? $this->report($source, $dimension, $byDimension->get($dimension), $days, ! $period->isPreset()) : null;
                if ($report !== null) {
                    $reports[(int) $source['id']][$dimension] = $report;
                }
            }
        }

        return $reports;
    }

    /**
     * @param  array<string, mixed>  $source
     * @param  Collection<int, SearchBreakdown>  $rows
     * @return array<string, mixed>|null
     */
    private function report(array $source, string $dimension, Collection $rows, int $days, bool $fallback): ?array
    {
        $current = $rows->where('previous', false);
        $first = $current->first();
        if (! $first instanceof SearchBreakdown) {
            return null;
        }
        $before = $rows->where('previous', true)->keyBy('item');
        $addresses = $dimension === 'page' ? $current->pluck('item')->values()->all() : [];
        $list = [];
        foreach ($current as $row) {
            $previous = $before->get($row->item);
            $list[] = ['item' => $row->item, 'label' => $dimension === 'page' ? self::pageLabel($row->item, $addresses) : $this->names->label($dimension, $row->item),
                'url' => $dimension === 'page' && preg_match('~^https?://~i', $row->item) === 1 ? $row->item : null,
                'clicks' => $row->clicks, 'impressions' => $row->impressions, 'ctr' => $row->impressions > 0 ? $row->clicks / $row->impressions : null, 'position' => $row->position,
                'change' => $previous !== null && $previous->clicks > 0 ? 100 * ($row->clicks - $previous->clicks) / $previous->clicks : null,
                // Positive when the item moved up, as in Top queries.
                'position_change' => $previous !== null && $previous->position !== null && $row->position !== null ? $previous->position - $row->position : null,
                'new' => $previous === null && $before->isNotEmpty()];
        }
        usort($list, fn (array $a, array $b): int => [$b['clicks'], $b['impressions'], $a['label']] <=> [$a['clicks'], $a['impressions'], $b['label']]);

        return ['dimension' => $dimension, 'source' => $source, 'rows' => $list, 'start_date' => $first->start_date->toDateString(), 'end_date' => $first->end_date->toDateString(),
            'days' => $days, 'fallback' => $fallback, 'weeks' => $source['kind'] === 'bing' ? BingConnector::QUERY_WEEKS[$days] : null, 'partial' => $current->contains('is_partial', true)];
    }

    /**
     * The path when every page is on one host, so a narrow table shows the part that differs; otherwise host and path.
     *
     * @param  list<string>  $urls  Every address in the list.
     */
    public static function pageLabel(string $url, array $urls = []): string
    {
        $host = fn (string $address): string => strtolower((string) parse_url($address, PHP_URL_HOST));
        $label = rtrim((string) preg_replace('~^https?://~i', '', $url), '/');
        if ($urls !== [] && $host($url) !== '' && count(array_unique(array_map($host, $urls))) === 1) {
            $label = (string) preg_replace('~^[^/?#]+~', '', $label);
            $label = $label === '' ? '/' : $label;
        }
        $decoded = rawurldecode($label);

        return $label === '' ? $url : (mb_check_encoding($decoded, 'UTF-8') ? $decoded : $label);
    }
}
