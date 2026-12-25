<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Metribay\Core\Connectors\CollectionResult;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\DashboardData;
use Metribay\Core\Services\MetricStore;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class CalmChartsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Calm', 'slug' => 'calm']);
    }

    private function scoped(callable $callback): mixed
    {
        return app(WorkspaceContext::class)->run($this->workspace, $callback);
    }

    /**
     * @param  array<int, float>  $byDaysAgo
     * @param  list<int>  $partialDaysAgo
     */
    private function source(Project $project, string $kind, string $label, string $metric, array $byDaysAgo, array $partialDaysAgo = []): Source
    {
        $now = CarbonImmutable::now('UTC');
        $source = Source::create(['project_id' => $project->id, 'kind' => $kind, 'label' => $label, 'config' => [], 'identity_hash' => hash('sha256', $project->id.$label), 'reporting_timezone' => 'UTC', 'last_success_at' => $now, 'latest_data_date' => $now->toDateString()]);
        $rows = [];
        foreach ($byDaysAgo as $ago => $value) {
            $rows[] = ['metric' => $metric, 'date' => $now->subDays($ago)->toDateString(), 'value' => $value, 'is_partial' => in_array($ago, $partialDaysAgo, true)];
        }
        app(MetricStore::class)->persist($source, new CollectionResult($rows), $now);

        return $source;
    }

    /** @return array<int, float> 300 a day for 40 days, with a spike 3 days ago and a fall 6 days ago */
    private function visits(): array
    {
        $days = array_fill(1, 40, 300.0);
        $days[3] = 900.0;
        $days[6] = 100.0;

        return $days;
    }

    public function test_the_overview_marks_unusual_days_with_the_period_before_as_baseline(): void
    {
        $this->scoped(function () {
            $project = Project::create(['name' => 'Site', 'slug' => 'site']);
            $this->source($project, 'umami', 'Website', 'visits', $this->visits());
        });
        $traffic = $this->scoped(fn () => app(DashboardData::class)->overview(30))[0]['summary']['traffic'];

        // Thirty days end today: index 29 is today, 3 days ago is index 26, 6 days ago index 23.
        $this->assertSame([23 => 'low', 26 => 'high'], $traffic['marks']);
        $this->assertSame(['kind' => 'high', 'date' => CarbonImmutable::now('UTC')->subDays(3)->toDateString()], $traffic['unusual']);
        $strip = DashboardData::strip(['traffic' => $traffic], ['traffic' => 'Visits'], 30);
        $this->assertCount(30, $strip['days']);
        $this->assertSame(['date' => CarbonImmutable::now('UTC')->subDays(3)->toDateString(), 'kind' => 'high', 'missing' => false, 'labels' => ['Visits']], $strip['days'][26]);
        $this->assertSame('low', $strip['days'][23]['kind']);
        $this->assertSame(2, $strip['count']);
        $this->assertSame('high', $strip['latest']['kind']);
        // Today has no visits yet: a missing day, not a fall.
        $this->assertTrue($strip['days'][29]['missing']);

        // Seven days have only the seven before as a baseline: too few known days for the first of them.
        $week = $this->scoped(fn () => app(DashboardData::class)->overview(7))[0]['summary']['traffic'];
        $this->assertSame([3 => 'high'], $week['marks']);
    }

    public function test_an_unfinished_day_is_not_low_on_cards_in_the_strip_or_in_the_totals(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-12 09:00', 'UTC'));
        $days = [0 => 72.0] + array_fill(1, 40, 300.0);
        $this->scoped(function () use ($days) {
            foreach (['One', 'Two', 'Three', 'Four'] as $name) {
                $this->source(Project::create(['name' => $name, 'slug' => strtolower($name)]), 'umami', $name, 'visits', $days, [0]);
            }
        });

        foreach (['overview', 'projects'] as $method) {
            $traffic = $this->scoped(fn () => app(DashboardData::class)->{$method}(30))[0]['summary']['traffic'];
            $this->assertTrue($traffic['partial']);
            $this->assertSame([], $traffic['marks']);
            $this->assertNull($traffic['unusual']);
            $this->assertSame(0, DashboardData::strip(['traffic' => $traffic], ['traffic' => 'Visits'], 30)['count']);
        }
        foreach (['cards', 'table'] as $layout) {
            $this->owner->forceFill(['preferences' => ['layout' => $layout]])->save();
            $page = $this->actingAs($this->owner)->get('/w/calm')->assertOk()->getContent();
            $this->assertStringNotContainsString('is-low"></', $page);
            $this->assertStringNotContainsString('spark-mark is-low', $page);
            $this->assertStringNotContainsString('low on 12 Dec', $page);
        }

        // Once the day is final, the same number is a fall.
        $this->travelTo(CarbonImmutable::parse('2026-12-13 09:00', 'UTC'));
        $this->scoped(fn () => Source::query()->get()->each(fn (Source $source) => app(MetricStore::class)->persist($source, new CollectionResult([['metric' => 'visits', 'date' => '2026-12-12', 'value' => 72.0, 'is_partial' => false]]), CarbonImmutable::now('UTC'))));
        $traffic = $this->scoped(fn () => app(DashboardData::class)->overview(30))[0]['summary']['traffic'];
        $this->assertSame(['kind' => 'low', 'date' => '2026-12-12'], $traffic['unusual']);
        $this->actingAs($this->owner)->get('/w/calm')->assertOk()->assertSee('low on 12 Dec');
    }

    public function test_quiet_weekends_are_not_low_but_a_weekend_fall_is(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00', 'UTC'));
        $days = [];
        for ($ago = 1; $ago <= 60; $ago++) {
            $days[$ago] = CarbonImmutable::now('UTC')->subDays($ago)->isWeekend() ? 120.0 : 300.0;
        }
        // Saturday 14 November had a spike; the Saturdays after it are ordinary, also at the start of the period.
        $days[30] = 290.0;
        $this->scoped(function () use ($days) {
            foreach (['One', 'Two', 'Three', 'Four'] as $name) {
                $this->source(Project::create(['name' => $name, 'slug' => strtolower($name)]), 'umami', $name, 'visits', $days);
            }
        });
        foreach ([7, 30] as $period) {
            $this->assertSame([], $this->scoped(fn () => app(DashboardData::class)->overview($period))[0]['summary']['traffic']['day_marks']);
        }
        foreach (['cards', 'table'] as $layout) {
            $this->owner->forceFill(['preferences' => ['layout' => $layout]])->save();
            $this->actingAs($this->owner)->get('/w/calm?days=30')->assertOk()->assertDontSee('low on');
        }

        // Half an ordinary Sunday is a fall, in the project and in the All projects row.
        $this->scoped(fn () => Source::query()->get()->each(fn (Source $source) => app(MetricStore::class)->persist($source, new CollectionResult([['metric' => 'visits', 'date' => '2026-12-13', 'value' => 50.0, 'is_partial' => false]]), CarbonImmutable::now('UTC'))));
        $traffic = $this->scoped(fn () => app(DashboardData::class)->overview(30))[0]['summary']['traffic'];
        $this->assertSame(['kind' => 'low', 'date' => '2026-12-13'], $traffic['unusual']);
        $page = $this->actingAs($this->owner)->get('/w/calm?days=30')->assertOk()->getContent();
        $this->assertSame(5, substr_count($page, 'low on 13 Dec'));
    }

    public function test_a_higher_floor_from_project_settings_keeps_the_days_quiet(): void
    {
        $project = $this->scoped(function () {
            $project = Project::create(['name' => 'Site', 'slug' => 'site', 'display' => ['floors' => ['visits' => 1000]]]);
            $this->source($project, 'umami', 'Website', 'visits', $this->visits());

            return $project;
        });
        $traffic = $this->scoped(fn () => app(DashboardData::class)->overview(30))[0]['summary']['traffic'];
        $this->assertSame([], $traffic['marks']);
        $this->assertNull($traffic['unusual']);

        $this->actingAs($this->owner)->patch('/w/calm/projects/'.$project->id.'/unusual-days', ['floors' => ['visits' => 100]])
            ->assertRedirect('/w/calm/projects/'.$project->id.'/settings#unusual-days');
        // The default floor is not stored.
        $this->assertNull($project->refresh()->display);
        $this->actingAs($this->owner)->patch('/w/calm/projects/'.$project->id.'/unusual-days', ['floors' => ['visits' => 20, 'clicks' => 5]])->assertSessionHasErrors('floors');
        $this->actingAs($this->owner)->patch('/w/calm/projects/'.$project->id.'/unusual-days', ['floors' => ['visits' => 20]])->assertSessionHasNoErrors();
        $this->assertSame(['floors' => ['visits' => 20]], $project->refresh()->display);
        $this->get('/w/calm/projects/'.$project->id.'/settings')->assertOk()->assertSee('Visits floor')->assertSee('value="20"', false);
    }

    public function test_visits_from_two_different_tools_are_never_added_up(): void
    {
        $this->scoped(function () {
            $project = Project::create(['name' => 'Site', 'slug' => 'site']);
            $this->source($project, 'ga4', 'Google Analytics', 'visits', [1 => 100.0, 2 => 100.0, 3 => 100.0]);
            $this->source($project, 'plausible', 'Plausible', 'visits', [1 => 90.0, 2 => 90.0]);
            $this->source($project, 'gsc', 'Google', 'clicks', [1 => 7.0, 2 => 3.0]);
            $this->source($project, 'bing', 'Bing', 'clicks', [1 => 2.0]);
        });
        $summary = $this->scoped(fn () => app(DashboardData::class)->overview(7))[0]['summary'];

        // The tool with the longest history stands for the project; both stay in the breakdown.
        $this->assertSame(300.0, $summary['traffic']['value']);
        $this->assertEqualsCanonicalizing(['Google Analytics', 'Plausible'], array_column($summary['traffic']['parts'], 'label'));
        // Separate counts add up; a day one engine has not reported is a gap, not a partial total.
        $this->assertSame(12.0, $summary['search']['value']);
        $this->assertSame(9.0, $summary['search']['series'][5]);
        $this->assertNull($summary['search']['series'][4]);
    }

    public function test_sparklines_draw_dots_only_on_unusual_days(): void
    {
        $this->scoped(function () {
            $project = Project::create(['name' => 'Site', 'slug' => 'site']);
            $this->source($project, 'umami', 'Website', 'visits', $this->visits());
        });

        $page = $this->actingAs($this->owner)->get('/w/calm')->assertOk()->getContent();
        $this->assertSame(1, substr_count($page, 'class="spark-mark is-high"'));
        $this->assertSame(1, substr_count($page, 'class="spark-mark is-low"'));
    }
}
