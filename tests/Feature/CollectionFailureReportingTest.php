<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Metribay\Core\Connectors\ConnectorException;
use Metribay\Core\Connectors\ProviderRequestLimit;
use Metribay\Core\Connectors\SafeHttpClient;
use Metribay\Core\Connectors\SearchConsoleUnverified;
use Metribay\Core\Contracts\ProviderRequests;
use Metribay\Core\Jobs\CollectionAttemptFailed;
use Metribay\Core\Jobs\CollectSource;
use Metribay\Core\Models\Connection;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\Collector;
use Metribay\Core\Services\ProviderCatalog;
use Metribay\Core\Services\WorkspaceContext;
use Mockery;
use Tests\TestCase;

class CollectionFailureReportingTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-10-25T10:00:00Z'));
        $owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $owner->id, 'name' => 'Failures', 'slug' => 'failures']);
        $this->app->instance(SafeHttpClient::class, new SafeHttpClient(fn () => ['93.184.216.34']));
        Http::preventStrayRequests();
    }

    private function scoped(callable $callback): mixed
    {
        return app(WorkspaceContext::class)->run($this->workspace, $callback(...));
    }

    private function wporg(string $slug = 'example'): Source
    {
        return $this->scoped(function () use ($slug) {
            $project = Project::query()->firstOrCreate(['slug' => 'example'], ['name' => 'Example']);

            return Source::create(['project_id' => $project->id, 'kind' => 'wporg', 'label' => 'Downloads '.$slug, 'config' => ['slug' => $slug, 'limit' => 180],
                'reporting_timezone' => 'UTC', 'identity_hash' => hash('sha256', $slug)])->fresh();
        });
    }

    private function github(): Source
    {
        return $this->scoped(function () {
            $connection = new Connection(['workspace_id' => app(WorkspaceContext::class)->id(), 'kind' => 'github', 'name' => 'GitHub account']);
            $connection->storeSecrets(['token' => 'synthetic-token']);
            $connection->save();
            $project = Project::create(['name' => 'Repo', 'slug' => 'repo']);
            $config = ['repository' => 'example/repo', 'days' => 180];

            return Source::create(['project_id' => $project->id, 'kind' => 'github', 'label' => 'GitHub · example/repo', 'connection_id' => $connection->id,
                'config' => $config, 'identity_hash' => ProviderCatalog::identityHash('github', $config, 'UTC'), 'reporting_timezone' => 'UTC'])->fresh();
        });
    }

    public function test_failed_runs_keep_the_bounded_connector_message_and_success_clears_it(): void
    {
        $source = $this->wporg();
        $failing = true;
        Http::fake(function ($request) use (&$failing) {
            if ($failing) {
                return Http::response([], 503);
            }

            return str_contains($request->url(), '/info/') ? Http::response(['slug' => 'example']) : Http::response(['2026-10-24' => 12, '2026-10-25' => 3]);
        });
        $run = $this->scoped(fn () => app(Collector::class)->run($source));
        $this->assertSame('ConnectorException', $run->error_code);
        $this->assertStringContainsString('returned HTTP 503', $run->error_detail);
        $this->assertSame($run->error_detail, $this->scoped(fn () => $source->fresh()->error_detail));

        $failing = false;
        $this->assertSame('success', $this->scoped(fn () => app(Collector::class)->run($source))->status);
        $this->assertNull($this->scoped(fn () => $source->fresh()->error_detail));
    }

    /** @return array{Source, callable(list<array<string, string>>, bool): void} A Search Console source, and a switch for the listed properties and a failing country list. */
    private function searchConsole(): array
    {
        $source = $this->scoped(function () {
            $connection = new Connection(['workspace_id' => app(WorkspaceContext::class)->id(), 'kind' => 'gsc', 'name' => 'Search account']);
            $connection->storeSecrets(['client_id' => 'fixture-id', 'client_secret' => 'fixture-secret', 'refresh_token' => 'fixture-refresh']);
            $connection->save();
            $project = Project::create(['name' => 'Search', 'slug' => 'search']);
            $config = ['site_url' => 'sc-domain:example.com', 'days' => 30];

            return Source::create(['project_id' => $project->id, 'kind' => 'gsc', 'label' => 'Search Console', 'connection_id' => $connection->id, 'config' => $config,
                'identity_hash' => ProviderCatalog::identityHash('gsc', $config, 'America/Los_Angeles'), 'reporting_timezone' => 'America/Los_Angeles'])->fresh();
        });
        $listed = [];
        $broken = false;
        Http::fake(function ($request) use (&$listed, &$broken) {
            return match (true) {
                str_contains($request->url(), '/token') => Http::response(['access_token' => 'fixture', 'expires_in' => 3600]),
                str_ends_with($request->url(), '/sites') => Http::response(['siteEntry' => $listed]),
                $broken && $request['dimensions'] === ['country'] => Http::response(['error' => ['message' => 'fixture-secret']], 500),
                $request['dimensions'] === ['date'] => Http::response(['rows' => [['keys' => ['2026-10-22'], 'impressions' => 40, 'clicks' => 4]]]),
                default => Http::response([]),
            };
        });

        return [$source, function (array $entries, bool $fails) use (&$listed, &$broken): void {
            [$listed, $broken] = [$entries, $fails];
        }];
    }

    public function test_a_successful_run_keeps_why_a_list_was_skipped(): void
    {
        [$source, $answer] = $this->searchConsole();
        $answer([['siteUrl' => 'sc-domain:example.com', 'permissionLevel' => 'siteOwner']], true);
        $run = $this->scoped(fn () => app(Collector::class)->run($source, true));
        $this->assertSame(['success', null], [$run->status, $run->error_code]);
        $this->assertStringStartsWith('country: ', $run->error_detail);
        $this->assertStringContainsString('HTTP 500', $run->error_detail);
        $this->assertStringNotContainsString('fixture-secret', $run->error_detail);
        $this->assertNull($this->scoped(fn () => $source->fresh()->error_detail));

        $answer([['siteUrl' => 'sc-domain:example.com', 'permissionLevel' => 'siteOwner']], false);
        $this->assertNull($this->scoped(fn () => app(Collector::class)->run($source->fresh(), true))->error_detail);
    }

    public function test_a_property_that_lost_its_verification_is_named_and_the_access_check_explains_it(): void
    {
        [$source, $answer] = $this->searchConsole();
        $answer([['siteUrl' => 'sc-domain:example.com', 'permissionLevel' => 'siteUnverifiedUser']], false);
        $run = $this->scoped(fn () => app(Collector::class)->run($source));
        $this->assertSame(['failed', 'SearchConsoleUnverified', SearchConsoleUnverified::MESSAGE], [$run->status, $run->error_code, $run->error_detail]);

        $this->actingAs(User::query()->findOrFail($this->workspace->owner_id))
            ->post(route('metribay.sources.check', ['workspace' => 'failures', 'source' => $source->id]))
            ->assertSessionHasErrors(['connection_id' => SearchConsoleUnverified::MESSAGE]);
    }

    public function test_other_exceptions_store_only_their_class(): void
    {
        $this->assertNull(Collector::errorDetail(new \RuntimeException('SQLSTATE fixture-secret')));
        $this->assertSame('Cloud provider request limit reached. Try again later. Scheduled imports will retry; your existing data is safe.', Collector::errorDetail(new ProviderRequestLimit));
        $long = Collector::errorDetail(new ConnectorException(str_repeat('x', 400)."\n"));
        $this->assertSame(255, mb_strlen($long));
    }

    public function test_retried_attempts_are_warnings_and_only_the_last_attempt_is_an_error(): void
    {
        $source = $this->wporg();
        Http::fake(fn () => Http::response([], 503));
        $job = new CollectSource($this->workspace->id, $source->id);
        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                dispatch_sync($job);
                $this->fail('A failed attempt must be retried.');
            } catch (CollectionAttemptFailed $error) {
                $this->assertSame(CollectionAttemptFailed::MESSAGE, $error->getMessage());
            }
        }
        try {
            dispatch_sync($job);
            $this->fail('The last attempt must fail the job.');
        } catch (\RuntimeException $error) {
            $this->assertNotInstanceOf(CollectionAttemptFailed::class, $error);
            $this->assertStringContainsString('safe error category', $error->getMessage());
        }
        $this->assertSame(4, DB::table('sync_runs')->where('status', 'failed')->count());

        // A new scheduled job starts its own count: earlier failures do not make its first attempt the last.
        $this->travel(4)->hours();
        $this->expectException(CollectionAttemptFailed::class);
        dispatch_sync(new CollectSource($this->workspace->id, $source->id));
    }

    public function test_a_retried_attempt_is_reported_as_a_warning(): void
    {
        Log::spy();
        app(ExceptionHandler::class)->report(new CollectionAttemptFailed);
        Log::shouldHaveReceived('warning')->once()->with(CollectionAttemptFailed::MESSAGE, Mockery::on(fn (array $context): bool => $context['exception'] instanceof CollectionAttemptFailed));
        Log::shouldNotHaveReceived('error');
    }

    public function test_request_limits_wait_for_the_next_scheduled_sync_without_an_error(): void
    {
        $source = $this->wporg();
        $this->app->instance(ProviderRequests::class, new class implements ProviderRequests
        {
            public function authorize(): void
            {
                throw new ProviderRequestLimit;
            }
        });
        Log::spy();
        dispatch_sync(new CollectSource($this->workspace->id, $source->id));
        $this->assertSame('ProviderRequestLimit', DB::table('sync_runs')->value('error_code'));
        Log::shouldHaveReceived('warning')->once()->with(CollectionAttemptFailed::REQUEST_LIMITED);
        Log::shouldNotHaveReceived('error');
    }

    public function test_github_rate_limits_and_graphql_error_types_are_recorded(): void
    {
        $source = $this->github();
        $reply = null;
        Http::fake(function () use (&$reply) {
            return $reply();
        });
        $code = function (callable $response) use (&$reply, $source): array {
            $reply = $response;
            $run = $this->scoped(fn () => app(Collector::class)->run($source));

            return [$run->error_code, $run->error_detail];
        };

        $this->assertSame('ProviderRequestLimit', $code(fn () => Http::response(['message' => 'secondary rate limit'], 403, ['Retry-After' => '60']))[0]);
        $this->assertSame('ProviderRequestLimit', $code(fn () => Http::response(['message' => 'limit'], 403, ['X-RateLimit-Remaining' => '0']))[0]);
        $this->assertSame('ProviderRequestLimit', $code(fn () => Http::response([], 429))[0]);
        $this->assertSame('ProviderRequestLimit', $code(fn () => Http::response(['errors' => [['type' => 'RATE_LIMITED', 'message' => 'API rate limit exceeded']]]))[0]);
        $this->assertSame(['ConnectorException', 'GitHub returned GraphQL errors or partial data (SERVICE_UNAVAILABLE). Check permissions and rate limits.'],
            $code(fn () => Http::response(['errors' => [['type' => 'SERVICE_UNAVAILABLE', 'message' => 'about example/repo'], ['type' => 'lower case', 'message' => 'x']]])));
        [$error, $detail] = $code(fn () => Http::response(['message' => 'Bad credentials'], 403));
        $this->assertSame('ConnectorException', $error);
        $this->assertStringContainsString('HTTP 403', $detail);
    }

    public function test_scheduled_syncs_spread_sources_over_the_window_and_single_syncs_start_at_once(): void
    {
        $sources = collect(range(1, 12))->map(fn (int $index): Source => $this->wporg('plugin-'.$index));
        Queue::fake();
        $this->artisan('metribay:sync', ['--workspace' => 'failures'])->assertSuccessful();
        $delays = [];
        Queue::assertPushed(CollectSource::class, function (CollectSource $job) use (&$delays): bool {
            $delays[$job->sourceId] = $job->delay;

            return true;
        });
        $this->assertCount(12, $delays);
        foreach ($delays as $delay) {
            $this->assertIsInt($delay);
            $this->assertGreaterThanOrEqual(0, $delay);
            $this->assertLessThan(900, $delay);
        }
        $this->assertGreaterThan(1, count(array_unique($delays)));

        // The offset is fixed per source, so each source keeps its four-hour rhythm.
        Queue::fake();
        $this->artisan('metribay:sync', ['--workspace' => 'failures'])->assertSuccessful();
        Queue::assertPushed(CollectSource::class, fn (CollectSource $job): bool => $job->delay === $delays[$job->sourceId]);

        Queue::fake();
        $this->artisan('metribay:sync', ['--workspace' => 'failures', '--source' => $sources[0]->id])->assertSuccessful();
        Queue::assertPushed(CollectSource::class, fn (CollectSource $job): bool => $job->delay === 0);

        config(['metribay.collection.spread_minutes' => 0]);
        Queue::fake();
        $this->artisan('metribay:sync', ['--workspace' => 'failures'])->assertSuccessful();
        Queue::assertPushed(CollectSource::class, 12);
        Queue::assertNotPushed(CollectSource::class, fn (CollectSource $job): bool => $job->delay !== 0);
    }
}
