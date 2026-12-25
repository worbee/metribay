<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Metribay\Core\Connectors\CollectionResult;
use Metribay\Core\Metrics\Period;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\DashboardData;
use Metribay\Core\Services\DemoData;
use Metribay\Core\Services\MetricStore;
use Metribay\Core\Services\UserPreferences;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class OverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Overview', 'slug' => 'overview']);
    }

    private function scoped(callable $callback): mixed
    {
        return app(WorkspaceContext::class)->run($this->workspace, $callback);
    }

    /** @param list<array{0: string, 1: int, 2: float}> $rows metric, days ago, value */
    private function source(Project $project, string $kind, string $label, array $rows): Source
    {
        $now = CarbonImmutable::now('UTC');
        $source = Source::create(['project_id' => $project->id, 'kind' => $kind, 'label' => $label, 'config' => [], 'identity_hash' => hash('sha256', $project->id.$label), 'reporting_timezone' => 'UTC', 'last_success_at' => $now, 'latest_data_date' => $now->toDateString()]);
        app(MetricStore::class)->persist($source, new CollectionResult(array_map(fn (array $row): array => ['metric' => $row[0], 'date' => $now->subDays($row[1])->toDateString(), 'value' => $row[2], 'is_partial' => false], $rows)), $now);

        return $source;
    }

    private function fixtures(): void
    {
        $this->scoped(function () {
            $busy = Project::create(['name' => 'Busy', 'slug' => 'busy', 'domain' => 'busy.example.test']);
            $this->source($busy, 'umami', 'Website', [['visits', 1, 10.0], ['visits', 2, 5.0], ['visits', 9, 6.0], ['visitors', 1, 8.0]]);
            $this->source($busy, 'umami', 'Application', [['visits', 1, 4.0], ['visits', 9, 4.0]]);
            $this->source($busy, 'gsc', 'Google', [['clicks', 1, 7.0]]);
            $this->source($busy, 'bing', 'Bing', [['clicks', 2, 2.0]]);
            $this->source($busy, 'github', 'Repository', [['commits', 1, 12.0], ['prs_merged', 1, 3.0]]);
            $this->source($busy, 'uptimerobot', 'Production', [['monitor_status', 0, 2.0], ['uptime_24h', 0, 100.0]]);
            $this->source($busy, 'uptimerobot', 'Staging', [['monitor_status', 0, 9.0], ['uptime_24h', 0, 91.5]]);
            $quiet = Project::create(['name' => 'Quiet', 'slug' => 'quiet', 'domain' => 'quiet.example.test']);
            $this->source($quiet, 'umami', 'Website', [['visits', 1, 40.0]]);
            Project::create(['name' => 'Empty', 'slug' => 'empty']);
        });
    }

    public function test_each_project_gets_one_combined_value_per_kind_of_data(): void
    {
        $this->fixtures();
        $projects = collect($this->scoped(fn () => app(DashboardData::class)->projects(7)))->keyBy('name');
        $busy = $projects['Busy']['summary'];

        $this->assertSame(19.0, $busy['traffic']['value']);
        $this->assertSame('visits', $busy['traffic']['key']);
        $this->assertSame(10.0, $busy['traffic']['previous']);
        $this->assertEqualsWithDelta(90.0, $busy['traffic']['change'], 0.001);
        $this->assertCount(7, $busy['traffic']['series']);
        $this->assertSame(14.0, $busy['traffic']['series'][5]);
        $this->assertNull($busy['traffic']['series'][0]);
        $this->assertEqualsCanonicalizing(['Website', 'Application'], array_column($busy['traffic']['parts'], 'label'));
        $this->assertSame(9.0, $busy['search']['value']);
        $this->assertSame(12.0, $busy['development']['value']);
        $this->assertSame(3.0, $busy['development']['secondary']);
        $this->assertSame(['value' => 91.5, 'up' => 1, 'down' => 1, 'total' => 2, 'state' => 'down'], array_intersect_key($busy['uptime'], array_flip(['up', 'down', 'total', 'state', 'value'])));
        $this->assertArrayNotHasKey('downloads', $busy);
        $this->assertSame('failed', $projects['Busy']['status']);
        $this->assertNull($projects['Quiet']['summary']['traffic']['change']);
        $this->assertSame([], $projects['Empty']['summary']);
        $this->assertSame('empty', $projects['Empty']['status']);
    }

    public function test_overview_gives_the_same_summary_with_only_the_values_it_reads(): void
    {
        $this->fixtures();
        foreach ([1, 7, 30] as $days) {
            $full = $this->scoped(fn () => app(DashboardData::class)->projects($days));
            $overview = $this->scoped(fn () => app(DashboardData::class)->overview($days));
            $this->assertSame(array_column($full, 'summary'), array_column($overview, 'summary'));
            $this->assertSame(array_column($full, 'status'), array_column($overview, 'status'));
            $this->assertSame(array_map(fn (array $project): array => array_column($project['sources'], 'status'), $full), array_map(fn (array $project): array => array_column($project['sources'], 'status'), $overview));
        }
        $website = collect($overview)->firstWhere('name', 'Busy')['sources'][0];
        // Visitors are never in the summary, and no metric keeps its dated points.
        $this->assertSame(['visits'], array_column($website['metrics'], 'key'));
        $this->assertArrayNotHasKey('series', $website['metrics'][0]);
        $this->assertArrayNotHasKey('previous_series', $website['metrics'][0]);
        $this->assertCount(30, $website['metrics'][0]['values']);
    }

    public function test_data_sources_keep_the_order_they_were_added_in_after_a_sync(): void
    {
        $this->fixtures();
        $this->scoped(function () {
            $project = Project::where('name', 'Busy')->sole();
            $labels = ['Website', 'Application', 'Google', 'Bing', 'Repository', 'Production', 'Staging'];
            // Every sync updates its source, and PostgreSQL then returns that row last unless the query has an order.
            foreach (['Website', 'Bing', 'Google'] as $label) {
                $project->sources()->where('label', $label)->sole()->update(['last_success_at' => CarbonImmutable::now('UTC')->addMinute()]);
            }
            $this->assertSame($labels, $project->sources()->pluck('label')->all());
            $this->assertSame($labels, Project::with('sources')->findOrFail($project->id)->sources->pluck('label')->all());
            $this->assertSame($labels, array_column(app(DashboardData::class)->projects(7, $project->id)[0]['sources'], 'label'));
        });
    }

    public function test_project_settings_still_list_data_sources_by_name(): void
    {
        $this->fixtures();
        $project = $this->scoped(fn () => Project::where('name', 'Busy')->sole());
        $response = $this->actingAs($this->owner)->get("/w/overview/projects/{$project->id}/settings")->assertOk();

        $this->assertSame(['Application', 'Bing', 'Google', 'Production', 'Repository', 'Staging', 'Website'], $response->viewData('project')->sources->pluck('label')->all());
    }

    public function test_long_range_sparklines_fit_the_cell_and_keep_gaps(): void
    {
        $this->scoped(function () {
            $project = Project::create(['name' => 'Long', 'slug' => 'long']);
            $this->source($project, 'umami', 'Website', [...array_map(fn (int $ago): array => ['visits', $ago, 1.0], range(1, 30)), ...array_map(fn (int $ago): array => ['visits', $ago, 10.0], range(100, 120))]);
            $this->source($project, 'uptimerobot', 'Production', [['monitor_status', 0, 2.0], ['uptime_24h', 1, 90.0], ['uptime_24h', 2, 100.0], ['uptime_24h', 3, 99.0]]);
        });
        $now = CarbonImmutable::now('UTC');
        // 180 days: three days per point, the newest day last.
        $period = Period::custom($now->subDays(180)->toDateString(), $now->subDay()->toDateString());
        $summary = $this->scoped(fn () => app(DashboardData::class)->overview($period))[0]['summary'];

        $this->assertSame(240.0, $summary['traffic']['value']);
        $traffic = $summary['traffic']['series'];
        $this->assertCount(DashboardData::SPARKLINE_POINTS, $traffic);
        $this->assertNull($traffic[0]);
        $this->assertSame(array_fill(20, 7, 10.0), array_slice($traffic, 20, 7, true));
        $this->assertSame(array_fill(27, 23, null), array_slice($traffic, 27, 23, true));
        $this->assertSame(array_fill(50, 10, 1.0), array_slice($traffic, 50, 10, true));
        // Uptime keeps the lowest day of each stretch, so a dip still shows.
        $this->assertCount(DashboardData::SPARKLINE_POINTS, $summary['uptime']['series']);
        $this->assertSame(90.0, $summary['uptime']['series'][59]);
        $this->assertSame($summary, $this->scoped(fn () => app(DashboardData::class)->projects($period))[0]['summary']);
    }

    public function test_a_two_year_overview_of_the_sample_portfolio_stays_small(): void
    {
        // A short history keeps the test quick; the cost came from the length of the range, not the number of rows.
        app(DemoData::class)->populate($this->workspace, days: 100);
        $now = CarbonImmutable::now('UTC');
        $period = Period::custom($now->subDays(Period::MAX_DAYS)->toDateString(), $now->subDay()->toDateString());
        gc_collect_cycles();
        memory_reset_peak_usage();
        $before = memory_get_usage();
        $projects = $this->scoped(fn () => app(DashboardData::class)->overview($period));
        // About 6 MB; building every daily point for the whole portfolio took over 180 MB here.
        $this->assertLessThan(32 * 1024 * 1024, memory_get_peak_usage() - $before);
        $this->assertCount(7, $projects);
        $this->assertNotNull(collect($projects)->firstWhere('slug', 'sample-switchback-journal')['summary']['traffic']['value']);

        $this->actingAs($this->owner)->get('/w/overview?from='.$period->from.'&to='.$period->to)->assertOk()->assertSee('class="sparkline"', false);
    }

    public function test_a_few_projects_open_as_cards_and_the_table_is_one_click_away(): void
    {
        $this->fixtures();
        $html = $this->actingAs($this->owner)->get('/w/overview?days=7')->assertOk()
            ->assertSee('class="project-card', false)->assertDontSee('class="overview-table', false)
            ->assertSee('Visits')->assertSee('Search clicks')->assertSee('Commits · PRs')->assertSee('Uptime · 24h')->assertDontSee('>Downloads<', false)
            ->assertSee('1 data source needs attention')->assertSee('class="sparkline"', false)->assertSee('1/2')
            // A project without data sources gets its first one as the suggestion.
            ->assertSee('Bring in your first numbers')->assertSee('wire:click="setLayout(\'table\')"', false)
            ->getContent();
        $this->assertTrue(strpos($html, '>Busy<') < strpos($html, '>Empty<') && strpos($html, '>Empty<') < strpos($html, '>Quiet<'));

        UserPreferences::set($this->owner, 'layout', 'table');
        $this->get('/w/overview?days=7')->assertOk()
            ->assertSee('class="overview-table', false)->assertDontSee('class="project-card', false)
            ->assertSee('All projects')->assertSee('View project details')->assertSee('No data sources')->assertSee('Last 7 days')
            ->assertSeeInOrder(['All projects', '>Busy<', '>Empty<', '>Quiet<'], false);
    }

    public function test_a_card_only_reports_findings_it_could_check(): void
    {
        $this->scoped(fn () => $this->source(Project::create(['name' => 'Plugin', 'slug' => 'plugin']), 'wporg', 'Downloads', [['downloads', 1, 10.0]]));
        $this->actingAs($this->owner)->get('/w/overview')->assertOk()->assertSee('Downloads')
            ->assertDontSee('Recent findings')->assertDontSee('No significant changes');

        $this->scoped(fn () => $this->source(Project::query()->sole(), 'uptimerobot', 'Production', [['monitor_status', 0, 2.0]]));
        $this->get('/w/overview')->assertSee('Recent findings')->assertSee('No significant changes in the data we checked.');
    }

    public function test_the_first_import_is_marked_for_quick_refreshes_and_a_failure_does_not_promise_history(): void
    {
        $source = $this->scoped(function (): Source {
            $source = $this->source(Project::create(['name' => 'Blog', 'slug' => 'blog']), 'feed', 'Posts', []);
            $source->forceFill(['last_success_at' => null])->save();

            return $source;
        });
        $project = '/w/overview/projects/'.$source->project_id;
        $this->actingAs($this->owner)->get('/w/overview')->assertOk()->assertSee('data-import-pending', false);
        $this->get($project)->assertSee('data-import-pending', false)->assertSee('Your first import is in progress.');

        $this->scoped(fn () => $source->forceFill(['consecutive_failures' => 1, 'error_code' => 'ConnectorException'])->save());
        $this->get('/w/overview')->assertDontSee('data-import-pending', false);
        $this->get($project)->assertDontSee('data-import-pending', false)->assertSee('Check the data source settings.')
            ->assertDontSee('its connected account')->assertDontSee('Existing history is shown below.');

        $this->scoped(fn () => $source->forceFill(['last_success_at' => now()->subDay()])->save());
        $this->get($project)->assertSee('Existing history is shown below.');
    }

    public function test_open_issues_sum_latest_repository_counts_and_chart_only_complete_daily_snapshots(): void
    {
        $project = $this->scoped(function () {
            $project = Project::create(['name' => 'Issues', 'slug' => 'issues']);
            $this->source($project, 'github', 'App', [['open_issues', 0, 3.0], ['open_issues', 1, 5.0], ['open_issues', 3, 9.0], ['open_issues', 9, 10.0]]);
            $this->source($project, 'github', 'Library', [['open_issues', 0, 0.0], ['open_issues', 3, 2.0], ['open_issues', 9, 4.0]]);

            return $project;
        });
        $data = $this->scoped(fn () => app(DashboardData::class)->projects(7))[0];
        $issues = $data['summary']['issues'];
        $this->assertSame('open_issues', $issues['key']);
        $this->assertSame(3.0, $issues['value']);
        $this->assertSame(14.0, $issues['previous']);
        $this->assertNull($issues['change']);
        $this->assertSame([null, null, null, 11.0, null, null, 3.0], $issues['series']);
        $this->assertEqualsCanonicalizing([['label' => 'App', 'value' => '3'], ['label' => 'Library', 'value' => '0']], $issues['parts']);

        $this->actingAs($this->owner)->get('/w/overview?days=7')->assertOk()
            ->assertSee('Open issues')->assertSee('class="sparkline"', false)
            ->assertDontSee('class="cell-change', false);
        $response = $this->get('/w/overview/projects/'.$project->id.'?days=7')->assertOk()
            ->assertSee('Open issues')->assertSee('Daily snapshots · no historical backfill')->assertSee('Observed '.CarbonImmutable::now('UTC')->translatedFormat('j M'));
        $this->assertStringContainsString('chart-'.$data['sources'][0]['id'].'-open_issues-label', $response->getContent());
    }

    public function test_issue_totals_do_not_compare_snapshots(): void
    {
        $this->scoped(function () {
            foreach (['Unknown' => [], 'Zero' => [['open_issues', 0, 0.0], ['open_issues', 9, 20.0]], 'Busy' => [['open_issues', 0, 8.0], ['open_issues', 9, 5.0]]] as $name => $rows) {
                $project = Project::create(['name' => $name, 'slug' => strtolower($name)]);
                $this->source($project, 'github', $name, $rows);
            }
        });
        UserPreferences::set($this->owner, 'layout', 'table');
        $this->actingAs($this->owner)->get('/w/overview?days=7')->assertOk()
            ->assertSee('Open issues')->assertSee('All projects')->assertSee('data-metric-number="8"', false)
            ->assertDontSee('class="cell-change', false)
            ->assertSeeInOrder(['>Busy<', '>Unknown<', '>Zero<'], false);
    }

    public function test_overview_omits_issues_when_no_connected_source_supports_them(): void
    {
        $this->scoped(function () {
            $project = Project::create(['name' => 'Website', 'slug' => 'website']);
            $this->source($project, 'umami', 'Traffic', [['visits', 0, 1.0]]);
        });
        $this->actingAs($this->owner)->get('/w/overview')->assertOk()->assertDontSee('Open issues');
    }
}
