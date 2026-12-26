<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Metribay\Core\Connectors\ConnectorException;
use Metribay\Core\Connectors\SafeHttpClient;
use Metribay\Core\Connectors\SitemapTooLarge;
use Metribay\Core\Contracts\PageSpeedCredentials;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Jobs\CollectSource;
use Metribay\Core\Livewire\ProjectCharts;
use Metribay\Core\Models\DailyMetric;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\ProjectEvent;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\Collector;
use Metribay\Core\Services\PersonalWorkspaceAccess;
use Metribay\Core\Services\ProjectSuggestions;
use Metribay\Core\Services\ProviderCatalog;
use Metribay\Core\Services\WebsiteLookup;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class WebsiteStartTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-20T10:00:00Z'));
        $this->owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Start', 'slug' => 'start']);
        $this->app->instance(SafeHttpClient::class, new SafeHttpClient(fn () => ['93.184.216.34']));
        Http::preventStrayRequests();
    }

    public function test_a_website_address_creates_a_project_with_page_speed_and_its_sitemap(): void
    {
        Queue::fake();
        $this->managedPageSpeed();
        $this->web([
            'https://example.com/' => Http::response('', 301, ['Location' => 'https://www.example.com/en/']),
            'https://www.example.com/en/' => Http::response('<html></html>'),
            'https://www.example.com/robots.txt' => Http::response("User-agent: *\nSitemap: http://www.example.com/map.xml\n"),
            'https://www.example.com/map.xml' => Http::response($this->sitemap(['https://www.example.com/a'])),
        ]);
        $this->actingAs($this->owner)->get('/w/start/projects/new')->assertOk()->assertSee('Website address')->assertSee('page speed and the pages in your sitemap')->assertSee('Create project');

        $response = $this->post('/w/start/projects/start', ['website' => ' Example.com ']);

        $project = $this->scoped(fn () => Project::query()->sole());
        $response->assertRedirect('/w/start/projects/'.$project->id.'/competitor?started=1');
        $this->assertSame(['example.com', 'example.com'], [$project->name, $project->domain]);
        $sources = $this->scoped(fn () => Source::query()->orderBy('id')->get());
        // The host the site answers on: Google's field data belongs to that origin. The language folder is not part of it.
        $this->assertSame([['pagespeed', 'https://www.example.com/'], ['sitemap', 'https://www.example.com/map.xml']], $sources->map(fn (Source $source): array => [$source->kind, $source->config['url']])->all());
        Queue::assertPushed(CollectSource::class, 2);
        // Hundreds of existing pages would otherwise fill the first chart with events.
        $this->assertFalse(ProviderCatalog::importsEvents($sources->last()->config));
        $this->get('/w/start/projects/'.$project->id.'/competitor?started=1')->assertOk()->assertSee('https://www.example.com/map.xml')->assertSee('up to 40 weeks of history')->assertSee('Skip for now');
    }

    public function test_without_a_managed_key_or_a_sitemap_the_project_still_starts_and_says_so(): void
    {
        Queue::fake();
        $this->web(['https://example.com/' => Http::response('<html></html>')]);
        $this->actingAs($this->owner)->get('/w/start/projects/new')->assertOk()->assertDontSee('page speed and');

        $this->post('/w/start/projects/start', ['website' => 'https://example.com'])->assertSessionHasNoErrors();

        $project = $this->scoped(fn () => Project::query()->sole());
        $this->assertSame(0, $this->scoped(fn () => Source::query()->count()));
        Queue::assertNothingPushed();
        $this->get('/w/start/projects/'.$project->id.'/competitor?started=1')->assertOk()->assertSee('Metribay found no sitemap it can follow')->assertDontSee('40 weeks');
    }

    public function test_addresses_that_cannot_start_a_project_are_refused(): void
    {
        $this->web(['https://busy.example.com/' => fn () => throw new ConnectionException('timeout'), 'https://www.busy.example.com/' => fn () => throw new ConnectionException('timeout')]);
        $this->scoped(fn () => Project::create(['name' => 'Known site', 'slug' => 'known', 'domain' => 'known.example.com']));
        $this->actingAs($this->owner);
        foreach (['not a site', 'localhost', '127.0.0.1', 'https://user:secret@example.com', 'https://example.com:8443', 'server.internal'] as $address) {
            $this->post('/w/start/projects/start', ['website' => $address])->assertSessionHasErrors(['website' => 'Enter a website address such as example.com.']);
        }
        $this->post('/w/start/projects/start', ['website' => 'busy.example.com'])->assertSessionHasErrors(['website' => 'Metribay couldn’t open busy.example.com. Check the address, and that the website works over HTTPS.']);
        $this->post('/w/start/projects/start', ['website' => 'www.known.example.com/about'])->assertSessionHasErrors(['website' => 'This workspace already has a project for known.example.com: Known site.']);
        $this->assertSame(1, $this->scoped(fn () => Project::query()->count()));
    }

    public function test_the_lookup_stays_on_the_typed_domain_and_reads_unusual_addresses(): void
    {
        $this->web([
            'https://moved.example.com/' => Http::response('', 302, ['Location' => 'https://login.example.net/']),
            'https://login.example.net/' => Http::response('<html></html>'),
            'https://moved.example.com/sitemap_index.xml' => Http::response($this->index(['https://moved.example.com/pages.xml'])),
            'https://moved.example.com/pages.xml' => Http::response('', 503),
        ]);
        $result = $this->scoped(fn () => app(WebsiteLookup::class)->find('https://moved.example.com/'));
        $this->assertSame(['https://moved.example.com/', 'https://moved.example.com/sitemap_index.xml'], [$result->url, $result->sitemap]);

        $this->assertSame('https://xn--bcher-kva.example.com/katalog?x=1', WebsiteLookup::normalize('http://bücher.example.com/katalog?x=1#top'));
        $this->assertSame('example.com', WebsiteLookup::domain('https://www.example.com/a'));
        $this->expectException(ConnectorException::class);
        WebsiteLookup::normalize('ftp://example.com');
    }

    public function test_a_competitor_is_followed_apart_from_the_projects_own_numbers(): void
    {
        $catalog = ['https://rival.example.com/', 'https://rival.example.com/old'];
        $this->web([
            'https://rival.example.com/' => Http::response('<html></html>'),
            'https://rival.example.com/sitemap.xml' => function () use (&$catalog) {
                return Http::response($this->sitemap($catalog));
            },
        ]);
        Queue::fake();
        $project = $this->scoped(fn () => Project::create(['name' => 'Mine', 'slug' => 'mine', 'domain' => 'www.example.com']));
        $url = '/w/start/projects/'.$project->id.'/competitor';
        $this->actingAs($this->owner)->post($url, ['website' => 'example.com'])->assertSessionHasErrors(['website' => 'That’s this project’s own website. Enter a competitor’s.']);
        $this->post($url, ['website' => 'rival.example.com'])->assertSessionHasNoErrors()->assertRedirect('/w/start/projects/'.$project->id)
            ->assertSessionHas('status', 'Now following rival.example.com. The first import sets the starting point; pages they add after that are counted.');
        $this->post($url, ['website' => 'rival.example.com'])->assertSessionHasErrors(['website' => 'This project already follows rival.example.com.']);
        $this->get($url)->assertOk()->assertSee('Already following: rival.example.com');

        $source = $this->scoped(fn () => Source::query()->sole());
        $this->assertTrue($source->followsCompetitor());
        // The same address can't be added again as the project's own sitemap.
        $this->assertSame(ProviderCatalog::identityHash('sitemap', ['url' => 'https://rival.example.com/sitemap.xml'], 'UTC'), $source->identity_hash);
        $this->scoped(fn () => app(Collector::class)->run($source));
        $this->charts($project)->assertSee('Competitors')->assertSee('rival.example.com')->assertSee('No new pages yet.');
        $this->travel(1)->days();
        $catalog[] = 'https://rival.example.com/blog/launch';
        $this->scoped(fn () => app(Collector::class)->run($source->fresh()));

        $this->assertSame(['competitor_new_urls' => 1.0, 'competitor_urls' => 3.0], $this->scoped(fn () => DailyMetric::query()->whereDate('date', '2026-12-21')->orderBy('metric')->pluck('value', 'metric')->map(fn ($value): float => (float) $value)->all()));
        $this->assertSame(0, $this->scoped(fn () => DailyMetric::query()->whereIn('metric', ['new_urls', 'published_urls'])->count()));
        $this->assertSame(0, $this->scoped(fn () => ProjectEvent::query()->count()));
        $this->charts($project)->assertSee('href="https://rival.example.com/blog/launch"', false)->assertDontSee('href="https://rival.example.com/old"', false);

        // Settings name it and never offer to turn a competitor's pages into the project's events.
        $this->get('/w/start/projects/'.$project->id.'/settings')->assertOk()->assertSee('Sitemap · Competitor')->assertDontSee('Automatically convert these values into events');
        $this->patch('/w/start/sources/'.$source->id, ['version' => $this->scoped(fn () => $source->fresh()->version), 'label' => 'Rival', 'days' => 180, 'enabled' => 1, 'convert_to_events' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse(ProviderCatalog::importsEvents($this->scoped(fn () => $source->fresh())->config));
    }

    public function test_a_competitor_without_a_usable_sitemap_is_refused_with_the_reason(): void
    {
        $pages = fn (int $from): array => array_map(fn (int $n): string => 'https://large.example.com/'.$n, range($from, $from + 1100));
        $this->web([
            'https://none.example.com/' => Http::response('<html></html>'),
            'https://none.example.com/sitemap.xml' => Http::response($this->index(['https://none.example.com/nested.xml'])),
            'https://none.example.com/nested.xml' => Http::response($this->index(['https://none.example.com/pages.xml'])),
            'https://large.example.com/' => Http::response('<html></html>'),
            'https://large.example.com/sitemap.xml' => Http::response($this->index(['https://large.example.com/1.xml', 'https://large.example.com/2.xml'])),
            'https://large.example.com/1.xml' => Http::response($this->sitemap($pages(1))),
            'https://large.example.com/2.xml' => Http::response($this->sitemap($pages(2000))),
        ]);
        $project = $this->scoped(fn () => Project::create(['name' => 'Mine', 'slug' => 'mine', 'domain' => 'example.com']));
        $url = '/w/start/projects/'.$project->id.'/competitor';
        $this->actingAs($this->owner)->post($url, ['website' => 'none.example.com'])->assertSessionHasErrors(['website' => 'Metribay found no sitemap at none.example.com, so it can’t follow this website. Try another competitor.']);
        $this->post($url, ['website' => 'large.example.com'])->assertSessionHasErrors(['website' => SitemapTooLarge::MESSAGE]);
        $this->assertSame(0, $this->scoped(fn () => Source::query()->count()));
    }

    public function test_only_editors_can_start_or_follow_and_only_inside_their_workspace(): void
    {
        $project = $this->scoped(fn () => Project::create(['name' => 'Mine', 'slug' => 'mine', 'domain' => 'example.com']));
        $other = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Other', 'slug' => 'other']);
        $this->actingAs($this->owner)->get('/w/other/projects/'.$project->id.'/competitor')->assertNotFound();
        $this->post('/w/other/projects/'.$project->id.'/competitor', ['website' => 'rival.example.com'])->assertNotFound();
        $this->actingAs(User::factory()->create())->post('/w/start/projects/start', ['website' => 'example.com'])->assertNotFound();

        $this->app->instance(WorkspaceAccess::class, new class extends PersonalWorkspaceAccess
        {
            public function allows(Authenticatable $user, Workspace $workspace, string $ability): bool
            {
                return $ability !== 'edit' && parent::allows($user, $workspace, $ability);
            }
        });
        $this->actingAs($this->owner)->post('/w/start/projects/start', ['website' => 'example.org'])->assertForbidden();
        $this->get('/w/start/projects/'.$project->id.'/competitor')->assertForbidden();
        $this->post('/w/start/projects/'.$project->id.'/competitor', ['website' => 'rival.example.com'])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_the_suggestion_leads_to_the_competitor_page_until_one_is_followed(): void
    {
        $this->assertSame(['competitor'], ProjectSuggestions::candidates('example.com', ['umami', 'gsc', 'uptimerobot', 'pagespeed']));
        $this->assertSame([], ProjectSuggestions::candidates('example.com', ['umami', 'gsc', 'uptimerobot', 'pagespeed', 'sitemap'], competitor: true));
        $this->assertSame('metribay.projects.competitor', ProjectSuggestions::ALL['competitor']['route']);
    }

    /** @param  array<string, mixed>  $pages  Every other address is not found. */
    private function web(array $pages): void
    {
        Http::fake(function (Request $request) use ($pages) {
            $page = $pages[$request->url()] ?? Http::response('', 404);

            return $page instanceof \Closure ? $page() : $page;
        });
    }

    /** @param  list<string>  $urls */
    private function sitemap(array $urls): string
    {
        return '<?xml version="1.0"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.implode('', array_map(fn (string $url): string => '<url><loc>'.$url.'</loc></url>', $urls)).'</urlset>';
    }

    /** @param  list<string>  $urls */
    private function index(array $urls): string
    {
        return '<?xml version="1.0"?><sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.implode('', array_map(fn (string $url): string => '<sitemap><loc>'.$url.'</loc></sitemap>', $urls)).'</sitemapindex>';
    }

    private function managedPageSpeed(): void
    {
        $this->app->instance(PageSpeedCredentials::class, new class implements PageSpeedCredentials
        {
            public function managed(): bool
            {
                return true;
            }

            public function available(): bool
            {
                return true;
            }

            public function resolve(): array
            {
                return ['api_key' => 'fixture'];
            }
        });
    }

    private function charts(Project $project): mixed
    {
        $this->actingAs($this->owner);

        return Livewire::test(ProjectCharts::class, ['workspaceId' => $this->workspace->id, 'projectId' => $project->id]);
    }

    private function scoped(callable $callback): mixed
    {
        return app(WorkspaceContext::class)->run($this->workspace, $callback(...));
    }
}
