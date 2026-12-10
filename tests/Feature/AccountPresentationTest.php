<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Metribay\Core\Contracts\WorkspaceAccess;
use Metribay\Core\Models\Workspace;
use Tests\TestCase;

class AccountPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_hosts_keep_account_and_preferences_by_default(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->get('/account')->assertRedirect('/profile');
        $this->get('/profile')->assertOk()->assertSee('Personal details')->assertSee('Profile and preferences')->assertSee('data-number-preference', false)->assertSee('data-density-preference', false)->assertSee('name="locale"', false);
        $this->get('/profile')->assertSee('Profile menu')->assertSee('Sign out')->assertDontSee('Change workspace')->assertDontSee('Workspaces');
    }

    public function test_hosts_can_hide_account_and_move_appearance_to_settings(): void
    {
        config(['metribay.account_enabled' => false]);
        $owner = User::factory()->create();
        Workspace::create(['owner_id' => $owner->id, 'name' => 'Local', 'slug' => 'local']);
        $this->actingAs($owner)->get('/profile')->assertNotFound();
        $this->get('/w/local')->assertOk()->assertDontSee('Profile menu')->assertDontSee('Profile and preferences')->assertDontSee('Sign out')->assertSee('aria-label="Main navigation"', false)->assertSee('href="'.url('/w/local/settings').'"', false);
        $this->get('/w/local/settings?tab=appearance')->assertOk()->assertSee('Color theme')->assertSee('data-number-preference', false)->assertSee('data-density-preference', false)->assertDontSee('Profile menu')->assertSee('data-theme-menu', false)->assertSee('Light and Dark stay fixed. System follows this device, so it can look the same as one of them.');
    }

    public function test_host_workspace_navigation_can_require_an_ability(): void
    {
        Route::middleware('web')->get('/w/{workspace}/host-page', fn () => 'ok')->name('test.host-page');
        Route::getRoutes()->refreshNameLookups();
        config(['metribay.navigation' => [['label' => 'Host page', 'route' => 'test.host-page', 'workspace' => true, 'ability' => 'manage_access']]]);
        $owner = User::factory()->create();
        Workspace::create(['owner_id' => $owner->id, 'name' => 'Local', 'slug' => 'local']);
        $standard = app(WorkspaceAccess::class);
        $access = fn (bool $allowed): WorkspaceAccess => new class($standard, $allowed) implements WorkspaceAccess
        {
            public function __construct(private readonly WorkspaceAccess $standard, private readonly bool $allowed) {}

            public function queryFor(Authenticatable $user): Builder
            {
                return $this->standard->queryFor($user);
            }

            public function allows(Authenticatable $user, Workspace $workspace, string $ability): bool
            {
                return $ability === 'manage_access' ? $this->allowed : $this->standard->allows($user, $workspace, $ability);
            }
        };

        $this->app->instance(WorkspaceAccess::class, $access(true));
        $this->actingAs($owner)->get('/w/local')->assertOk()->assertSee('href="'.url('/w/local/host-page').'"', false);
        $this->app->instance(WorkspaceAccess::class, $access(false));
        $this->get('/w/local')->assertOk()->assertDontSee('href="'.url('/w/local/host-page').'"', false)->assertSee('href="'.url('/w/local/settings').'"', false);
    }
}
