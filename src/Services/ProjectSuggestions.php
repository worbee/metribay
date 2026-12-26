<?php

namespace Metribay\Core\Services;

use Metribay\Core\Models\DismissedSuggestion;

/**
 * One next step per project on the index, phrased by what it shows rather than by provider. A suggestion appears
 * only when the project gives a reason for it: a website gets visits, search, uptime and page speed; a code
 * repository gets release downloads. "Not now" dismisses it for the project, and the next one takes its place.
 * New projects get the first data source as their step, which makes the strip the start of onboarding.
 */
final class ProjectSuggestions
{
    /**
     * Suggestions in the order they are offered.
     *
     * @var array<string, array{title: string, body: string, action: string, group: string, route?: string}>
     */
    public const ALL = [
        'first_source' => ['title' => 'Bring in your first numbers', 'body' => 'Connect an analytics tool, search data, uptime checks or a code repository. Metribay collects daily from then on.', 'action' => 'Add a data source', 'group' => ''],
        'visits' => ['title' => 'See how many people visit', 'body' => 'Connect your analytics tool to see visits, where they came from and the pages they opened.', 'action' => 'Add visits', 'group' => 'analytics'],
        'search' => ['title' => 'See which searches bring people here', 'body' => 'Connect Search Console or Bing Webmaster Tools for clicks and the queries behind them.', 'action' => 'Add search data', 'group' => 'search'],
        'uptime' => ['title' => 'Know when the site goes down', 'body' => 'Add an uptime monitor to see outages next to traffic.', 'action' => 'Add uptime checks', 'group' => 'health'],
        'speed' => ['title' => 'Track how fast pages load', 'body' => 'Add a page speed check to see the score and loading times day by day.', 'action' => 'Add page speed', 'group' => 'health'],
        'releases' => ['title' => 'Count downloads of each release', 'body' => 'Add the repository’s releases to see downloads next to commits.', 'action' => 'Add release downloads', 'group' => 'code'],
        'competitor' => ['title' => 'See when a competitor publishes', 'body' => 'Enter their website address. Metribay counts the pages they add to their sitemap and lists the newest.', 'action' => 'Follow a competitor', 'group' => '', 'route' => 'metribay.projects.competitor'],
    ];

    /**
     * The suggestion keys a project qualifies for, in order, before dismissals.
     *
     * @param  list<string>  $kinds  Provider kinds of the project's data sources.
     * @param  bool  $managedSearch  The host already runs search tracking for the project.
     * @param  bool  $managed  The host runs any data source for the project, so it already has numbers.
     * @param  bool  $competitor  The project follows a competitor.
     * @return list<string>
     */
    public static function candidates(?string $domain, array $kinds, bool $managedSearch = false, bool $managed = false, bool $competitor = false): array
    {
        if ($kinds === [] && ! $managed) {
            return ['first_source'];
        }
        $has = fn (array $providers): bool => array_intersect($kinds, $providers) !== [];
        $keys = [];
        if (filled($domain)) {
            if (! $has(ProviderCatalog::GROUPS['analytics'])) {
                $keys[] = 'visits';
            }
            if (! $has(ProviderCatalog::QUERY_PROVIDERS) && ! $managedSearch) {
                $keys[] = 'search';
            }
            if (! $has(['uptimerobot'])) {
                $keys[] = 'uptime';
            }
            if (! $has(['pagespeed'])) {
                $keys[] = 'speed';
            }
        }
        if ($has(['github']) && ! $has(['github_releases'])) {
            $keys[] = 'releases';
        }
        if (filled($domain) && ! $competitor) {
            $keys[] = 'competitor';
        }

        return $keys;
    }

    /**
     * The next suggestion for each project, or none.
     *
     * @param  list<array{id: int, domain: ?string, sources: list<array{kind: string, metric_keys?: list<string>}>, managed?: list<mixed>, managed_search?: bool}>  $projects
     * @return array<int, array{key: string, title: string, body: string, action: string, group: string, route?: string}>
     */
    public static function next(array $projects): array
    {
        $ids = array_column($projects, 'id');
        $dismissed = DismissedSuggestion::query()->whereIn('project_id', $ids)->get(['project_id', 'suggestion'])->groupBy('project_id')
            ->map(fn ($rows): array => $rows->pluck('suggestion')->all());
        $next = [];
        foreach ($projects as $project) {
            $skip = $dismissed->get($project['id'], []);
            foreach (self::candidates($project['domain'] ?? null, array_column($project['sources'], 'kind'), ($project['managed_search'] ?? false) === true, ($project['managed'] ?? []) !== [],
                in_array('competitor_urls', array_merge(...array_column($project['sources'], 'metric_keys')), true)) as $key) {
                if (! in_array($key, $skip, true)) {
                    $next[$project['id']] = ['key' => $key, ...self::ALL[$key]];
                    break;
                }
            }
        }

        return $next;
    }
}
