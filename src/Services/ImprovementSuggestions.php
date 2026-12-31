<?php

namespace Metribay\Core\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Metribay\Core\Connectors\ConnectorException;
use Metribay\Core\Connectors\GscConnector;
use Metribay\Core\Contracts\ConnectionCredentials;
use Metribay\Core\Models\ImprovementScan;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\SearchBreakdown;
use Metribay\Core\Models\SitemapUrl;
use Metribay\Core\Models\Source;

/** First improvement provider. Search opportunities use the same reports as the project page. */
final class ImprovementSuggestions
{
    public const PAGE_LIMIT = 40;

    public const RESULT_LIMIT = 80;

    public function __construct(private readonly SearchQueries $queries, private readonly GscConnector $gsc, private readonly LinkPage $pages) {}

    /** @return array<int, array<string, mixed>> */
    public function search(Project $project): array
    {
        $sources = $project->sources()->get()->filter(fn (Source $source): bool => in_array($source->kind, ProviderCatalog::QUERY_PROVIDERS, true) && ! $source->isSocialProfile());

        return $this->queries->forSources($sources->map(fn (Source $source): array => ['id' => $source->id, 'label' => $source->label, 'kind' => $source->kind])->values()->all(), 90);
    }

    /** @return array{Source, Source}|null */
    public function inputs(Project $project): ?array
    {
        if (! $project->domain || $project->archived) {
            return null;
        }
        $domain = WebsiteLookup::domain('https://'.$project->domain);
        $sources = $project->sources()->where('enabled', true)->get();
        $gsc = $sources->first(function (Source $source) use ($domain): bool {
            if ($source->kind !== 'gsc' || $source->isSocialProfile() || ! $source->connection_id) {
                return false;
            }
            $site = $source->config['site_url'] ?? '';

            return $site === 'sc-domain:'.$domain || (is_string($site) && LinkPage::ownUrl($site, $domain));
        });
        $sitemap = $sources->first(fn (Source $source): bool => $source->kind === 'sitemap' && ! $source->followsCompetitor() && $source->sitemap_baselined_at !== null && LinkPage::ownUrl((string) ($source->config['url'] ?? ''), $domain));

        return $gsc && $sitemap ? [$gsc, $sitemap] : null;
    }

    public function current(Project $project): ?ImprovementScan
    {
        $inputs = $this->inputs($project);

        return $inputs ? ImprovementScan::query()->where('project_id', $project->id)->where('identity', self::identity($project, $inputs))->first() : null;
    }

    public function queue(Project $project): ?ImprovementScan
    {
        return DB::transaction(function () use ($project): ?ImprovementScan {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
            $inputs = $this->inputs($locked);
            if ($inputs === null) {
                return null;
            }
            $scan = ImprovementScan::query()->where('project_id', $locked->id)->first();
            if ($scan && $scan->requested_at->gt(now()->subDay())) {
                return null;
            }
            $identity = self::identity($locked, $inputs);
            if ($scan && $scan->identity !== $identity) {
                $scan->delete();
                $scan = null;
            }
            $scan ??= new ImprovementScan(['project_id' => $locked->id, 'results' => [], 'identity' => $identity, 'gsc_source_id' => $inputs[0]->id, 'sitemap_source_id' => $inputs[1]->id]);
            $scan->fill(['generation' => (string) Str::uuid(), 'status' => 'queued', 'requested_at' => now()])->save();

            return $scan;
        });
    }

    /** @param array{Source, Source} $inputs */
    private static function identity(Project $project, array $inputs): string
    {
        return hash('sha256', implode(':', [$project->domain, $inputs[0]->id, $inputs[0]->version, $inputs[1]->id, $inputs[1]->version]));
    }

    /**
     * A scan only uses imported own-sitemap URLs, never arbitrary URLs supplied to a request.
     * Previous candidates are checked first; then the ranked targets, then the least recently listed paths.
     * A bounded sample is not a full-site audit. Only successfully fetched article links verify a suggestion.
     *
     * @return array{results: list<array<string,mixed>>, pages_checked: int, pages_total: int}|null
     */
    public function scan(Project $project, ImprovementScan $scan): ?array
    {
        $inputs = $this->inputs($project);
        if ($inputs === null || $scan->identity !== self::identity($project, $inputs)) {
            return null;
        }
        [$gsc, $sitemap] = $inputs;
        $domain = WebsiteLookup::domain('https://'.$project->domain);
        $report = $this->search($project)[$gsc->id] ?? [];
        $queries = [];
        foreach ($report['ranked'] ?? [] as $row) {
            if ($row['position'] !== null && $row['position'] >= 3.5 && $row['position'] < 20.5 && $row['impressions'] >= 10 && mb_strlen($row['query']) >= 6 && mb_strlen($row['query']) <= 100) {
                $queries[] = $row['query'];
            }
        }
        $previous = $scan->results ?? [];
        // Recheck previous query baselines as well as discover new ones; never change the original evidence.
        $queries = array_values(array_unique(array_merge(array_slice(array_values(array_unique(array_column(array_filter($previous, fn (array $r): bool => $r['status'] !== 'dismissed'), 'query'))), 0, 5), $queries)));
        $connection = $gsc->connection;
        if ($connection === null) {
            return null;
        }
        $credentials = app(ConnectionCredentials::class)->resolve($connection);
        $targets = $this->gsc->improvementTargets((string) $gsc->config['site_url'], array_slice($queries, 0, 10), $credentials, CarbonImmutable::now());
        $catalog = SitemapUrl::query()->where('source_id', $sitemap->id)->where('last_seen_at', SitemapUrl::query()->where('source_id', $sitemap->id)->max('last_seen_at'))->orderBy('url')->pluck('url')->filter(fn (string $url): bool => LinkPage::ownUrl($url, $domain))->values()->all();
        $catalogSet = array_fill_keys($catalog, true);
        $targets = array_values(array_filter($targets, fn (array $target): bool => isset($catalogSet[$target['page']])));
        $candidates = array_values(array_filter($targets, fn (array $target): bool => $target['position'] >= 3.5 && $target['position'] < 20.5 && $target['impressions'] >= 10));
        if ($candidates === [] && $previous === []) {
            return ['results' => [], 'pages_checked' => 0, 'pages_total' => count($catalog)];
        }
        $topPages = SearchBreakdown::query()->where('source_id', $gsc->id)->where('dimension', 'page')->where('days', 90)->where('previous', false)->orderByDesc('impressions')->orderBy('item')->limit(10)->pluck('item')->all();
        $priority = array_merge(array_column($candidates, 'page'), array_slice(array_column(array_filter($previous, fn (array $r): bool => $r['status'] !== 'dismissed'), 'source'), 0, 15), $topPages);
        // Rotate the tail so repeated scans can cover a larger site without increasing the request budget.
        $offset = count($catalog) ? ((int) floor($scan->requested_at->timestamp / 86400) * self::PAGE_LIMIT) % count($catalog) : 0;
        // Interleave language folders in the sample, keeping room for other pages.
        $rotated = array_merge(array_slice($catalog, $offset), array_slice($catalog, 0, $offset));
        $folders = [];
        foreach ($candidates as $candidate) {
            if (preg_match('~^/([a-z]{2}(?:-[a-z]{2})?)/~i', (string) parse_url($candidate['page'], PHP_URL_PATH), $folder)) {
                $folders[$folder[0]] = [];
            }
        }
        foreach (array_keys($folders) as $prefix) {
            $root = 'https://'.$domain.$prefix;
            if (isset($catalogSet[$root])) {
                $folders[$prefix][] = $root;
            }
        }
        foreach ($rotated as $url) {
            $folder = '/'.explode('/', trim((string) parse_url($url, PHP_URL_PATH), '/'))[0].'/';
            if (isset($folders[$folder]) && count($folders[$folder]) < 20) {
                $folders[$folder][] = $url;
            }
        }
        for ($i = 0; $i < 20 && count($priority) < 32 && $folders !== []; $i++) {
            foreach ($folders as $group) {
                if (isset($group[$i]) && count($priority) < 32 && ! in_array($group[$i], $priority, true)) {
                    $priority[] = $group[$i];
                }
            }
        }
        $urls = array_slice(array_values(array_unique(array_filter(array_merge($priority, $rotated), fn (string $url): bool => isset($catalogSet[$url])))), 0, self::PAGE_LIMIT);
        $read = [];
        $robots = [];
        foreach ($urls as $url) {
            $host = (string) parse_url($url, PHP_URL_HOST);
            try {
                if (! array_key_exists($host, $robots)) {
                    $robots[$host] = null; // A failed robots read is not retried on each page.
                    $robots[$host] = $this->pages->robots($url);
                }
                if ($robots[$host] !== null && LinkPage::allowed($url, $robots[$host])) {
                    $page = $this->pages->read($url);
                    if ($page !== null) {
                        $read[$url] = $page;
                    }
                }
            } catch (ConnectorException) {
                // A failed read is unknown, not evidence that a link is missing.
            }
        }
        if ($urls !== [] && $read === []) {
            return null;
        }
        // Do not publish evidence if the source, website or sitemap changed during the scan.
        $fresh = Project::query()->find($project->id);
        $freshInputs = $fresh ? $this->inputs($fresh) : null;
        if (! $fresh || $fresh->domain !== $project->domain || $freshInputs === null || $freshInputs[0]->id !== $gsc->id || $freshInputs[0]->version !== $gsc->version || $freshInputs[1]->id !== $sitemap->id || $freshInputs[1]->version !== $sitemap->version) {
            return null;
        }
        $results = self::recommend($read, $targets, $previous, $scan->generation);

        return ['results' => $results, 'pages_checked' => count($read), 'pages_total' => count($catalog)];
    }

    /** @param array<string,array{language:string,heading?:string,paragraphs:list<string>,links:list<string>}> $pages
     * @param list<array<string,mixed>> $targets
     * @param list<array<string,mixed>> $previous
     * @return list<array<string,mixed>> */
    public static function recommend(array $pages, array $targets, array $previous, string $generation): array
    {
        $results = [];
        foreach ($previous as $r) {
            $page = $pages[$r['source']] ?? null;
            if ($r['status'] !== 'dismissed') {
                if ($page !== null && self::linked($page['links'], $r['target'])) {
                    $r['status'] = 'verified';
                    $r['verified_at'] ??= now()->toDateString();
                } elseif ($page !== null) {
                    $r['status'] = 'stale';
                }
                $r['checked_generation'] = $page !== null ? $generation : null;
                foreach ($targets as $target) {
                    if ($target['query'] === $r['query'] && $target['page'] === $r['target']) {
                        $r['latest'] = $target;
                    }
                }
            }
            $results[$r['key']] = $r;
        }
        // Highest impressions first, at most three new links per source and one to each target.
        usort($targets, fn (array $a, array $b): int => $b['impressions'] <=> $a['impressions']);
        foreach ($pages as $source => $page) {
            $count = 0;
            foreach ($targets as $target) {
                $destination = $target['page'];
                if ($count >= 3 || $target['position'] < 3.5 || $target['position'] >= 20.5 || $target['impressions'] < 10 || rtrim($source, '/') === rtrim($destination, '/') || ! isset($pages[$destination]) || self::linked($page['links'], $destination)
                    || ($page['language'] !== '' && $pages[$destination]['language'] !== '' && $page['language'] !== $pages[$destination]['language'])) {
                    continue;
                }
                $key = hash('sha256', $source."\n".$destination);
                if (($results[$key]['status'] ?? '') === 'dismissed' || ($results[$key]['checked_generation'] ?? null) === $generation && ($results[$key]['status'] ?? '') === 'open') {
                    continue;
                }
                $query = trim($target['query']);
                if (mb_strlen($query) < 6 || mb_strlen($query) > 100) {
                    continue;
                }
                $language = $page['language'] === $pages[$destination]['language'] ? $page['language'] : '';
                $match = LinkMatch::find($page['paragraphs'], $query, $pages[$destination]['heading'] ?? '', $language);
                if ($match !== null) {
                    $results[$key] = ['key' => $key, 'source' => $source, 'target' => $destination, 'query' => $query, 'status' => 'open', 'checked_generation' => $generation,
                        'baseline' => ($results[$key]['query'] ?? null) === $query ? $results[$key]['baseline'] : $target, 'latest' => $target, 'verified_at' => null] + $match;
                    $count++;
                }
            }
        }

        // Bound the saved snapshot; keep current and verified results ahead of stale ones.
        usort($results, fn (array $a, array $b): int => (['open' => 0, 'verified' => 1, 'dismissed' => 2, 'stale' => 3][$a['status']]) <=> (['open' => 0, 'verified' => 1, 'dismissed' => 2, 'stale' => 3][$b['status']]));

        return array_slice($results, 0, self::RESULT_LIMIT);
    }

    /** @param list<string> $links */
    private static function linked(array $links, string $target): bool
    {
        return in_array(rtrim($target, '/'), array_map(fn (string $url): string => rtrim($url, '/'), $links), true);
    }
}
