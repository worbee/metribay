<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Metribay\Core\Connectors\CollectionResult;
use Metribay\Core\Metrics\ProjectLayout;
use Metribay\Core\Models\HiddenChart;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\SearchBreakdown;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\DataDeletion;
use Metribay\Core\Services\MetricStore;
use Metribay\Core\Services\MonthlySnapshot;
use Metribay\Core\Services\ProjectTransfer;
use Metribay\Core\Services\ProviderCatalog;
use Metribay\Core\Services\SearchBreakdowns;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class SearchBreakdownsTest extends TestCase
{
    use RefreshDatabase;

    private const PROFILE = 'sc-creator-profile:youtube.com/channel/synthetic';

    private User $owner;

    private Workspace $workspace;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Search', 'slug' => 'search']);
        $this->project = $this->scoped(fn () => Project::create(['name' => 'Search', 'slug' => 'search']));
    }

    private function scoped(callable $callback): mixed
    {
        return app(WorkspaceContext::class)->run($this->workspace, $callback);
    }

    private function source(string $kind = 'gsc', string $property = 'sc-domain:example.com'): Source
    {
        return $this->scoped(fn () => Source::create(['project_id' => $this->project->id, 'kind' => $kind, 'label' => $property, 'config' => ['site_url' => $property], 'identity_hash' => hash('sha256', $kind.$property),
            'reporting_timezone' => $kind === 'gsc' ? 'America/Los_Angeles' : 'UTC', 'last_success_at' => CarbonImmutable::now('UTC')]));
    }

    /** @return array<string, mixed> */
    private function row(string $dimension, string $item, float $clicks, float $impressions, ?float $position = 5.0, bool $previous = false, int $days = 30): array
    {
        $end = CarbonImmutable::parse('2026-10-31');

        return ['dimension' => $dimension, 'days' => $days, 'previous' => $previous, 'start_date' => ($previous ? $end->subDays(2 * $days - 1) : $end->subDays($days - 1))->toDateString(),
            'end_date' => ($previous ? $end->subDays($days) : $end)->toDateString(), 'item' => $item, 'clicks' => $clicks, 'impressions' => $impressions, 'position' => $position, 'is_partial' => false];
    }

    /**
     * @param  list<array<string, mixed>>  $lists
     * @param  list<string>  $dimensions
     * @param  list<array<string, mixed>>  $daily
     */
    private function persist(Source $source, array $lists, array $dimensions, array $daily = []): void
    {
        $this->scoped(fn () => app(MetricStore::class)->persist($source, new CollectionResult(daily: $daily, searchLists: $lists, searchDimensions: $dimensions), CarbonImmutable::now('UTC')));
    }

    /** @return list<array{metric: string, date: string, value: float, is_partial: bool}> */
    private function days(string $metric, float $value): array
    {
        return array_map(fn (int $ago): array => ['metric' => $metric, 'date' => CarbonImmutable::now('UTC')->subDays($ago)->toDateString(), 'value' => $value, 'is_partial' => false], range(3, 20));
    }

    private function page(): string
    {
        return route('metribay.projects.show', ['workspace' => 'search', 'project' => $this->project->id]);
    }

    public function test_a_dimension_that_was_read_is_replaced_and_the_others_stay(): void
    {
        $source = $this->source();
        $this->persist($source, [$this->row('page', 'https://example.com/old', 1, 2), $this->row('country', 'ES', 1, 2)], ['page', 'country']);
        $this->assertNotNull($source->refresh()->breakdowns_collected_at);
        $this->persist($source, [$this->row('page', 'https://example.com/new', 3, 4)], ['page']);
        $items = fn (): array => $this->scoped(fn () => SearchBreakdown::query()->orderBy('item')->pluck('item')->all());
        $this->assertSame(['ES', 'https://example.com/new'], $items());
        $this->persist($source, [], []);
        $this->assertSame(['ES', 'https://example.com/new'], $items());
        $this->persist($source, [], ['page']);
        $this->assertSame(['ES'], $items());
    }

    public function test_invalid_lists_are_rejected_before_anything_is_written(): void
    {
        $search = $this->source();
        $bing = $this->source('bing', 'https://example.com');
        $page = $this->row('page', 'https://example.com/a', 1, 2);
        foreach ([
            [$this->source('umami', 'Analytics'), [$page], ['page']],
            [$bing, [$this->row('country', 'ES', 1, 2)], ['country']],
            [$search, [$page], ['country']],
            [$search, [$page, $page], ['page']],
            [$search, [$this->row('country', 'esp', 1, 2)], ['country']],
            [$search, [$this->row('page', str_repeat('a', 1001), 1, 2)], ['page']],
            [$search, [['days' => 14] + $page], ['page']],
            [$search, [['clicks' => -1.0] + $page], ['page']],
            [$search, [['position' => 0.0] + $page], ['page']],
        ] as $case => [$source, $lists, $dimensions]) {
            try {
                $this->persist($source, $lists, $dimensions);
                $this->fail('Expected case '.$case.' to be rejected.');
            } catch (\InvalidArgumentException) {
                $this->assertSame(0, $this->scoped(fn () => SearchBreakdown::query()->count()));
            }
        }
    }

    public function test_a_report_ranks_items_and_compares_them_with_the_window_before(): void
    {
        $source = $this->source();
        $this->persist($source, [
            $this->row('page', 'https://example.com/caf%C3%A9/', 6, 60, 4.0), $this->row('page', 'https://example.com/caf%C3%A9/', 4, 50, 5.5, true),
            $this->row('page', 'https://example.com/', 6, 90, 2.0), $this->row('page', 'https://example.com/fresh', 0, 0, null),
            $this->row('country', 'ES', 5, 50), $this->row('device', 'mobile', 5, 50),
        ], ['page', 'country', 'device']);
        $reports = $this->scoped(fn () => app(SearchBreakdowns::class)->forSources([['id' => $source->id, 'kind' => 'gsc']], 30))[$source->id];

        $this->assertSame(['page', 'country', 'device'], array_keys($reports));
        $rows = $reports['page']['rows'];
        $this->assertSame(['/', '/café', '/fresh'], array_column($rows, 'label'));
        $this->assertSame('blog.example.com/a', SearchBreakdowns::pageLabel('https://blog.example.com/a/', ['https://blog.example.com/a/', 'https://example.com/']));
        $this->assertSame('https://example.com/caf%C3%A9/', $rows[1]['url']);
        $this->assertEqualsWithDelta(50.0, $rows[1]['change'], 0.001);
        $this->assertEqualsWithDelta(1.5, $rows[1]['position_change'], 0.001);
        $this->assertEqualsWithDelta(0.1, $rows[1]['ctr'], 0.0001);
        $this->assertSame([true, false, true], array_column($rows, 'new'));
        $this->assertNull($rows[2]['ctr']);
        $this->assertSame('Spain', $reports['country']['rows'][0]['label']);
        $this->assertSame([], $this->scoped(fn () => app(SearchBreakdowns::class)->forSources([['id' => $source->id, 'kind' => 'gsc']], 7)));
    }

    public function test_the_search_group_shows_the_lists_and_hides_them_like_a_chart(): void
    {
        $gsc = $this->source();
        $bing = $this->source('bing', 'https://example.com');
        $this->persist($gsc, [$this->row('page', 'https://example.com/<b>', 6, 60), $this->row('country', 'ES', 5, 50), $this->row('device', 'mobile', 5, 50)], ['page', 'country', 'device'], [...$this->days('clicks', 5), ...$this->days('impressions', 50), ...$this->days('ai_impressions', 4), ...$this->days('ai_clicks', 0)]);
        $this->persist($bing, [$this->row('page', 'javascript:alert(1)', 1, 10)], ['page']);

        $this->actingAs($this->owner)->get($this->page())->assertOk()
            ->assertSee('Top pages, countries and devices')->assertSee('title="https://example.com/&lt;b&gt;"', false)->assertSee('>/&lt;b&gt;</a>', false)->assertSee('Spain')
            ->assertSee('Bing reports pages only, not countries or devices.')->assertDontSee('href="javascript:', false)
            ->assertSee('Google AI impressions')->assertSee('Reported since 18 May 2026.');

        foreach ([$gsc, $bing] as $source) {
            $this->scoped(fn () => HiddenChart::create(['project_id' => $this->project->id, 'source_id' => $source->id, 'metric_key' => SearchBreakdowns::BLOCK]));
        }
        $this->get($this->page())->assertOk()->assertDontSee('id="breakdown-search_lists"', false);
        $this->assertSame(SearchBreakdowns::LABEL, ProjectLayout::chartLabel(SearchBreakdowns::BLOCK));
    }

    public function test_lists_move_with_their_project_and_are_deleted_with_it(): void
    {
        $this->persist($this->source(), [$this->row('page', 'https://example.com/a', 1, 2)], ['page']);
        $target = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Other', 'slug' => 'other']);
        $moved = app(ProjectTransfer::class)->move($this->workspace, $this->project->id, $target, 1, false);
        $count = fn (Workspace $workspace): int => app(WorkspaceContext::class)->run($workspace, fn (): int => SearchBreakdown::query()->count());
        $this->assertSame([0, 1], [$count($this->workspace), $count($target)]);
        app(DataDeletion::class)->project($target, $moved['project']);
        $this->assertSame(0, $count($target));
    }

    public function test_a_social_profile_is_accepted_and_keeps_its_own_metrics(): void
    {
        $this->assertSame(self::PROFILE, ProviderCatalog::source('gsc', ['site_url' => self::PROFILE], 'America/Los_Angeles')['site_url']);
        try {
            ProviderCatalog::source('gsc', ['site_url' => 'sc-creator-profile:youtube.com'], 'America/Los_Angeles');
            $this->fail('A profile property needs the profile after the platform.');
        } catch (ValidationException) {
            $this->assertSame(['profile_impressions', 'profile_clicks'], ProviderCatalog::metricKeys('gsc', ['site_url' => self::PROFILE]));
        }
        $this->assertContains('clicks', ProviderCatalog::metricKeys('gsc', ['site_url' => 'sc-domain:example.com']));

        $site = $this->source();
        $profile = $this->source('gsc', self::PROFILE);
        $this->assertSame([false, true], [$site->isSocialProfile(), $profile->isSocialProfile()]);
        $this->assertSame([$site->id], $this->scoped(fn () => Source::query()->searchSites()->pluck('id')->all()));

        $this->persist($profile, [], [], [...$this->days('profile_clicks', 3), ...$this->days('profile_impressions', 30)]);
        // A profile's archived queries stay out of the website's monthly report.
        $month = fn (string $query): array => [['month' => '2026-10-01', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'weeks' => null, 'rows' => [['query' => $query, 'clicks' => 9.0, 'impressions' => 90.0, 'position' => 2.0]]]];
        $report = function (Source $source, string $query) use ($month): string {
            $this->scoped(fn () => app(MetricStore::class)->persist($source, new CollectionResult(queryMonths: $month($query)), CarbonImmutable::now('UTC')));

            return (string) json_encode($this->scoped(fn () => app(MonthlySnapshot::class)->store($this->workspace, $this->project, '2026-10', false, CarbonImmutable::parse('2026-11-02'))->refresh()->payload));
        };
        $this->assertStringNotContainsString('video query', $report($profile, 'video query'));
        $this->assertStringContainsString('website query', $report($site, 'website query'));
        $this->actingAs($this->owner)->get($this->page())->assertOk()->assertSee('Profile clicks')->assertSee('From Google to the profile, not to the website');
    }
}
