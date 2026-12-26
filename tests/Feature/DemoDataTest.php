<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Metribay\Core\Connectors\GscConnector;
use Metribay\Core\Models\DailyMetric;
use Metribay\Core\Models\MonthlyReport;
use Metribay\Core\Models\PeriodMetric;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\ProjectEvent;
use Metribay\Core\Models\SearchBreakdown;
use Metribay\Core\Models\SearchQuery;
use Metribay\Core\Models\SearchQueryMonth;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\DashboardData;
use Metribay\Core\Services\DemoData;
use Metribay\Core\Services\WorkspaceContext;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    private const DAYS = 100;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $owner = User::factory()->create(['email' => 'owner@example.test']);
        $this->workspace = Workspace::create(['owner_id' => $owner->id, 'name' => 'Samples', 'slug' => 'samples']);
    }

    public function test_stored_samples_keep_the_rules_of_real_data(): void
    {
        $this->assertSame(7, app(DemoData::class)->populate($this->workspace, days: self::DAYS));
        $today = CarbonImmutable::now('UTC')->startOfDay();

        app(WorkspaceContext::class)->run($this->workspace, function () use ($today): void {
            $this->assertSame(7, Project::query()->where('domain', 'like', '%.example')->where('name', 'like', '% · Sample')->count());
            // Collection is on in this installation, so samples stay paused.
            $this->assertSame(0, Source::query()->where('enabled', true)->count());
            $source = fn (string $project, string $kind): Source => Source::query()->where('kind', $kind)->whereHas('project', fn ($q) => $q->where('slug', 'sample-'.$project))->firstOrFail();
            $series = fn (Source $source, string $metric) => DailyMetric::query()->where('source_id', $source->id)->where('metric', $metric)->orderBy('date')->get()
                ->mapWithKeys(fn (DailyMetric $row): array => [$row->date->toDateString() => (float) $row->value]);

            foreach (Source::query()->whereIn('kind', ['ga4', 'umami', 'plausible', 'matomo'])->get() as $analytics) {
                [$visits, $visitors, $views] = [$series($analytics, 'visits'), $series($analytics, 'visitors'), $series($analytics, 'pageviews')];
                foreach ($visits as $date => $count) {
                    $this->assertGreaterThanOrEqual($visitors[$date], $count, $analytics->label.' '.$date);
                    $this->assertGreaterThanOrEqual($count, $views[$date], $analytics->label.' '.$date);
                }
                $this->assertGreaterThanOrEqual(1.7, $views->sum() / $visits->sum());
                $this->assertLessThanOrEqual(3.0, $views->sum() / $visits->sum());
                $periods = PeriodMetric::query()->where('source_id', $analytics->id)->where('metric', 'visitors')->get();
                if ($analytics->kind === 'matomo') {
                    $this->assertCount(0, $periods, 'Matomo has no custom-range unique visitors to store.');

                    continue;
                }
                $this->assertNotEmpty($periods);
                // Unique visitors of a window are never the sum of its days.
                foreach ($periods as $period) {
                    $days = $visitors->filter(fn (float $value, string $date): bool => $date >= $period->start_date->toDateString() && $date <= $period->end_date->toDateString());
                    $this->assertLessThan($days->sum(), $period->value);
                    $this->assertGreaterThanOrEqual($days->max(), $period->value);
                }
            }

            foreach (Source::query()->whereIn('kind', ['gsc', 'bing'])->get() as $search) {
                $prefix = $search->isSocialProfile() ? 'profile_' : '';
                [$clicks, $impressions] = [$series($search, $prefix.'clicks'), $series($search, $prefix.'impressions')];
                foreach ($clicks as $date => $count) {
                    $this->assertLessThanOrEqual($impressions[$date], $count);
                }
                if ($search->isSocialProfile()) {
                    $this->assertCount(0, $series($search, 'clicks'));

                    continue;
                }
                // Google's AI features are part of the site's impressions and clicks.
                foreach ($search->kind === 'gsc' ? $series($search, 'ai_impressions') : [] as $date => $count) {
                    $this->assertGreaterThanOrEqual(GscConnector::AI_SINCE, $date);
                    $this->assertLessThanOrEqual($impressions[$date], $count);
                }
                // Countries and devices share out every impression; pages come from the named queries only.
                $listed = fn (string $dimension): float => (float) SearchBreakdown::query()->where('source_id', $search->id)->where('dimension', $dimension)->where('days', 90)->where('previous', false)->sum('impressions');
                $this->assertGreaterThan(0.0, $listed('page'));
                if ($search->kind === 'gsc') {
                    $this->assertSame($listed('country'), $listed('device'));
                    $this->assertGreaterThan($listed('page'), $listed('device'));
                }
                // Top queries leave out rare ones, so they explain part of the site's clicks.
                $top = SearchQuery::query()->where('source_id', $search->id)->where('days', 90)->where('previous', false)->get();
                $site = $clicks->filter(fn (float $value, string $date): bool => $date >= $top->min('start_date')->toDateString() && $date <= $top->max('end_date')->toDateString())->sum();
                $this->assertGreaterThan(0.5 * $site, $top->sum('clicks'));
                $this->assertLessThan(0.9 * $site, $top->sum('clicks'));
                $this->assertGreaterThan(0, SearchQueryMonth::query()->where('source_id', $search->id)->count());
            }

            // Search Console's two freshest days and today's counts are provisional; GA4 keeps three days open.
            $gsc = $source('tallybird', 'gsc');
            $this->assertSame(2, DailyMetric::query()->where('source_id', $gsc->id)->where('metric', 'clicks')->where('is_partial', true)->count());
            $this->assertSame(3, DailyMetric::query()->where('source_id', $source('tallybird', 'ga4')->id)->where('metric', 'visits')->where('is_partial', true)->count());

            // The self-hosted tracker was down for two days: those days are unknown, not zero.
            $umami = $series($source('kestrel-photo', 'umami'), 'visits');
            $this->assertArrayNotHasKey($today->subDays(63)->toDateString(), $umami->all());
            $this->assertArrayNotHasKey($today->subDays(64)->toDateString(), $umami->all());
            $this->assertArrayHasKey($today->subDays(65)->toDateString(), $umami->all());
            $this->assertNotContains(0.0, $umami->all());

            // Stories line up with their events.
            $visits = $series($source('tallybird', 'ga4'), 'visits');
            $launch = ProjectEvent::query()->where('title', 'Product Hunt launch')->firstOrFail()->date->toDateString();
            // GA4 reports in Berlin time, so late in the UTC day the spike sits one day after the UTC event date.
            $this->assertGreaterThan(3 * $visits->median(), max($visits[$launch] ?? 0, $visits[CarbonImmutable::parse($launch)->addDay()->toDateString()] ?? 0));
            $downloads = $series($source('quillform', 'wporg'), 'downloads');
            $this->assertGreaterThan(2 * $downloads->median(), $downloads[$today->subDays(8)->toDateString()]);
            $this->assertTrue(ProjectEvent::query()->where('origin', 'github_release')->where('title', 'v4.3.0')->exists());
            $this->assertLessThan(100.0, $series($source('tallybird', 'uptimerobot'), 'uptime_24h')[$today->subDays(23)->toDateString()]);
            $score = $series($source('alder-and-finch', 'pagespeed'), 'lab_score');
            $this->assertGreaterThan($score[$today->subDays(25)->toDateString()] + 15, $score[$today->subDays(5)->toDateString()]);

            $overview = app(DashboardData::class)->projects(30);
            $this->assertCount(7, $overview);
            $this->assertNotNull(collect($overview)->firstWhere('slug', 'sample-switchback-journal')['summary']['traffic']['change']);

            $tallybird = Project::query()->where('slug', 'sample-tallybird')->firstOrFail();
            $report = MonthlyReport::query()->where('project_id', $tallybird->id)->whereNotNull('sealed_at')->orderByDesc('month')->first();
            $this->assertNotNull($report);
            $this->assertNull(MonthlyReport::query()->where('project_id', $tallybird->id)->whereDate('month', $today->startOfMonth()->toDateString())->whereNotNull('sealed_at')->first());
            $withFigures = collect($report->payload['sources'])->filter(fn (array $source): bool => collect($source['metrics'])->contains(fn (array $metric): bool => $metric['value'] !== null));
            $this->assertGreaterThanOrEqual(4, $withFigures->count());
            // Analytics samples store a provider total per calendar month, as the connectors do, so visitors are known.
            $ga4 = collect($report->payload['sources'])->firstWhere('kind', 'ga4');
            $this->assertNotNull(collect($ga4['metrics'])->firstWhere('key', 'visitors')['value']);
            $this->assertNotNull($ga4['chart']);
            $this->assertCount(13, $ga4['chart']['months']);
            $this->assertNotSame([], collect($ga4['breakdowns'])->where('dimension', 'referrer')->all());
            $matomo = Source::query()->where('kind', 'matomo')->firstOrFail();
            $this->assertSame(0, PeriodMetric::query()->where('source_id', $matomo->id)->count());
        });

        // Replacement needs overlapping sample identities, not another full history.
        app(DemoData::class)->populate($this->workspace, days: 30);
        $this->assertSame(7, app(WorkspaceContext::class)->run($this->workspace, fn () => Project::query()->count()));
    }

    public function test_samples_are_active_only_when_collection_is_switched_off(): void
    {
        config(['metribay.collection.enabled' => false]);
        Bus::fake();
        app(DemoData::class)->populate($this->workspace, days: 30);

        $this->assertSame(0, app(WorkspaceContext::class)->run($this->workspace, fn () => Source::query()->where('enabled', false)->count()));
        $this->artisan('metribay:sync')->expectsOutputToContain('switched off')->assertSuccessful();
        Bus::assertNothingDispatched();
    }

    public function test_samples_do_not_age_into_failures_while_collection_is_switched_off(): void
    {
        config(['metribay.collection.enabled' => false]);
        app(DemoData::class)->populate($this->workspace, days: 30);
        $failed = fn (): int => app(WorkspaceContext::class)->run($this->workspace, fn (): int => collect(app(DashboardData::class)->projects(30))
            ->flatMap(fn (array $project): array => $project['sources'])->where('status', 'failed')->count());
        $fresh = $failed();

        // A demo is rebuilt once a day and never collects, so every source outlives its usual schedule.
        $this->travel(20)->hours();
        $this->assertSame($fresh, $failed());

        // An installation that does collect still reports the same sources as overdue.
        config(['metribay.collection.enabled' => true]);
        $this->assertGreaterThan($fresh, $failed());
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function sealDays(): array
    {
        return ['before the seal day' => ['2026-12-02 09:00:00', false], 'on the seal day' => ['2026-12-05 09:00:00', true]];
    }

    #[DataProvider('sealDays')]
    public function test_the_newest_closed_month_stays_open_until_the_seal_day(string $now, bool $sealed): void
    {
        app(DemoData::class)->populate($this->workspace, now: CarbonImmutable::parse($now, 'UTC'), days: 75);

        app(WorkspaceContext::class)->run($this->workspace, function () use ($sealed): void {
            $tallybird = Project::query()->where('slug', 'sample-tallybird')->firstOrFail();
            $report = fn (string $month): ?MonthlyReport => MonthlyReport::query()->where('project_id', $tallybird->id)->whereDate('month', $month)->first();
            $this->assertSame($sealed, $report('2026-11-01')?->sealed_at !== null);
            $this->assertNotNull($report('2026-10-01')?->sealed_at);
            $this->assertNull($report('2026-12-01'));
            // A sealed month is final for every provider, so its top lists are there.
            $ga4 = collect($report('2026-10-01')->payload['sources'])->firstWhere('kind', 'ga4');
            $this->assertNotSame([], collect($ga4['breakdowns'])->where('dimension', 'referrer')->all());
        });
    }

    public function test_the_command_adds_labelled_samples_and_only_rebuilds_a_dedicated_database(): void
    {
        $this->artisan('metribay:demo', ['--email' => 'owner@example.test', '--days' => 30])->expectsOutputToContain('paused')->assertSuccessful();
        $this->assertSame(7, app(WorkspaceContext::class)->run($this->workspace, fn () => Project::query()->where('slug', 'like', 'sample-%')->count()));

        $this->artisan('metribay:demo', ['--fresh' => true])->expectsOutputToContain('demo.sqlite')->assertFailed();
        $this->artisan('metribay:demo', ['--days' => 5])->assertFailed();
    }
}
