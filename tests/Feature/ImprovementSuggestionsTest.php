<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Metribay\Core\Connectors\SafeHttpClient;
use Metribay\Core\Contracts\ConnectionCredentials;
use Metribay\Core\Jobs\ScanImprovements;
use Metribay\Core\Models\Connection;
use Metribay\Core\Models\ImprovementScan;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\SearchQuery;
use Metribay\Core\Models\SitemapUrl;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\ImprovementSuggestions;
use Metribay\Core\Services\LinkMatch;
use Metribay\Core\Services\LinkPage;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class ImprovementSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $workspace;

    private User $owner;

    private Project $project;

    private Source $gsc;

    private Source $sitemap;

    private bool $linked = false;

    private bool $unavailable = false;

    private bool $ambiguous = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 31));
        $this->owner = User::factory()->create();
        $this->workspace = Workspace::create(['owner_id' => $this->owner->id, 'name' => 'Links', 'slug' => 'links']);
        app(WorkspaceContext::class)->run($this->workspace, function (): void {
            $this->project = Project::create(['name' => 'Links', 'slug' => 'links', 'domain' => 'example.com']);
            $connection = new Connection(['workspace_id' => $this->workspace->id, 'kind' => 'gsc', 'name' => 'Google']);
            $connection->storeSecrets(['client_id' => 'fixture', 'client_secret' => 'fixture', 'refresh_token' => 'fixture']);
            $connection->save();
            $this->gsc = Source::create(['project_id' => $this->project->id, 'connection_id' => $connection->id, 'kind' => 'gsc', 'label' => 'Google', 'identity_hash' => hash('sha256', 'gsc'), 'config' => ['site_url' => 'sc-domain:example.com']]);
            $this->sitemap = Source::create(['project_id' => $this->project->id, 'kind' => 'sitemap', 'label' => 'Sitemap', 'identity_hash' => hash('sha256', 'sitemap'), 'config' => ['url' => 'https://example.com/sitemap.xml'], 'sitemap_baselined_at' => now()]);
            foreach (['guide', 'reporting', 'private', 'already', 'other-language'] as $path) {
                $url = 'https://example.com/'.$path;
                SitemapUrl::create(['source_id' => $this->sitemap->id, 'url' => $url, 'url_hash' => hash('sha256', $url), 'first_seen_at' => now(), 'last_seen_at' => now(), 'is_baseline' => true]);
            }
            foreach ([['client reporting', 0, 27, 8.7], ['another query', 10, 50, 1]] as [$query, $clicks, $impressions, $position]) {
                SearchQuery::create(['source_id' => $this->gsc->id, 'days' => 90, 'query' => $query, 'clicks' => $clicks, 'impressions' => $impressions, 'position' => $position, 'start_date' => '2026-10-01', 'end_date' => '2026-12-29', 'collected_at' => now()]);
            }
        });
        $this->app->instance(SafeHttpClient::class, new SafeHttpClient(fn () => ['93.184.216.34']));
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            if ($request->url() === 'https://oauth2.googleapis.com/token') {
                return Http::response(['access_token' => 'fixture', 'expires_in' => 3600]);
            }
            if (str_contains($request->url(), '/searchAnalytics/query')) {
                $this->assertSame(['page'], $request['dimensions']);
                $this->assertSame('final', $request['dataState']);
                $this->assertSame('client reporting', $request['dimensionFilterGroups'][0]['filters'][0]['expression']);

                $rows = [['keys' => ['https://example.com/reporting'], 'clicks' => 0, 'impressions' => 27, 'position' => $this->linked ? 2 : 8.7]];
                if ($this->ambiguous) {
                    $rows[] = ['keys' => ['https://example.com/guide'], 'clicks' => 0, 'impressions' => 26, 'position' => 10];
                }

                return Http::response(['rows' => $rows]);
            }
            $this->assertNull($request->header('Authorization')[0] ?? null);
            if ($request->url() === 'https://example.com/robots.txt') {
                return Http::response("User-agent: *\nDisallow: /private\n");
            }
            if ($this->unavailable) {
                return Http::response('', 503);
            }
            $body = match ($request->url()) {
                'https://example.com/reporting' => '<article><p>Reporting</p></article>',
                'https://example.com/guide' => '<article><p>Intro</p><p>Try '.($this->linked ? '<a href="/reporting">Client reporting</a>' : 'Client reporting').' for your agency.</p></article>',
                'https://example.com/already' => '<article><p>Intro</p><p>Client reporting is helpful.</p><p><a href="/reporting">Read more</a></p></article>',
                'https://example.com/other-language' => '<html lang="de"><article><p>Intro</p><p>Client reporting.</p></article></html>',
                default => throw new \RuntimeException('Unexpected fixture request'),
            };
            if (! str_contains($body, '<html')) {
                $body = '<html lang="en">'.$body.'</html>';
            }

            return Http::response($body, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        });
    }

    public function test_scan_suggests_actual_existing_anchor_and_verifies_on_next_scan(): void
    {
        Queue::fake();
        $url = '/w/links/projects/'.$this->project->id.'/suggestions';
        $this->actingAs($this->owner)->get($url)->assertOk()->assertSee('client reporting')->assertSee('Scan for links');
        $this->post($url.'/scan')->assertRedirect($url);
        $this->post($url.'/scan')->assertRedirect($url);
        Queue::assertPushed(ScanImprovements::class, 1);
        $this->runScan();
        $scan = $this->scan();
        $this->assertSame('complete', $scan->status);
        $this->assertSame(4, $scan->pages_checked);
        $this->assertCount(1, $scan->results);
        $result = $scan->results[0];
        $this->assertSame('Client reporting', $result['anchor']);
        $this->assertSame('https://example.com/reporting', $result['target']);
        $this->assertSame(8.7, $result['baseline']['position']);
        $this->get($url)->assertOk()->assertSee('Add a contextual link')->assertSee('Client reporting');
        $this->travel(2)->days();
        $this->linked = true;
        $this->post($url.'/scan')->assertRedirect($url);
        $this->runScan();
        $result = $this->scan()->results[0];
        $this->assertSame('verified', $result['status']);
        $this->assertSame(8.7, $result['baseline']['position']);
        $this->assertEquals(2, $result['latest']['position']);
        $this->get($url)->assertOk()->assertSee('Link verified');
    }

    public function test_dismissal_and_workspace_isolation(): void
    {
        Queue::fake();
        $url = '/w/links/projects/'.$this->project->id.'/suggestions';
        $this->actingAs($this->owner)->post($url.'/scan')->assertRedirect($url);
        $this->runScan();
        $key = $this->scan()->results[0]['key'];
        $other = User::factory()->create();
        $this->actingAs($other)->get($url)->assertNotFound();
        $this->post($url.'/dismiss', ['key' => $key])->assertNotFound();
        $this->actingAs($this->owner)->post($url.'/dismiss', ['key' => $key])->assertRedirect($url);
        $this->assertSame('dismissed', $this->scan()->results[0]['status']);
        $this->travel(2)->days();
        $this->post($url.'/scan')->assertRedirect();
        $this->runScan();
        $this->assertSame('dismissed', $this->scan()->results[0]['status']);
        $this->get($url)->assertOk()->assertDontSee('Add a contextual link');
        app(WorkspaceContext::class)->run($this->workspace, fn () => $this->gsc->delete());
        $this->assertNull(app(WorkspaceContext::class)->run($this->workspace, fn () => ImprovementScan::query()->first()));
    }

    public function test_ambiguous_targets_are_not_suggested_and_do_not_trigger_page_reads(): void
    {
        Queue::fake();
        $this->ambiguous = true;
        $this->actingAs($this->owner)->post('/w/links/projects/'.$this->project->id.'/suggestions/scan')->assertRedirect();
        $this->runScan();
        $scan = $this->scan();
        $this->assertSame('complete', $scan->status);
        $this->assertSame([], $scan->results);
        $this->assertSame(0, $scan->pages_checked);
        Http::assertSentCount(2);
    }

    public function test_failed_reads_keep_previous_evidence_without_verifying_the_link(): void
    {
        Queue::fake();
        $url = '/w/links/projects/'.$this->project->id.'/suggestions';
        $this->actingAs($this->owner)->post($url.'/scan')->assertRedirect();
        $this->runScan();
        $before = $this->scan()->results;
        $this->travel(2)->days();
        $this->unavailable = true;
        $this->post($url.'/scan')->assertRedirect();
        $this->runScan();
        $this->assertSame('failed', $this->scan()->status);
        $this->assertSame($before, $this->scan()->results);
        $this->get($url)->assertOk()->assertSee('Not checked in the latest scan.');
    }

    public function test_parser_rejects_noncanonical_noindex_and_ignores_intro_and_navigation(): void
    {
        $url = 'https://example.com/guide';
        $this->assertNull(LinkPage::parse($url, '<meta name="robots" content="noindex"><article><p>Test</p></article>'));
        $this->assertNull(LinkPage::parse($url, '<link rel="canonical" href="/elsewhere"><article><p>Test</p></article>'));
        $page = LinkPage::parse($url, '<html lang="de"><main><nav><a href="/reporting">Reporting</a></nav><p>First</p><p>Ein Kunden­reporting.</p><p><a href="/other">Existing</a></p></main></html>');
        $this->assertSame(['Ein Kunden­reporting.'], $page['paragraphs']);
        $this->assertSame(['https://example.com/other'], $page['links']);
        $this->assertFalse(LinkPage::ownUrl('https://example.com.evil.test/path', 'example.com'));
        $this->assertFalse(LinkPage::ownUrl('https://example.com/path?private=1', 'example.com'));
        $this->assertFalse(LinkPage::allowed('https://example.com/private/file', ['/private*']));
    }

    public function test_robots_rules_respect_decoded_and_normalized_paths(): void
    {
        $this->assertFalse(LinkPage::allowed('https://example.com/%70rivate/report', ['/private*']));
        $this->assertFalse(LinkPage::allowed('https://example.com/guide/../private/report', ['/private*']));
        $this->assertFalse(LinkPage::allowed('https://example.com/caf%C3%A9', ['/café$']));
        $this->assertTrue(LinkPage::allowed('https://example.com/private-guide', ['/private$']));
        $this->assertTrue(LinkPage::allowed('https://example.com/guide', ['/private*']));
    }

    public function test_parser_honors_same_site_base_and_uses_main_content(): void
    {
        $url = 'https://example.com/guide/';
        $page = LinkPage::parse($url, '<html lang="en"><head><base href="/"><link rel="alternate canonical" href="guide/"></head><body><aside><article><p>Unrelated</p><p>Ignore this</p></article></aside><main><article><p>Intro</p><p>Client reporting is helpful.</p><p><a href="reporting">Existing link</a></p></article></main></body></html>');
        $this->assertSame(['Client reporting is helpful.'], $page['paragraphs']);
        $this->assertSame(['https://example.com/reporting'], $page['links']);
        $this->assertNull(LinkPage::parse($url, '<base href="https://other.example.com/"><main><p>Intro</p><p>Client reporting.</p></main>'));
        $this->assertNull(LinkPage::parse($url, '<meta name="robots" content="none"><main><p>Intro</p><p>Client reporting.</p></main>'));
    }

    public function test_scan_resolves_managed_credentials_in_the_workspace(): void
    {
        $connection = app(WorkspaceContext::class)->run($this->workspace, fn () => $this->gsc->connection);
        $connection->storeSecrets(['managed_app' => 'google', 'refresh_token' => 'fixture']);
        app(WorkspaceContext::class)->run($this->workspace, fn () => $connection->save());
        $resolver = $this->createMock(ConnectionCredentials::class);
        $resolver->expects($this->once())->method('resolve')->with($this->callback(fn (Connection $c): bool => $c->is($connection) && app(WorkspaceContext::class)->id() === $this->workspace->id))->willReturn(['client_id' => 'fixture', 'client_secret' => 'runtime-only', 'refresh_token' => 'fixture']);
        $this->app->instance(ConnectionCredentials::class, $resolver);
        Queue::fake();
        $this->actingAs($this->owner)->post('/w/links/projects/'.$this->project->id.'/suggestions/scan')->assertRedirect();
        $this->runScan();
        $this->assertSame('complete', $this->scan()->status);
        $this->assertStringNotContainsString('runtime-only', json_encode($this->scan()->results, JSON_THROW_ON_ERROR));
    }

    public function test_variants_keep_the_visible_words_and_exact_matches_win(): void
    {
        $find = fn (array $text) => LinkMatch::find($text, 'client reporting', '', 'en');
        $this->assertSame(['anchor' => 'Reporting for clients'], $find(['Reporting for clients is easy.']));
        $this->assertSame(['anchor' => 'Berichte für Kunden'], LinkMatch::find(['Berichte für Kunden'], 'Kundenberichte', 'Berichte für Kunden', 'de'));
        $this->assertSame(['anchor' => 'Client-reporting'], $find(['Try Client-reporting.']));
        $this->assertSame(['anchor' => 'Client reporting'], $find(['Reporting for clients', 'Client reporting']));
        $this->assertNull($find(['subclient reporting', 'client unrelated reporting', 'only reporting']));
    }

    public function test_drafts_need_shared_evidence_and_never_use_a_raw_query_as_copy(): void
    {
        $page = ['paragraphs' => ['Schedule client updates and automate reporting.'], 'language' => 'en', 'links' => []];
        $target = ['heading' => 'Client reporting', 'paragraphs' => [], 'links' => [], 'language' => 'en'];
        $query = ['query' => 'client reporting tools', 'page' => 'https://example.com/report', 'position' => 5, 'impressions' => 50];
        $find = fn (array $source) => ImprovementSuggestions::recommend(['https://example.com/guide' => $source, $query['page'] => $target], [$query], [], 'test');
        $result = $find($page);
        $this->assertSame('Client reporting', $result[0]['anchor']);
        $this->assertSame($page['paragraphs'][0], $result[0]['context']);
        $this->assertSame([], $find(['language' => 'de'] + $page));
        $this->assertSame([], $find(['links' => [$query['page']]] + $page));
        $this->assertSame([], $find(['paragraphs' => ['A client portal.']] + $page));
    }

    private function scan(): ImprovementScan
    {
        return app(WorkspaceContext::class)->run($this->workspace, fn () => ImprovementScan::query()->sole());
    }

    private function runScan(): void
    {
        $scan = $this->scan();
        (new ScanImprovements($this->workspace->id, $this->project->id, $scan->generation))->handle(app(WorkspaceContext::class), app(ImprovementSuggestions::class));
    }
}
