<?php

declare(strict_types=1);

namespace Metribay\Core\Services;

use Metribay\Core\Models\SitemapUrl;
use Metribay\Core\Models\Source;

/** The newest pages found in competitors' sitemaps after each one's starting point. */
final class CompetitorPages
{
    public const LIMIT = 10;

    /**
     * @param  list<array<string, mixed>>  $sources  Project sources from DashboardData.
     * @return list<array{url: string, title: string, competitor: string, date: string}>
     */
    public function newest(array $sources): array
    {
        $ids = array_map(intval(...), array_column(array_filter($sources, fn (array $source): bool => in_array('competitor_urls', $source['metric_keys'] ?? [], true)), 'id'));
        if ($ids === []) {
            return [];
        }
        $labels = Source::query()->whereIn('id', $ids)->pluck('label', 'id');

        return array_values(SitemapUrl::query()->whereIn('source_id', $ids)->where('is_baseline', false)
            ->orderByDesc('first_seen_at')->orderByDesc('id')->limit(self::LIMIT)->get()
            ->map(fn (SitemapUrl $page): array => ['url' => $page->url, 'title' => self::title($page->url), 'competitor' => (string) $labels[$page->source_id], 'date' => $page->first_seen_at->toDateString()])->all());
    }

    private static function title(string $url): string
    {
        $parts = parse_url($url);
        $path = rawurldecode($parts['path'] ?? '/');
        $title = $path === '/' ? (string) ($parts['host'] ?? $url) : $path;

        return mb_strimwidth(mb_check_encoding($title, 'UTF-8') ? $title : $url, 0, 120, '…');
    }
}
