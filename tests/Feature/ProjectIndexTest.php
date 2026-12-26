<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Metribay\Core\Connectors\CollectionResult;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Livewire\Dashboard;
use Metribay\Core\Models\DismissedSuggestion;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\MetricStore;
use Metribay\Core\Services\PersonalWorkspaceAccess;
use Metribay\Core\Services\ProjectIndex;
use Metribay\Core\Services\ProjectSuggestions;
use Metribay\Core\Services\UserPreferences;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class ProjectIndexTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Workspace $workspace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Index', 'slug' => 'index']);
    }

    private function scoped(callable $callback): mixed
    {
        return app(WorkspaceContext::class)->run($this->workspace, $callback);
    }

    private function source(Project $project, string $kind, string $label, string $metric, float $value = 150.0): Source
    {
        $now = CarbonImmutable::now('UTC');
        $source = Source::create(['project_id' => $project->id, 'kind' => $kind, 'label' => $label, 'config' => [], 'identity_hash' => hash('sha256', $project->id.$label), 'reporting_timezone' => 'UTC', 'last_success_at' => $now, 'latest_data_date' => $now->toDateString()]);
        app(MetricStore::class)->persist($source, new CollectionResult([['metric' => $metric, 'date' => $now->subDay()->toDateString(), 'value' => $value, 'is_partial' => false]]), $now);

        return $source;
    }

    /** @return array<string, Project> Four projects: the index opens on the table. */
    private function projects(): array
    {
        return $this->scoped(function (): array {
            $projects = [];
            foreach (['Alpha', 'Bravo', 'Charlie', 'Delta'] as $name) {
                $projects[$name] = $project = Project::create(['name' => $name, 'slug' => strtolower($name), 'domain' => strtolower($name).'.example.test']);
                $this->source($project, 'umami', $name.' site', 'visits');
                $this->source($project, 'gsc', $name.' search', 'clicks', 12.0);
            }

            return $projects;
        });
    }

    private function viewerOnly(): void
    {
        $this->app->instance(WorkspaceAccess::class, new class extends PersonalWorkspaceAccess
        {
            public function allows(Authenticatable $user, Workspace $workspace, string $ability): bool
            {
                return $ability !== 'edit' && parent::allows($user, $workspace, $ability);
            }
        });
    }

    public function test_the_layout_follows_the_number_of_projects_until_the_viewer_chooses(): void
    {
        $this->assertSame('cards', ProjectIndex::layout($this->owner, 3));
        $this->assertSame('table', ProjectIndex::layout($this->owner, 4));
        $this->projects();
        $this->actingAs($this->owner);

        Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id])->assertSee('class="overview-table', false)
            ->call('setLayout', 'cards')->assertSee('class="project-card', false)
            ->call('setLayout', 'sideways')->assertSee('class="project-card', false);
        $this->assertSame('cards', UserPreferences::get($this->owner->refresh(), 'layout'));
    }

    public function test_editors_order_projects_for_the_whole_workspace(): void
    {
        $projects = $this->projects();
        $this->actingAs($this->owner);
        $component = Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id]);

        // Arrows only work in Customise mode.
        $component->call('moveProject', $projects['Charlie']->id, -1)->assertSeeInOrder(['>Alpha<', '>Bravo<', '>Charlie<'], false);
        $component->call('customise')->assertSet('customising', true)->assertSee('Saved for everyone in this workspace. Only editors can change it.')
            ->call('moveProject', $projects['Charlie']->id, -1)->assertSeeInOrder(['>Alpha<', '>Charlie<', '>Bravo<', '>Delta<'], false)
            ->call('moveProject', $projects['Alpha']->id, -1)->assertSeeInOrder(['>Alpha<', '>Charlie<'], false);
        $this->assertSame([1, 3, 2, 4], $this->scoped(fn () => Project::query()->orderBy('name')->pluck('position')->all()));

        // A project added later comes last until someone moves it.
        $this->scoped(fn () => Project::create(['name' => 'Aardvark', 'slug' => 'aardvark']));
        $component->call('customise', false)->assertSeeInOrder(['>Alpha<', '>Charlie<', '>Bravo<', '>Delta<', '>Aardvark<'], false);
        $this->get('/w/index')->assertOk()->assertSeeInOrder(['>Alpha<', '>Charlie<', '>Bravo<', '>Delta<', '>Aardvark<'], false);
    }

    public function test_editors_choose_the_table_columns_and_card_metrics(): void
    {
        $projects = $this->projects();
        $this->actingAs($this->owner);
        $component = Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id])->call('customise')
            ->assertSeeInOrder(['Visits', 'Search clicks'])->assertSee('Remove Visits')
            ->call('editColumn', 'right', 'traffic')->assertSeeInOrder(['Search clicks', 'Visits']);
        $this->assertSame(['search', 'traffic'], $this->workspace->refresh()->overview_columns);
        $component->call('editColumn', 'remove', 'traffic')->assertSee('Add a column')
            ->call('editColumn', 'add', 'downloads')->call('editColumn', 'add', 'traffic');
        // Only columns a project reports can be added.
        $this->assertSame(['search', 'traffic'], $this->workspace->refresh()->overview_columns);

        $component->call('setLayout', 'cards')->call('editCard', $projects['Bravo']->id, 'remove', 'search')
            ->call('editCard', $projects['Bravo']->id, 'add', 'uptime');
        $this->assertSame(['traffic'], $projects['Bravo']->refresh()->display['cards']);
        $this->assertNull($projects['Alpha']->refresh()->display);

        $component->call('moveProject', $projects['Delta']->id, -1)->call('resetLayout');
        $this->assertNull($this->workspace->refresh()->overview_columns);
        $this->assertNull($projects['Bravo']->refresh()->display);
        $this->assertSame([null, null, null, null], $this->scoped(fn () => Project::query()->pluck('position')->all()));
    }

    public function test_revenue_is_a_column_and_a_card_metric_in_its_own_currency(): void
    {
        $now = CarbonImmutable::now('UTC');
        $this->scoped(function () use ($now): void {
            foreach (['Alpha' => 'EUR', 'Bravo' => 'USD'] as $name => $currency) {
                $project = Project::create(['name' => $name, 'slug' => strtolower($name), 'domain' => strtolower($name).'.example.test']);
                $source = Source::create(['project_id' => $project->id, 'kind' => 'paddle', 'label' => $name.' billing', 'config' => [], 'identity_hash' => hash('sha256', $name), 'reporting_timezone' => 'UTC', 'last_success_at' => $now, 'latest_data_date' => $now->toDateString()]);
                app(MetricStore::class)->persist($source, new CollectionResult([['metric' => 'paddle_revenue', 'date' => $now->subDay()->toDateString(), 'value' => 1250.0, 'is_partial' => false, 'context' => ['currency' => $currency]]]), $now);
            }
        });
        $this->actingAs($this->owner);

        // Two projects open on cards: each shows its revenue with its currency.
        $this->get('/w/index')->assertOk()->assertSee('Paddle net revenue')->assertSee('€1,250', false)->assertSee('$1,250', false);

        // The table offers revenue as a column; money in two currencies is never added up: the All projects row lists each.
        $component = Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id])->call('setLayout', 'table')->call('customise')
            ->assertSee('€1,250', false)->assertSee('$1,250', false)->assertSee('€1,250 · $1,250', false)->assertDontSee('2,500');
        $component->call('editColumn', 'remove', 'revenue')->call('editColumn', 'add', 'revenue');
        $this->assertSame(['revenue'], $this->workspace->refresh()->overview_columns);
    }

    public function test_revenue_in_one_currency_adds_up_and_a_project_with_two_currencies_lists_both(): void
    {
        $now = CarbonImmutable::now('UTC');
        $this->scoped(function () use ($now): void {
            foreach (['Alpha' => [['EUR', 1000.0]], 'Bravo' => [['EUR', 250.0]], 'Charlie' => [['EUR', 100.0], ['USD', 40.0]]] as $name => $sources) {
                $project = Project::create(['name' => $name, 'slug' => strtolower($name), 'domain' => strtolower($name).'.example.test']);
                foreach ($sources as $index => [$currency, $value]) {
                    $source = Source::create(['project_id' => $project->id, 'kind' => 'paddle', 'label' => $name.' billing '.$index, 'config' => [], 'identity_hash' => hash('sha256', $name.$index), 'reporting_timezone' => 'UTC', 'last_success_at' => $now, 'latest_data_date' => $now->toDateString()]);
                    app(MetricStore::class)->persist($source, new CollectionResult([['metric' => 'paddle_revenue', 'date' => $now->subDay()->toDateString(), 'value' => $value, 'is_partial' => false, 'context' => ['currency' => $currency]]]), $now);
                }
            }
        });
        $this->actingAs($this->owner);

        // Charlie has two currencies: both are listed, and the All projects row lists a total per currency.
        Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id])->call('setLayout', 'table')
            ->assertSee('€100 · $40', false)->assertSee('€1,350 · $40', false);
    }

    public function test_reset_keeps_the_unusual_day_floors(): void
    {
        $projects = $this->projects();
        $this->scoped(fn () => $projects['Alpha']->forceFill(['display' => ['floors' => ['visits' => 20], 'cards' => ['search']]])->save());
        $this->actingAs($this->owner);
        Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id])->call('customise')->call('resetLayout');

        $this->assertSame(['floors' => ['visits' => 20]], $projects['Alpha']->refresh()->display);
    }

    public function test_viewers_and_the_demo_cannot_customise(): void
    {
        $projects = $this->projects();
        $this->actingAs($this->owner);
        $this->viewerOnly();
        Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id])->assertDontSee('>Customise<', false)
            ->call('customise')->assertSet('customising', false)
            ->set('customising', true)->call('moveProject', $projects['Delta']->id, -1)->call('editColumn', 'remove', 'traffic')
            ->call('dismissSuggestion', $projects['Alpha']->id, 'uptime');
        $this->assertSame([null, null, null, null], $this->scoped(fn () => Project::query()->pluck('position')->all()));
        $this->assertNull($this->workspace->refresh()->overview_columns);
        $this->assertSame(0, $this->scoped(fn () => DismissedSuggestion::query()->count()));

        $this->app->forgetInstance(WorkspaceAccess::class);
        $this->app->bind(WorkspaceAccess::class, PersonalWorkspaceAccess::class);
        config(['metribay.demo.enabled' => true]);
        Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id])->assertDontSee('>Customise<', false)
            ->set('customising', true)->call('moveProject', $projects['Delta']->id, -1)
            ->call('setLayout', 'cards');
        $this->assertSame([null, null, null, null], $this->scoped(fn () => Project::query()->pluck('position')->all()));
        // The demo keeps the viewer's layout in the session, not on the shared sample account.
        $this->assertNull($this->owner->refresh()->preferences);
    }

    public function test_suggestions_follow_what_a_project_lacks_and_not_now_moves_to_the_next(): void
    {
        $this->assertSame(['first_source'], ProjectSuggestions::candidates('site.example.test', []));
        $this->assertSame(['search', 'uptime', 'speed', 'competitor'], ProjectSuggestions::candidates('site.example.test', ['umami']));
        $this->assertSame(['uptime', 'speed', 'competitor'], ProjectSuggestions::candidates('site.example.test', ['umami'], managedSearch: true));
        $this->assertSame(['releases'], ProjectSuggestions::candidates(null, ['github']));
        $this->assertSame([], ProjectSuggestions::candidates(null, ['github', 'github_releases']));

        $project = $this->scoped(function (): Project {
            $project = Project::create(['name' => 'Solo', 'slug' => 'solo', 'domain' => 'solo.example.test']);
            $this->source($project, 'umami', 'Site', 'visits');

            return $project;
        });
        $this->actingAs($this->owner);
        $component = Livewire::test(Dashboard::class, ['workspaceId' => $this->workspace->id])
            ->assertSee('See which searches bring people here')->assertSee('/sources/new?project='.$project->id.'#provider-group-search', false)
            ->call('dismissSuggestion', $project->id, 'search')
            ->assertDontSee('See which searches bring people here')->assertSee('Know when the site goes down')
            ->call('dismissSuggestion', $project->id, 'uptime')->call('dismissSuggestion', $project->id, 'speed')
            ->assertSee('/projects/'.$project->id.'/competitor', false)->call('dismissSuggestion', $project->id, 'competitor')
            ->assertDontSee('Not now');
        $this->assertSame(4, $this->scoped(fn () => DismissedSuggestion::query()->where('user_id', $this->owner->id)->count()));
        $component->call('dismissSuggestion', $project->id, 'invented');
        $this->assertSame(4, $this->scoped(fn () => DismissedSuggestion::query()->count()));

        // Viewers see the numbers without the next steps.
        $this->viewerOnly();
        $this->scoped(fn () => DismissedSuggestion::query()->delete());
        $this->get('/w/index')->assertOk()->assertSee('class="project-card', false)->assertDontSee('See which searches bring people here');
    }
}
