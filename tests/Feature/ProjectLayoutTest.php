<?php

namespace Metribay\Core\Tests\Feature;

use Metribay\Core\Metrics\ProjectLayout;
use Tests\TestCase;

class ProjectLayoutTest extends TestCase
{
    /** @return array<string, mixed> */
    private function metric(string $key, bool $data = true): array
    {
        return ['key' => $key, 'label' => $key, 'unit' => 'count', 'value' => $data ? 1.0 : null, 'series' => [['date' => '2026-11-01', 'value' => $data ? 1.0 : null, 'partial' => false]], 'previous_series' => []];
    }

    /** @param list<string> $keys */
    private function fake(int $id, string $kind, array $keys, array $without = [], ?string $synced = '1 Nov 2026, 10:00 UTC'): array
    {
        return ['id' => $id, 'label' => $kind.' '.$id, 'kind' => $kind, 'status' => $synced ? 'healthy' : 'pending', 'enabled' => true, 'last_success_at' => $synced, 'metrics' => array_map(fn (string $key) => $this->metric($key, ! in_array($key, $without, true)), $keys)];
    }

    public function test_groups_follow_overview_order_with_one_lead_per_group(): void
    {
        $rows = ProjectLayout::rows([
            $this->fake(1, 'uptimerobot', ['monitor_status', 'uptime_24h', 'response_time_24h']),
            $this->fake(2, 'github', ['commits', 'prs_merged', 'loc_changed', 'open_issues']),
            $this->fake(3, 'umami', ['visitors', 'visits', 'pageviews']),
            $this->fake(4, 'wporg', ['downloads']),
        ]);
        $groups = array_merge(...$rows);
        $this->assertSame(['audience', 'development', 'distribution', 'reliability'], array_column($groups, 'key'));

        // Visits leads although the provider lists visitors first; the two smalls stack beside it.
        $audience = $groups[0]['cards'];
        $this->assertSame(['visits', 'visitors', 'pageviews'], array_map(fn ($card) => $card['metric']['key'], $audience));
        $this->assertSame([['l', 4, 2], ['s', 2, 1], ['s', 2, 1]], array_map(fn ($card) => [$card['size'], $card['span'], $card['rows']], $audience));

        // Open issues is a number tile; alone in its row it spans the group as a slim row.
        $issues = collect($groups[1]['cards'])->firstWhere('metric.key', 'open_issues');
        $this->assertSame(['n', 6, true], [$issues['size'], $issues['span'], $issues['solo']]);

        // Distribution (one chart) and Reliability (status strip and two smalls) share a row.
        $this->assertSame(['distribution', 'reliability'], array_column($rows[2], 'key'));
        $this->assertTrue($rows[2][0]['half']);
        $this->assertSame([['strip', 6], ['s', 3], ['s', 3]], array_map(fn ($card) => [$card['size'], $card['span']], $rows[2][1]['cards']));
    }

    public function test_posthog_usage_joins_audience_and_product_while_key_event_sources_join_product_only(): void
    {
        $usage = $this->fake(1, 'posthog', ['visitors', 'visits', 'pageviews', 'active_users']) + ['metric_keys' => ['visitors', 'visits', 'pageviews', 'active_users']];
        $event = $this->fake(2, 'posthog', ['key_events']) + ['metric_keys' => ['key_events']];
        $groups = array_merge(...ProjectLayout::rows([$usage, $event]));
        $this->assertSame(['audience', 'product'], array_column($groups, 'key'));
        $this->assertSame([1], array_values(array_unique(array_map(fn ($card) => $card['source']['id'], $groups[0]['cards']))));
        $this->assertSame(['active_users', 'key_events'], array_map(fn ($card) => $card['metric']['key'], $groups[1]['cards']));
        $this->assertSame(['product'], array_column(array_merge(...ProjectLayout::rows([$event])), 'key'));
    }

    public function test_missing_lead_promotes_the_next_metric_and_empty_charts_collapse(): void
    {
        [$group] = ProjectLayout::rows([$this->fake(1, 'umami', ['visitors', 'visits', 'pageviews'], ['visits'])])[0];
        $this->assertSame(['visitors', 'l', 4], [$group['cards'][0]['metric']['key'], $group['cards'][0]['size'], $group['cards'][0]['span']]);
        $this->assertSame(['visits'], array_map(fn ($line) => $line['metric']['key'], $group['lines']));
    }

    public function test_flat_zero_metrics_become_one_line_but_a_fall_to_zero_keeps_its_chart(): void
    {
        $source = $this->fake(1, 'github', ['commits', 'prs_merged', 'pipeline_runs_failed', 'open_issues']);
        $zero = fn (array $metric, array $previous = []): array => ['value' => 0.0, 'series' => [['date' => '2026-11-01', 'value' => 0.0, 'partial' => false], ['date' => '2026-11-02', 'value' => null, 'partial' => false]], 'previous_series' => $previous] + $metric;
        $source['metrics'][1] = $zero($source['metrics'][1], [['date' => '2026-10-31', 'value' => 4.0, 'partial' => false]]);
        $source['metrics'][2] = $zero($source['metrics'][2]);
        [$group] = ProjectLayout::rows([$source])[0];
        $this->assertSame(['commits', 'prs_merged', 'open_issues'], array_map(fn ($card) => $card['metric']['key'], $group['cards']));
        $this->assertSame(['pipeline_runs_failed'], array_map(fn ($card) => $card['metric']['key'], $group['zeros']));
        $this->assertFalse($group['compact']);

        // Zero is not unknown: a status code 0 (Paused) and missing values never count as flat zero; a single day keeps number tiles.
        $this->assertFalse(ProjectLayout::isFlatZero(['unit' => 'status', 'series' => [['value' => 0]]]));
        $this->assertFalse(ProjectLayout::isFlatZero(['series' => [['value' => null]]]));
        $this->assertSame([], ProjectLayout::rows([$source], true)[0][0]['zeros']);
    }

    public function test_a_group_without_anything_to_draw_is_compact_and_empty_breakdown_tabs_leave(): void
    {
        [$group] = ProjectLayout::rows([$this->fake(1, 'wporg', ['downloads'], ['downloads'])])[0];
        $this->assertTrue($group['compact']);
        $this->assertSame(['downloads'], array_map(fn ($line) => $line['metric']['key'], $group['lines']));

        $report = fn (array $rows): array => ['rows' => $rows, 'measure' => 'visits'];
        $umami = $this->fake(2, 'umami', ['visits']) + ['breakdowns' => [
            'acquisition' => ['channel' => $report([['label' => 'Direct', 'value' => 3]]), 'referrer' => $report([])],
            'locations' => ['country' => $report([]), 'device' => $report([])],
            'goals' => ['goal' => $report([])],
        ]];
        $groups = array_merge(...ProjectLayout::rows([$umami]));
        $this->assertSame(['audience'], array_column($groups, 'key'), 'Empty goals leave with Conversions.');
        $this->assertSame([['acquisition', ['channel']]], array_map(fn ($block) => [$block['key'], $block['dimensions']], $groups[0]['blocks']));
        $this->assertSame(['locations'], array_map(fn ($line) => $line['metric']['key'], $groups[0]['lines']));
        $this->assertFalse($groups[0]['compact']);
    }

    public function test_several_sources_share_one_chart_per_metric_and_pending_sources_add_none(): void
    {
        [$group] = ProjectLayout::rows([
            $this->fake(1, 'github', ['commits', 'prs_merged', 'loc_changed', 'open_issues']),
            $this->fake(2, 'github', ['commits', 'prs_merged', 'loc_changed', 'open_issues']),
            $this->fake(3, 'azure_devops', ['commits', 'prs_merged', 'pipeline_runs_succeeded', 'pipeline_runs_failed', 'open_issues'], [], null),
        ])[0];
        $this->assertCount(3, $group['sources']);
        $this->assertSame(['commits', 'prs_merged', 'loc_changed', 'open_issues'], array_map(fn ($card) => $card['metric']['key'], $group['cards']));
        // Commits of two repositories add up; the All pill comes first and the chart opens on it.
        $commits = $group['cards'][0];
        $this->assertSame([['all', 'All'], ['1', 'github 1'], ['2', 'github 2']], array_map(fn ($variant) => [$variant['key'], $variant['label']], $commits['variants']));
        $this->assertSame(['sum', 0, 2.0], [$commits['rule'], $commits['default'], $commits['metric']['value']]);
        $this->assertSame([], $group['lines']);
    }

    public function test_the_same_visits_from_two_tools_are_never_added_up(): void
    {
        $ga4 = $this->fake(1, 'ga4', ['visits', 'visitors']);
        $plausible = $this->fake(2, 'plausible', ['visits', 'visitors']);
        // Plausible has the longer history, so the chart opens on it; Google Analytics stays one click away.
        $plausible['metrics'][0]['coverage'] = ['known' => 30, 'total' => 30];
        $ga4['metrics'][0]['coverage'] = ['known' => 12, 'total' => 30];
        $visits = ProjectLayout::rows([$ga4, $plausible])[0][0]['cards'][0];
        $this->assertSame(['pick', 1], [$visits['rule'], $visits['default']]);
        $this->assertSame(['Google Analytics 4', 'Plausible'], array_column($visits['variants'], 'label'));
        $this->assertSame(2, $visits['source']['id']);

        // Two websites in one tool are separate audiences: visits add up, unique visitors never do.
        $site = $this->fake(1, 'umami', ['visits', 'visitors']);
        $app = $this->fake(2, 'umami', ['visits', 'visitors']);
        [$visits, $visitors] = ProjectLayout::rows([$site, $app])[0][0]['cards'];
        $this->assertSame(['sum', 'all'], [$visits['rule'], $visits['variants'][0]['key']]);
        $this->assertSame('pick', $visitors['rule']);
    }

    public function test_values_that_cannot_be_added_open_on_the_source_with_the_most_clicks(): void
    {
        $google = $this->fake(1, 'gsc', ['clicks', 'impressions', 'indexed_pages']);
        $bing = $this->fake(2, 'bing', ['clicks', 'impressions', 'indexed_pages']);
        $bing['metrics'][0]['value'] = 40.0;
        $cards = ProjectLayout::rows([$google, $bing])[0][0]['cards'];
        $indexed = collect($cards)->firstWhere('metric.key', 'indexed_pages');
        $this->assertSame(['never', 1, ['1', '2']], [$indexed['rule'], $indexed['default'], array_column($indexed['variants'], 'key')]);
        $clicks = collect($cards)->firstWhere('metric.key', 'clicks');
        $this->assertSame(['All', 'Google Search Console', 'Bing Webmaster Tools'], array_column($clicks['variants'], 'label'));
        $this->assertSame(41.0, $clicks['metric']['value']);
    }

    public function test_a_day_one_source_has_not_reported_is_a_gap_in_the_total(): void
    {
        $day = fn (?float $one, ?float $two): array => [['date' => '2026-11-01', 'value' => $one, 'partial' => false], ['date' => '2026-11-02', 'value' => $two, 'partial' => false]];
        $sum = ProjectLayout::sum([
            ['key' => 'clicks', 'value' => 5.0, 'previous' => 2.0, 'series' => $day(2.0, 3.0), 'previous_series' => $day(1.0, 1.0)],
            ['key' => 'clicks', 'value' => 4.0, 'previous' => null, 'series' => $day(null, 4.0), 'previous_series' => $day(null, null)],
        ]);
        $this->assertSame([null, 7.0], array_column($sum['series'], 'value'));
        $this->assertSame([9.0, null, null], [$sum['value'], $sum['previous'], $sum['change']]);
        $this->assertSame(['known' => 1, 'total' => 2], $sum['coverage']);
        // Revenue in two currencies is not added up.
        $this->assertNull(ProjectLayout::sum([['value' => 1.0, 'context' => ['currency' => 'EUR']], ['value' => 1.0, 'context' => ['currency' => 'USD']]]));
    }

    public function test_polarity_quality_and_units(): void
    {
        $this->assertSame('up', ProjectLayout::polarity('visits'));
        $this->assertSame('down', ProjectLayout::polarity('pipeline_runs_failed'));
        $this->assertSame('down', ProjectLayout::polarity('crux_origin_inp'));
        $this->assertSame('neutral', ProjectLayout::polarity('loc_changed'));
        $this->assertSame(['good', 'needs-improvement', 'poor'], [ProjectLayout::quality('lab_score', 90), ProjectLayout::quality('lab_score', 50), ProjectLayout::quality('lab_score', 49)]);
        $this->assertSame(['good', 'needs-improvement', 'poor'], [ProjectLayout::quality('crux_lcp', 2500), ProjectLayout::quality('lab_lcp', 4000), ProjectLayout::quality('crux_origin_lcp', 4001)]);
        $this->assertSame(['good', 'poor'], [ProjectLayout::quality('lab_cls', 0.1), ProjectLayout::quality('crux_cls', 0.26)]);
        $this->assertNull(ProjectLayout::quality('visits', 5));
        $this->assertNull(ProjectLayout::quality('lab_lcp', null));
        $this->assertSame(['2.9', 's'], ProjectLayout::format(2900, 'ms'));
        $this->assertSame(['186', 'ms'], ProjectLayout::format(186, 'ms'));
        $this->assertSame(['99.86', '%'], ProjectLayout::format(99.86, 'percent'));
        $this->assertSame(['86', '/100'], ProjectLayout::format(86, 'score'));
    }
}
