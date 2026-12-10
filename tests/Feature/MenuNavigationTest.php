<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\ProviderCatalog;
use Metribay\Core\Support\Docs;
use Tests\TestCase;

class MenuNavigationTest extends TestCase
{
    use RefreshDatabase;

    private string $viewPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->viewPath = sys_get_temp_dir().'/metribay-menu-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->viewPath);
        View::addNamespace('menutest', $this->viewPath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->viewPath);
        parent::tearDown();
    }

    private function withWorkspaces(): void
    {
        Route::middleware('web')->get('/workspaces-list', fn () => 'ok')->name('metribay.workspaces');
        Route::getRoutes()->refreshNameLookups();
    }

    private function member(): User
    {
        $owner = User::factory()->create();
        Workspace::create(['owner_id' => $owner->id, 'name' => 'Acme Team', 'slug' => 'acme']);

        return $owner;
    }

    public function test_a_single_workspace_host_keeps_the_workspace_name_out_of_the_menu(): void
    {
        $this->actingAs($this->member())->get('/w/acme')->assertOk()
            ->assertSee('workspace-menu', false)->assertSee('>Menu<', false)->assertSee('Projects and sources')
            ->assertDontSee('Acme Team')->assertDontSee('You own this workspace');
    }

    public function test_workspace_menu_shows_name_role_and_core_items_with_descriptions(): void
    {
        $this->withWorkspaces();
        $this->actingAs($this->member())->get('/w/acme')->assertOk()
            ->assertSee('workspace-menu', false)->assertSee('Acme Team')->assertSee('You own this workspace')
            ->assertSee('All projects at a glance')->assertSee('Projects and sources')->assertSee('Add projects, connect data')
            ->assertSee('href="'.url('/w/acme/settings').'"', false)->assertDontSee('You’re a member');
    }

    public function test_workspace_menu_says_member_without_manage_access(): void
    {
        $this->withWorkspaces();
        $this->app->instance(WorkspaceAccess::class, new class(app(WorkspaceAccess::class)) implements WorkspaceAccess
        {
            public function __construct(private readonly WorkspaceAccess $standard) {}

            public function queryFor(Authenticatable $user): Builder
            {
                return $this->standard->queryFor($user);
            }

            public function allows(Authenticatable $user, Workspace $workspace, string $ability): bool
            {
                return $ability === 'manage_access' ? false : $this->standard->allows($user, $workspace, $ability);
            }
        });
        $this->actingAs($this->member())->get('/w/acme')->assertOk()->assertSee('You’re a member')->assertDontSee('You own this workspace');
    }

    public function test_host_workspace_items_show_description_and_status_view(): void
    {
        File::put($this->viewPath.'/status.blade.php', '<b>Status for {{ $navigationWorkspace->slug }}</b>');
        Route::middleware('web')->get('/w/{workspace}/host-page', fn () => 'ok')->name('test.host-page');
        Route::middleware('web')->get('/host-personal', fn () => 'ok')->name('test.host-personal');
        Route::middleware('web')->get('/host-news', fn () => 'ok')->name('test.host-news');
        Route::getRoutes()->refreshNameLookups();
        config(['metribay.navigation' => [
            ['label' => 'Host page', 'route' => 'test.host-page', 'workspace' => true, 'icon' => 'eye', 'description' => 'Host description', 'status_view' => 'menutest::status'],
            ['label' => 'Host billing', 'route' => 'test.host-personal', 'workspace' => false, 'icon' => 'receipt', 'description' => 'Personal description'],
            ['label' => 'Host news', 'route' => 'test.host-news', 'section' => 'help', 'icon' => 'megaphone'],
        ]]);
        $response = $this->actingAs($this->member())->get('/w/acme')->assertOk();
        $response->assertSee('Host page')->assertSee('Host description')->assertSee('<span class="menu-item-status"><b>Status for acme</b></span>', false);
        $response->assertSee('Host billing')->assertSee('Personal description');
        $response->assertSee('Host news');
        $html = $response->getContent();
        $this->assertSame(2, substr_count($html, 'href="'.url('/host-news').'"'), 'help items appear in the help button and the account menu');
        $this->assertSame(1, substr_count($html, 'href="'.url('/host-personal').'"'));
        $this->assertSame(1, substr_count($html, 'href="'.url('/w/acme/host-page').'"'));
    }

    public function test_account_menu_is_only_about_the_person(): void
    {
        $this->actingAs($this->member())->get('/w/acme')->assertOk()
            ->assertSee('Profile menu')->assertSee('Profile and preferences')->assertSee('Name, language and look')->assertSee('Sign out')
            ->assertDontSee('Profile &amp; preferences', false)->assertDontSee('>Workspaces<', false);
        config(['metribay.profile_description' => 'Name, language, look, emails']);
        $this->get('/w/acme')->assertSee('Name, language, look, emails');
    }

    public function test_help_button_and_menu_with_and_without_a_docs_page_and_support(): void
    {
        $user = $this->member();
        $this->actingAs($user)->get('/w/acme')->assertOk()
            ->assertSee('aria-label="Help"', false)->assertSee('Docs for this page')->assertSee('All docs')
            ->assertSee('href="https://metribay.com/docs/overview/"', false)->assertSee('href="https://metribay.com/docs/"', false)
            ->assertSee('target="_blank"', false)->assertDontSee('Contact support');

        config(['metribay.support_email' => 'help@example.test']);
        $this->get('/w/acme')->assertSee('href="mailto:help@example.test"', false)->assertSee('Contact support');

        config(['metribay.docs_pages' => []]);
        $this->get('/w/acme')->assertOk()->assertDontSee('Docs for this page')->assertSee('All docs');
    }

    public function test_docs_urls_and_current_page_lookup(): void
    {
        $this->assertSame('https://metribay.com/docs/', Docs::url());
        $this->assertSame('https://metribay.com/docs/profile/', Docs::url('profile', 'en'));
        $this->assertSame('https://metribay.com/de/docs/profile/', Docs::url('profile', 'de'));
        $this->assertSame('https://metribay.com/docs/profile/', Docs::url('/profile/', 'xx'));
        config(['metribay.marketing_url' => 'https://docs.example.test/']);
        $this->assertSame('https://docs.example.test/fr/docs/', Docs::url(null, 'fr'));
        app()->setLocale('de');
        $this->assertSame('https://docs.example.test/de/docs/events/', Docs::url('events'));

        $this->assertSame('overview', Docs::pageFor('metribay.dashboard'));
        $this->assertSame('data-sources', Docs::pageFor('metribay.sources.create'));
        $this->assertSame('events', Docs::pageFor('metribay.events.index'));
        $this->assertSame('monthly-report', Docs::pageFor('metribay.projects.report'));
        $this->assertNull(Docs::pageFor('metribay.charts.hide'));
        $this->assertNull(Docs::pageFor(null));
        config(['metribay.docs_pages' => ['host.announcements*' => null, 'host.*' => 'host', 'metribay.*' => 'catch-all']]);
        $this->assertNull(Docs::pageFor('host.announcements.index'));
        $this->assertSame('host', Docs::pageFor('host.team'));
        $this->assertSame('catch-all', Docs::pageFor('metribay.dashboard'));
    }

    public function test_provider_docs_urls_keep_their_shape(): void
    {
        $this->assertSame('https://metribay.com/docs/integrations/google-analytics/', ProviderCatalog::docsUrl('ga4', 'en'));
        $this->assertSame('https://metribay.com/de/docs/integrations/umami/', ProviderCatalog::docsUrl('umami', 'de'));
        $this->assertNull(ProviderCatalog::docsUrl('unknown'));
    }

    public function test_profile_page_lists_sections_and_renders_host_sections(): void
    {
        File::put($this->viewPath.'/emails.blade.php', '<section class="settings-section"><h2>Email block for {{ $user->email }}</h2></section>');
        File::put($this->viewPath.'/reports.blade.php', '<section class="settings-section"><h2>Reports block</h2></section>');
        config(['metribay.profile_sections' => [
            ['id' => 'emails', 'view' => 'menutest::emails', 'label' => 'Email preferences'],
            ['id' => 'monthly-reports', 'view' => 'menutest::reports'],
        ]]);
        $user = $this->member();
        $response = $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee('Profile and preferences')
            ->assertSee('href="#details"', false)->assertSee('href="#language"', false)->assertSee('href="#appearance"', false)
            ->assertSee('href="#emails"', false)->assertSee('>Email preferences<', false)
            ->assertSee('href="#monthly-reports"', false)->assertSee('>Monthly Reports<', false)
            ->assertSee('<div id="emails" class="profile-anchor">', false)->assertSee('Email block for '.$user->email)->assertSee('Reports block');
        $html = $response->getContent();
        $this->assertGreaterThan(strpos($html, 'id="appearance"'), strpos($html, 'id="emails"'), 'host sections follow Core sections');
        $this->assertGreaterThan(strpos($html, 'id="emails"'), strpos($html, 'id="monthly-reports"'));
    }

    public function test_every_core_menu_icon_exists(): void
    {
        foreach (['users', 'plug', 'book', 'books', 'help', 'megaphone', 'receipt', 'mail', 'eye', 'overview', 'layers'] as $name) {
            $svg = view('metribay::partials/icon', ['name' => $name])->render();
            $this->assertStringNotContainsString('<circle cx="12" cy="12" r="8"/>', $svg, $name.' falls back to the default icon');
        }
    }

    public function test_without_accounts_the_workspace_and_help_menus_still_work(): void
    {
        config(['metribay.account_enabled' => false]);
        $this->withWorkspaces();
        $this->actingAs($this->member())->get('/w/acme')->assertOk()
            ->assertSee('Acme Team')->assertSee('workspace-menu', false)->assertSee('aria-label="Help"', false)->assertSee('All docs')
            ->assertDontSee('Profile menu')->assertDontSee('Profile and preferences')->assertDontSee('Sign out')->assertDontSee('class="user-avatar"', false);
    }
}
