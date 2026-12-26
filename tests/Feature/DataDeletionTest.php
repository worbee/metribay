<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Metribay\Core\Connectors\SafeHttpClient;
use Metribay\Core\Models\Connection;
use Metribay\Core\Models\HiddenChart;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\ProjectEvent;
use Metribay\Core\Models\ProjectGroup;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\Collector;
use Metribay\Core\Services\DataDeletion;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class DataDeletionTest extends TestCase
{
    use RefreshDatabase;

    private const HISTORY_TABLES = ['daily_metrics', 'period_metrics', 'sitemap_urls', 'search_queries', 'search_query_months', 'sync_runs', 'project_events', 'hidden_charts', 'monthly_reports', 'breakdown_months'];

    private User $owner;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Studio', 'slug' => 'studio']);
    }

    private function scoped(Workspace $workspace, callable $callback): mixed
    {
        return app(WorkspaceContext::class)->run($workspace, $callback(...));
    }

    private function connection(Workspace $workspace): Connection
    {
        return $this->scoped($workspace, function () {
            $connection = new Connection(['kind' => 'umami', 'name' => 'Team Umami']);
            $connection->workspace_id = app(WorkspaceContext::class)->id();
            $connection->storeSecrets(['base_url' => 'https://analytics.example.com', 'username' => 'fixture', 'password' => 'fixture-secret']);
            $connection->save();

            return $connection;
        });
    }

    /** A project with one data source and a row in every history table. */
    private function projectWithHistory(Workspace $workspace, Connection $connection, string $name, string $hash): Project
    {
        return $this->scoped($workspace, function () use ($workspace, $connection, $name, $hash): Project {
            $project = Project::create(['name' => $name, 'slug' => strtolower($name), 'domain' => strtolower($name).'.example']);
            $source = Source::create(['project_id' => $project->id, 'kind' => 'umami', 'label' => 'Website', 'connection_id' => $connection->id, 'identity_hash' => str_repeat($hash, 64), 'config' => ['website_id' => '11111111-1111-4111-8111-111111111111', 'days' => 30]]);
            $row = ['workspace_id' => $workspace->id, 'source_id' => $source->id];
            DB::table('daily_metrics')->insert($row + ['metric' => 'visitors', 'date' => '2026-10-01', 'value' => 42, 'collected_at' => now()]);
            DB::table('daily_metrics')->insert($row + ['metric' => 'visitors', 'date' => '2026-10-02', 'value' => 12.5, 'is_partial' => true, 'collected_at' => now()]);
            DB::table('period_metrics')->insert($row + ['metric' => 'unique_visitors', 'start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'value' => 900, 'collected_at' => now()]);
            DB::table('search_queries')->insert($row + ['days' => 28, 'start_date' => '2026-10-01', 'end_date' => '2026-10-28', 'query' => 'fixture', 'clicks' => 3, 'impressions' => 40, 'collected_at' => now()]);
            $month = DB::table('search_query_months')->insertGetId($row + ['month' => '2026-09-01', 'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'query_count' => 1, 'collected_at' => now()]);
            DB::table('search_query_month_rows')->insert(['search_query_month_id' => $month, 'query' => 'fixture', 'clicks' => 3, 'impressions' => 40]);
            DB::table('sitemap_urls')->insert($row + ['url_hash' => hash('sha256', 'https://example.com/page'), 'url' => 'https://example.com/page', 'first_seen_at' => now(), 'last_seen_at' => now(), 'is_baseline' => true]);
            DB::table('sync_runs')->insert($row + ['started_at' => now(), 'status' => 'success']);
            $breakdown = DB::table('breakdown_months')->insertGetId($row + ['dimension' => 'referrer', 'month' => '2026-09-01', 'start_date' => '2026-09-01', 'end_date' => '2026-09-30', 'item_count' => 1, 'collected_at' => now()]);
            DB::table('breakdown_month_rows')->insert(['breakdown_month_id' => $breakdown, 'item' => 'example.test', 'visits' => 4]);
            DB::table('monthly_reports')->insert(['workspace_id' => $workspace->id, 'project_id' => $project->id, 'month' => '2026-09-01', 'payload' => '{}', 'has_data' => false, 'created_at' => now(), 'updated_at' => now()]);
            ProjectEvent::create(['project_id' => $project->id, 'date' => '2026-10-02', 'title' => 'Launch']);
            HiddenChart::create(['project_id' => $project->id, 'source_id' => $source->id, 'metric_key' => 'visitors']);

            return $project;
        });
    }

    private function rows(string $table, Workspace $workspace): int
    {
        return DB::table($table)->where('workspace_id', $workspace->id)->count();
    }

    public function test_owner_deletes_a_project_with_all_of_its_history(): void
    {
        $connection = $this->connection($this->workspace);
        $shop = $this->projectWithHistory($this->workspace, $connection, 'Shop', 'a');
        $blog = $this->projectWithHistory($this->workspace, $connection, 'Blog', 'b');

        $this->actingAs($this->owner)->delete('/w/studio/projects/'.$shop->id)
            ->assertRedirect('/w/studio/settings?tab=projects')->assertSessionHas('status', 'Project Shop deleted.');

        $this->assertDatabaseMissing('projects', ['id' => $shop->id]);
        $this->assertSame(1, DB::table('sources')->where('workspace_id', $this->workspace->id)->count());
        $this->assertSame(['blog'], DB::table('projects')->pluck('slug')->all());
        foreach (self::HISTORY_TABLES as $table) {
            $this->assertSame($table === 'daily_metrics' ? 2 : 1, $this->rows($table, $this->workspace), $table);
        }
        $this->assertSame(1, DB::table('search_query_month_rows')->count());
        $this->assertSame(1, DB::table('breakdown_month_rows')->count());
        $this->assertDatabaseHas('connections', ['id' => $connection->id]);
        $this->assertDatabaseHas('projects', ['id' => $blog->id]);
    }

    public function test_only_the_workspace_owner_can_delete_a_project(): void
    {
        $project = $this->projectWithHistory($this->workspace, $this->connection($this->workspace), 'Shop', 'a');
        $stranger = User::factory()->create();

        $status = $this->actingAs($stranger)->delete('/w/studio/projects/'.$project->id)->status();

        $this->assertContains($status, [403, 404]);
        $this->assertDatabaseHas('projects', ['id' => $project->id]);
        $this->assertSame(2, $this->rows('daily_metrics', $this->workspace));
    }

    public function test_project_settings_warn_that_deleting_removes_all_history(): void
    {
        $project = $this->scoped($this->workspace, fn () => Project::create(['name' => 'Shop', 'slug' => 'shop']));

        $this->actingAs($this->owner)->get('/w/studio/projects/'.$project->id.'/settings')->assertOk()
            ->assertSee('Delete project')
            ->assertSee('This cannot be undone, and some history, such as uptime and page speed tests, cannot be collected again.')
            ->assertSee('data-confirm="Delete Shop and all of its historic data? This cannot be undone."', false)
            ->assertSee('action="'.route('metribay.projects.destroy', ['workspace' => 'studio', 'project' => $project->id]).'"', false);
    }

    public function test_workspace_erase_removes_every_project_account_and_group_but_keeps_the_workspace(): void
    {
        $other = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Client', 'slug' => 'client']);
        $this->projectWithHistory($this->workspace, $this->connection($this->workspace), 'Shop', 'a');
        $this->scoped($this->workspace, fn () => ProjectGroup::create(['name' => 'Legacy']));
        $this->projectWithHistory($other, $this->connection($other), 'Kept', 'c');

        $result = app(DataDeletion::class)->workspace($this->workspace);

        $this->assertSame(['projects' => 1, 'connections' => 1], $result);
        $this->assertDatabaseHas('workspaces', ['id' => $this->workspace->id]);
        foreach ([...self::HISTORY_TABLES, 'projects', 'sources', 'connections', 'project_groups'] as $table) {
            $this->assertSame(0, $this->rows($table, $this->workspace), $table);
        }
        $this->assertSame(1, DB::table('search_query_month_rows')->count());
        $this->assertSame(1, DB::table('breakdown_month_rows')->count());
        $this->assertSame(2, $this->rows('daily_metrics', $other));
        $this->assertSame(1, $this->rows('connections', $other));
    }

    /** @param array<string, mixed> $state */
    private function failedSource(Project $project, array $state = []): Source
    {
        return $this->scoped($this->workspace, function () use ($project, $state): Source {
            $source = Source::create(['project_id' => $project->id, 'kind' => 'feed', 'label' => 'Blog feed', 'identity_hash' => str_repeat('e', 64), 'config' => ['url' => 'https://example.com/feed.xml']]);
            $source->forceFill($state + ['last_error_at' => now(), 'consecutive_failures' => 1, 'error_code' => 'ConnectorException'])->save();
            DB::table('sync_runs')->insert(['workspace_id' => $this->workspace->id, 'source_id' => $source->id, 'started_at' => now(), 'status' => 'failed']);

            return $source;
        });
    }

    public function test_a_data_source_that_never_imported_can_be_deleted(): void
    {
        $connection = $this->connection($this->workspace);
        $project = $this->projectWithHistory($this->workspace, $connection, 'Shop', 'a');
        $failed = $this->failedSource($project);
        $settings = '/w/studio/projects/'.$project->id.'/settings';
        // The project's other data source has history, so only the failed one offers it.
        $page = (string) $this->actingAs($this->owner)->get($settings)->assertOk()->getContent();
        $this->assertSame(1, substr_count($page, 'Delete data source'));

        $this->delete('/w/studio/sources/'.$failed->id)->assertRedirect($settings)->assertSessionHas('status', 'Data source Blog feed deleted.');

        $this->assertDatabaseMissing('sources', ['id' => $failed->id]);
        $this->assertDatabaseMissing('sync_runs', ['source_id' => $failed->id]);
        $this->assertSame(1, $this->rows('sources', $this->workspace));
        $this->assertSame(2, $this->rows('daily_metrics', $this->workspace));
        $this->assertDatabaseHas('connections', ['id' => $connection->id]);
    }

    public function test_a_data_source_with_history_is_kept(): void
    {
        $project = $this->projectWithHistory($this->workspace, $this->connection($this->workspace), 'Shop', 'a');
        $imported = $this->failedSource($project, ['last_success_at' => now()->subDay()]);
        // Never collected, but its history came from elsewhere, such as a moved project.
        $restored = $this->scoped($this->workspace, fn (): Source => Source::query()->where('kind', 'umami')->sole());
        $this->assertNull($restored->last_success_at);

        foreach ([$imported, $restored] as $source) {
            $this->actingAs($this->owner)->delete('/w/studio/sources/'.$source->id)->assertSessionHasErrors('source');
            $this->assertDatabaseHas('sources', ['id' => $source->id]);
        }
        $this->assertSame(2, $this->rows('daily_metrics', $this->workspace));
    }

    public function test_only_people_who_can_edit_the_workspace_delete_a_data_source(): void
    {
        $project = $this->projectWithHistory($this->workspace, $this->connection($this->workspace), 'Shop', 'a');
        $failed = $this->failedSource($project);
        $stranger = User::factory()->create();
        Workspace::create(['owner_id' => $stranger->id, 'name' => 'Other', 'slug' => 'other']);

        $this->assertContains($this->actingAs($stranger)->delete('/w/studio/sources/'.$failed->id)->status(), [403, 404]);
        $this->delete('/w/other/sources/'.$failed->id)->assertNotFound();
        $this->assertDatabaseHas('sources', ['id' => $failed->id]);
    }

    public function test_a_data_source_deleted_during_its_import_ends_the_import_quietly(): void
    {
        $project = $this->projectWithHistory($this->workspace, $this->connection($this->workspace), 'Shop', 'a');
        $source = $this->failedSource($project);
        $this->app->instance(SafeHttpClient::class, new SafeHttpClient(fn () => ['93.184.216.34']));
        Http::fake(function () use ($source) {
            app(DataDeletion::class)->emptySource($this->workspace, $source->id);

            return Http::response([], 503);
        });

        $run = $this->scoped($this->workspace, fn () => app(Collector::class)->run($source));

        $this->assertSame('cancelled', $run->status);
        $this->assertDatabaseMissing('sync_runs', ['source_id' => $source->id]);
    }

    public function test_metric_history_exports_as_csv_for_the_current_workspace_only(): void
    {
        $connection = $this->connection($this->workspace);
        $project = $this->projectWithHistory($this->workspace, $connection, 'Shop', 'a');
        $this->scoped($this->workspace, fn () => $project->forceFill(['name' => '=Shop'])->save());
        $other = Workspace::create(['owner_id' => User::factory()->create()->id, 'name' => 'Client', 'slug' => 'client']);
        $this->projectWithHistory($other, $this->connection($other), 'Secret', 'c');

        $response = $this->actingAs($this->owner)->get('/w/studio/export/history')->assertOk();

        $this->assertStringContainsString('attachment; filename=metribay-history-studio-', (string) $response->headers->get('Content-Disposition'));
        $this->assertSame([
            'project,domain,data_source,provider,metric,start_date,end_date,value,partial,currency',
            "'=Shop,shop.example,Website,umami,visitors,2026-10-01,2026-10-01,42,no,",
            "'=Shop,shop.example,Website,umami,visitors,2026-10-02,2026-10-02,12.5,yes,",
            "'=Shop,shop.example,Website,umami,unique_visitors,2026-10-01,2026-10-31,900,no,",
        ], explode("\n", trim($response->streamedContent())));
    }

    public function test_workspace_settings_offer_the_history_export(): void
    {
        $this->actingAs($this->owner)->get('/w/studio/settings?tab=data')->assertOk()
            ->assertSee('Export metric history')->assertSee(route('metribay.settings.export-history', 'studio'), false);
    }
}
