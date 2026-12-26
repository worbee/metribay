<?php

namespace Metribay\Core\Metrics;

use InvalidArgumentException;

final class MetricRegistry
{
    /**
     * Measurements of the same thing by different tools (two analytics tools counting one site's visits): one source
     * is shown at a time and they are never added up.
     */
    private const PICK = ['visitors', 'visits', 'pageviews', 'bounces', 'visit_duration', 'bounce_rate', 'avg_visit_duration', 'conversions', 'active_users', 'key_events'];

    /** Unique counts and ratios: separate audiences of one tool still cannot be added up (the same person visits both). */
    private const NON_ADDITIVE = ['visitors', 'active_users', 'bounce_rate', 'avg_visit_duration'];

    /** Values that mean nothing added up (a status, a percentage, a score, the pages one engine indexed, one competitor's pages): one source at a time. */
    private const NEVER = ['indexed_pages', 'competitor_new_urls', 'competitor_urls', 'plugin_rating', 'monitor_status', 'uptime_24h', 'response_time_24h', 'lab_score', 'lab_lcp', 'lab_cls', 'lab_tbt', 'crux_lcp', 'crux_inp', 'crux_cls', 'crux_origin_lcp', 'crux_origin_inp', 'crux_origin_cls'];

    /**
     * How a metric's sources combine on one chart: "sum" (separate counts, such as Google and Bing clicks, add up to
     * All), "pick" (duplicate measurements, shown one source at a time) or "never" (shown one source at a time).
     */
    public static function combine(string $key): string
    {
        return in_array($key, self::PICK, true) ? 'pick' : (in_array($key, self::NEVER, true) ? 'never' : 'sum');
    }

    /**
     * How these sources combine for a metric. Duplicate measurements come from different tools (Google Analytics and
     * Plausible on one site); several properties of the same tool (a website and an app) are separate audiences, so
     * their counts add up. Unique visitors and ratios never do.
     *
     * @param  list<string>  $kinds  Provider kind of each source.
     */
    public static function combineSources(string $key, array $kinds): string
    {
        $rule = self::combine($key);

        return $rule === 'pick' && count(array_unique($kinds)) <= 1 && ! in_array($key, self::NON_ADDITIVE, true) ? 'sum' : $rule;
    }

    /** @return array<string, MetricDefinition> */
    public static function all(): array
    {
        $definitions = [
            ['visitors', 'Visitors', 'count', 'period'], ['visits', 'Visits', 'count', 'sum'], ['pageviews', 'Page views', 'count', 'sum'],
            // Stored parts of the engagement ratios: bounced visits and the total length of visits in seconds.
            ['bounces', 'Bounces', 'count', 'sum'], ['visit_duration', 'Total visit duration', 'seconds', 'sum'],
            ['bounce_rate', 'Bounce rate', 'percent', 'ratio', false, ['bounces', 'visits', 100.0]],
            ['avg_visit_duration', 'Average visit duration', 'seconds', 'ratio', false, ['visit_duration', 'visits', 1.0]],
            ['conversions', 'Conversions', 'count', 'sum'],
            ['impressions', 'Impressions', 'count', 'sum'], ['clicks', 'Clicks', 'count', 'sum'], ['downloads', 'Downloads', 'count', 'sum'],
            // Part of the clicks and impressions above, not on top of them.
            ['ai_impressions', 'Google AI impressions', 'count', 'sum'], ['ai_clicks', 'Google AI clicks', 'count', 'sum'],
            // Search Console properties of a YouTube, Instagram, TikTok or X profile: never the website's own clicks.
            ['profile_impressions', 'Profile impressions', 'count', 'sum'], ['profile_clicks', 'Profile clicks', 'count', 'sum'],
            ['active_installs', 'Active installs', 'count', 'latest', true], ['plugin_rating', 'Plugin rating', 'rating', 'latest', true],
            ['release_downloads', 'Release downloads', 'count', 'latest', true],
            ['followers', 'Followers', 'count', 'latest', true],
            ['active_users', 'Active users', 'count', 'period'], ['key_events', 'Key events', 'count', 'sum'],
            ['published_items', 'Items published', 'count', 'sum'], ['published_urls', 'Published URLs', 'count', 'latest', true],
            ['new_urls', 'New URLs detected', 'count', 'sum'],
            // From a competitor's sitemap: never the project's own pages.
            ['competitor_new_urls', 'New competitor pages', 'count', 'sum'], ['competitor_urls', 'Competitor pages', 'count', 'latest', true],
            ['indexed_pages', 'Indexed pages', 'count', 'latest'], ['commits', 'Commits', 'count', 'sum'], ['prs_merged', 'PRs merged', 'count', 'sum'],
            ['loc_changed', 'Lines changed', 'lines', 'sum'],
            ['pipeline_runs_succeeded', 'Pipeline runs succeeded', 'count', 'sum'], ['pipeline_runs_failed', 'Pipeline runs failed', 'count', 'sum'], ['open_issues', 'Open issues', 'count', 'latest', true], ['stars', 'GitHub stars', 'count', 'latest', true],
            ['paddle_revenue', 'Paddle net revenue', 'currency', 'sum'], ['paddle_mrr', 'Monthly recurring revenue', 'currency', 'latest', true],
            ['paddle_active_subscribers', 'Active paying subscribers', 'count', 'latest', true],
            // Labels name the provider, because a project can follow both billing systems.
            ['stripe_revenue', 'Stripe net revenue', 'currency', 'sum'], ['stripe_mrr', 'Stripe monthly recurring revenue', 'currency', 'latest', true],
            ['stripe_active_subscribers', 'Stripe paying subscribers', 'count', 'latest', true],
            // Shop sales: valid orders and their revenue without tax, in the shop's default currency.
            ['store_revenue', 'Store revenue', 'currency', 'sum'], ['store_orders', 'Orders', 'count', 'sum'],
            ['monitor_status', 'Monitor status', 'status', 'latest', true], ['uptime_24h', 'Uptime · last 24h', 'percent', 'latest', true],
            ['response_time_24h', 'Response time · last 24h', 'ms', 'latest', true],
        ];
        foreach ([['lab_score', 'Lab performance score', 'score'], ['lab_lcp', 'Lab LCP', 'ms'], ['lab_cls', 'Lab CLS', 'ratio'], ['lab_tbt', 'Lab total blocking time', 'ms'], ['crux_lcp', 'Real users · page LCP', 'ms'], ['crux_inp', 'Real users · page INP', 'ms'], ['crux_cls', 'Real users · page CLS', 'ratio'], ['crux_origin_lcp', 'Real users · site LCP', 'ms'], ['crux_origin_inp', 'Real users · site INP', 'ms'], ['crux_origin_cls', 'Real users · site CLS', 'ratio']] as [$key, $label, $unit]) {
            $definitions[] = [$key, $label, $unit, 'latest', true];
        }
        $all = [];
        foreach ($definitions as $definition) {
            $metric = new MetricDefinition(...$definition);
            $all[$metric->key] = $metric;
        }

        return $all;
    }

    public static function get(string $key): MetricDefinition
    {
        return self::all()[$key] ?? throw new InvalidArgumentException('Unknown metric.');
    }

    /** Whether the metric is computed from other metrics instead of being stored. */
    public static function derived(string $key): bool
    {
        return self::get($key)->ratio !== null;
    }
}
