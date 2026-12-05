<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\UserPreferences;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class UserPreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_unset_preferences_use_their_defaults(): void
    {
        $user = User::factory()->create();

        $this->assertSame(['values' => ['theme' => 'system', 'numbers' => 'full', 'density' => 'comfortable', 'layout' => 'auto'], 'chosen' => []], UserPreferences::all($user));
        $this->assertSame([], UserPreferences::folded($user, 5));
        $this->assertSame('system', UserPreferences::get(null, 'theme'));
    }

    public function test_preferences_are_saved_on_the_account(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/preferences', ['theme' => 'dark', 'numbers' => 'compact'])->assertOk()->assertJson(['theme' => 'dark', 'numbers' => 'compact', 'density' => 'comfortable']);
        $this->postJson('/preferences', ['density' => 'compact', 'layout' => 'table'])->assertOk();

        $user->refresh();
        $this->assertSame(['theme' => 'dark', 'numbers' => 'compact', 'density' => 'compact', 'layout' => 'table'], $user->preferences);
        $this->assertSame(['theme', 'numbers', 'density', 'layout'], UserPreferences::all($user)['chosen']);
    }

    public function test_unknown_values_are_refused_and_change_nothing(): void
    {
        $user = User::factory()->create(['preferences' => ['theme' => 'light']]);

        $this->actingAs($user)->postJson('/preferences', ['theme' => 'neon'])->assertUnprocessable();
        $this->postJson('/preferences', [])->assertUnprocessable();
        $this->postJson('/preferences', ['layout' => ['cards']])->assertUnprocessable();
        $this->assertSame(['theme' => 'light'], $user->refresh()->preferences);
    }

    public function test_a_stored_value_that_is_no_longer_allowed_falls_back_to_the_default(): void
    {
        $user = User::factory()->create(['preferences' => ['theme' => 'sepia', 'layout' => 'cards']]);

        $this->assertSame('system', UserPreferences::get($user, 'theme'));
        $this->assertSame('cards', UserPreferences::get($user, 'layout'));
    }

    public function test_folded_groups_are_kept_per_project_in_group_order(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/preferences', ['folded' => ['project' => 7, 'groups' => ['search', 'revenue', 'search', 'Bad Key', 'seo']]])->assertOk();
        $this->postJson('/preferences', ['folded' => ['project' => 9, 'groups' => ['audience']]])->assertOk();
        $this->assertSame(['revenue', 'search', 'seo'], UserPreferences::folded($user->refresh(), 7));
        $this->assertSame(['audience'], UserPreferences::folded($user, 9));

        $this->postJson('/preferences', ['folded' => ['project' => 7, 'groups' => []]])->assertOk();
        $this->assertSame([], UserPreferences::folded($user->refresh(), 7));
        $this->assertSame(['folded' => ['9' => ['audience']]], $user->preferences);
    }

    public function test_guests_cannot_save_preferences(): void
    {
        $this->postJson('/preferences', ['theme' => 'dark'])->assertUnauthorized();
    }

    public function test_the_page_head_renders_the_account_theme_and_the_project_page_its_folded_groups(): void
    {
        $user = User::factory()->create(['preferences' => ['theme' => 'dark', 'density' => 'compact']]);
        $workspace = Workspace::create(['owner_id' => $user->id, 'name' => 'Prefs', 'slug' => 'prefs']);
        $project = app(WorkspaceContext::class)->run($workspace, fn () => Project::create(['name' => 'Example', 'slug' => 'example']));
        UserPreferences::setFolded($user, $project->id, ['search']);

        $this->actingAs($user)->get('/profile')->assertOk()
            ->assertSee('data-theme="dark"', false)->assertSee('data-density="compact"', false)
            ->assertSee('\\u0022chosen\\u0022:[\\u0022theme\\u0022,\\u0022density\\u0022]', false)
            ->assertSee('Saved to your account, so every device you sign in on uses them.');
        $this->get('/w/prefs/projects/'.$project->id)->assertOk()->assertSee('data-folded="[&quot;search&quot;]"', false);
    }

    public function test_the_demo_keeps_preferences_in_the_session(): void
    {
        config(['metribay.demo.enabled' => true]);
        $user = User::factory()->create(['email' => config('metribay.demo.email')]);

        $this->postJson('/preferences', ['layout' => 'table'])->assertOk()->assertJson(['layout' => 'table']);
        $this->assertNull($user->refresh()->preferences);
        $this->assertSame('table', session('metribay.preferences')['layout']);
    }
}
