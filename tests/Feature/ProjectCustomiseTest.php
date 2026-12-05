<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Metribay\Core\Connectors\CollectionResult;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Livewire\ProjectCharts;
use Metribay\Core\Models\HiddenChart;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\ProjectLayoutItem;
use Metribay\Core\Models\ProjectView;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\DataDeletion;
use Metribay\Core\Services\MetricStore;
use Metribay\Core\Services\PersonalWorkspaceAccess;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class ProjectCustomiseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Workspace $workspace;

    private Project $project;

    /** @var array<string, Source> */
    private array $sources = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Arrange', 'slug' => 'arrange']);
        $this->project = $this->scoped(function (): Project {
            $project = Project::create(['name' => 'Site', 'slug' => 'site', 'domain' => 'site.example.test']);
            $this->sources['google'] = $this->source($project, 'gsc', 'Google', ['clicks' => 30.0, 'impressions' => 900.0]);
            $this->sources['bing'] = $this->source($project, 'bing', 'Bing', ['clicks' => 4.0, 'impressions' => 80.0]);
            $this->sources['repo'] = $this->source($project, 'github', 'Repository', ['commits' => 3.0, 'prs_merged' => 1.0]);

            return $project;
        });
    }

    private function scoped(callable $callback): mixed
    {
        return app(WorkspaceContext::class)->run($this->workspace, $callback);
    }

    /** @param array<string, float> $daily */
    private function source(Project $project, string $kind, string $label, array $daily): Source
    {
        $now = CarbonImmutable::now('UTC');
        $source = Source::create(['project_id' => $project->id, 'kind' => $kind, 'label' => $label, 'config' => [], 'identity_hash' => hash('sha256', $project->id.$label), 'reporting_timezone' => 'UTC', 'last_success_at' => $now, 'latest_data_date' => $now->toDateString()]);
        $rows = [];
        foreach ($daily as $metric => $value) {
            foreach ([1, 2, 3] as $ago) {
                $rows[] = ['metric' => $metric, 'date' => $now->subDays($ago)->toDateString(), 'value' => $value, 'is_partial' => false];
            }
        }
        app(MetricStore::class)->persist($source, new CollectionResult($rows), $now);

        return $source;
    }

    private function page(): Testable
    {
        $this->actingAs($this->owner);

        return Livewire::test(ProjectCharts::class, ['workspaceId' => $this->workspace->id, 'projectId' => $this->project->id, 'days' => 7]);
    }

    /** @return list<string> group keys in page order */
    private function groupKeys(string $html): array
    {
        preg_match_all('/data-group-key="([a-z_]+)"/', $html, $matches);

        return $matches[1];
    }

    public function test_search_clicks_from_two_engines_are_one_chart_with_pills(): void
    {
        $html = $this->actingAs($this->owner)->get('/w/arrange/projects/'.$this->project->id.'?days=7')->assertOk()
            ->assertSee('data-variant-card="chart-'.$this->sources['google']->id.'-clicks"', false)
            ->assertSeeInOrder(['data-variant="all"', '>All<', '>Google Search Console<', '>Bing Webmaster Tools<'], false)
            ->getContent();
        // One chart heading for clicks, not one per engine.
        $this->assertSame(1, preg_match_all('/id="chart-\d+-clicks-label"/', $html));
        $this->assertStringContainsString('data-metric-number="102"', $html);
    }

    public function test_editors_arrange_groups_and_charts_for_everyone(): void
    {
        $page = $this->page()->assertSee('>Customise<', false)->assertDontSee('Reset to suggested');
        $this->assertSame(['search', 'development'], $this->groupKeys($page->html()));

        // Nothing changes outside Customise mode.
        $page->call('moveGroup', 'development', -1);
        $this->assertSame(0, $this->scoped(fn () => ProjectLayoutItem::query()->count()));

        $page->call('customise')->assertSee('Reset to suggested')->assertSee('Move Search down')
            ->call('moveGroup', 'development', -1);
        $this->assertSame(['development', 'search'], $this->groupKeys($page->html()));

        $page->call('moveChart', 'search', 'impressions', -1)->call('sizeChart', 'commits', 'n')->call('sizeChart', 'commits', 'x');
        $layout = $this->scoped(fn () => ProjectLayoutItem::query()->get()->mapWithKeys(fn ($item) => [$item->kind.':'.$item->key => [$item->position, $item->size]])->all());
        $this->assertSame(['group:development' => [1, null], 'group:search' => [2, null], 'chart:impressions' => [1, null], 'chart:clicks' => [2, null], 'chart:commits' => [null, 'n']], $layout);
        // N is the number on its own: the commits card has no chart.
        $this->assertSame(1, preg_match('/<section class="metric metric-n[^"]*"[^>]*aria-labelledby="chart-\d+-commits-label".*?<\/section>/s', $page->html(), $commits));
        $this->assertStringNotContainsString('data-metric-chart', $commits[0]);

        // Hide takes the whole chart away; "+ Name" brings it back with every source, also one hidden before.
        $this->scoped(fn () => HiddenChart::create(['project_id' => $this->project->id, 'source_id' => $this->sources['bing']->id, 'metric_key' => 'clicks']));
        $page->call('hideChart', 'clicks')->assertSee('+ Clicks')->assertDontSee('-clicks-label"', false);
        $page->call('showChart', 'clicks')->assertDontSee('+ Clicks');
        $this->assertSame(0, $this->scoped(fn () => HiddenChart::query()->count()));
        $this->assertFalse($this->scoped(fn () => ProjectLayoutItem::query()->where('key', 'clicks')->value('hidden')));

        $page->call('resetLayout');
        $this->assertSame(0, $this->scoped(fn () => ProjectLayoutItem::query()->count()));
        $this->assertSame(['search', 'development'], $this->groupKeys($page->html()));
    }

    public function test_a_group_with_every_chart_hidden_stays_in_customise_mode_only(): void
    {
        $page = $this->page()->call('customise')->call('hideChart', 'commits')->call('hideChart', 'prs_merged')->call('hideChart', 'loc_changed')->call('hideChart', 'open_issues');
        $this->assertContains('development', $this->groupKeys($page->html()));
        $page->assertSee('+ Commits');
        $page->call('customise', false);
        $this->assertNotContains('development', $this->groupKeys($page->html()));
    }

    public function test_viewers_and_the_demo_cannot_customise(): void
    {
        $this->app->instance(WorkspaceAccess::class, new class extends PersonalWorkspaceAccess
        {
            public function allows(Authenticatable $user, Workspace $workspace, string $ability): bool
            {
                return $ability !== 'edit' && parent::allows($user, $workspace, $ability);
            }
        });
        $this->page()->assertDontSee('>Customise<', false)->call('customise')->assertSet('customising', false)
            ->set('customising', true)->call('hideChart', 'clicks')->call('moveGroup', 'development', -1);
        $this->assertSame(0, $this->scoped(fn () => ProjectLayoutItem::query()->count()));
        $this->put('/w/arrange/projects/'.$this->project->id.'/views', ['views' => []])->assertForbidden();

        $this->app->forgetInstance(WorkspaceAccess::class);
        $this->app->bind(WorkspaceAccess::class, PersonalWorkspaceAccess::class);
        config(['metribay.demo.enabled' => true]);
        $this->page()->assertDontSee('>Customise<', false)->set('customising', true)->call('hideChart', 'clicks');
        $this->assertSame(0, $this->scoped(fn () => ProjectLayoutItem::query()->count()));
    }

    public function test_saved_views_are_shared_and_browser_views_are_kept_once(): void
    {
        $url = '/w/arrange/projects/'.$this->project->id.'/views';
        $this->actingAs($this->owner)->putJson($url, ['views' => [
            ['id' => 'aaaaaaaa', 'name' => 'Launch', 'groups' => ['search']],
            ['id' => 'bbbbbbbb', 'name' => " Code\u{7}", 'groups' => ['development']],
            ['id' => 'cccccccc', 'name' => 'Launch', 'groups' => ['development']],
        ]])->assertOk()->assertExactJson(['views' => [['id' => 'aaaaaaaa', 'name' => 'Launch', 'groups' => ['search']], ['id' => 'bbbbbbbb', 'name' => 'Code', 'groups' => ['development']]]]);
        $this->putJson($url, ['views' => [['id' => 'BAD', 'name' => 'x', 'groups' => ['search']]]])->assertUnprocessable();
        $this->putJson($url, ['views' => [['id' => 'eeeeeeee', 'name' => 'x', 'groups' => ['nope']]]])->assertUnprocessable();

        // The first editor's browser views were kept above; a later editor adds only names the project lacks.
        $this->postJson($url.'/keep', ['views' => [['id' => 'dddddddd', 'name' => 'Launch', 'groups' => ['development']], ['id' => 'aaaaaaaa', 'name' => 'Search only', 'groups' => ['search']]]])
            ->assertOk()->assertJsonPath('views.2.name', 'Search only')->assertJsonCount(3, 'views');
        $this->assertSame(['search'], $this->scoped(fn () => ProjectView::query()->where('name', 'Launch')->value('groups')));
        $this->assertNotSame('aaaaaaaa', $this->scoped(fn () => ProjectView::query()->where('name', 'Search only')->value('view_key')));

        $this->get('/w/arrange/projects/'.$this->project->id)->assertOk()->assertSee('data-views-url=', false)
            ->assertSee(e(json_encode(['id' => 'aaaaaaaa', 'name' => 'Launch', 'groups' => ['search']])), false);

        // Deleting the project takes its layout and views with it.
        $this->scoped(fn () => ProjectLayoutItem::create(['project_id' => $this->project->id, 'kind' => 'group', 'key' => 'search', 'position' => 1]));
        app(DataDeletion::class)->project($this->workspace, $this->project->id);
        $this->assertDatabaseCount('project_views', 0);
        $this->assertDatabaseCount('project_layouts', 0);
    }
}
