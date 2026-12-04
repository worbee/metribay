<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Metribay\Core\Http\Middleware\RequestReference;
use Monolog\Handler\TestHandler;
use RuntimeException;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_a_guest_gets_a_localized_missing_page_with_a_safe_back_link(): void
    {
        $response = $this->withHeader('Referer', 'https://other.example/path')->get('/no-such-page?lang=de');

        $response->assertNotFound()
            ->assertSee('Seite nicht gefunden')
            ->assertSee('href="/login"', false)
            ->assertDontSee('other.example')
            ->assertDontSee('error-reference')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_a_session_cookie_recovers_the_signed_in_home_action_on_an_unmatched_route(): void
    {
        config(['session.driver' => 'database', 'session.encrypt' => true]);
        $user = User::factory()->create(['locale' => 'en']);
        $this->withSession([auth()->guard()->getName() => $user->getAuthIdentifier()]);
        $cookie = session()->getId();
        session()->save();
        auth()->forgetGuards();

        $response = $this->withCookie(config('session.cookie'), $cookie)->get('/no-such-page');

        $response->assertNotFound()->assertSee('Go to dashboard')->assertSee('href="/"', false);
    }

    public function test_forbidden_and_expired_session_pages_give_recovery_actions(): void
    {
        Route::get('/error-example/{workspace}', fn () => abort(403, 'private reason'))->middleware('web');
        Route::post('/error-example', fn () => throw new TokenMismatchException)->middleware('web');
        Route::get('/workspace-choices', fn () => 'Example')->name('metribay.workspaces');
        $this->app['router']->getRoutes()->refreshNameLookups();
        $this->actingAs(User::factory()->create());

        $this->get('/error-example/example')->assertForbidden()
            ->assertSee('Access denied')->assertSee('Go to dashboard')->assertSee('Switch workspace')
            ->assertSee('href="/workspace-choices"', false)->assertDontSee('private reason');
        $this->from(url('/profile'))->post('/error-example')->assertStatus(419)
            ->assertSee('Session expired')->assertSee('Sign in again')->assertSee('href="'.url('/profile').'"', false);
    }

    public function test_rate_limit_page_preserves_the_retry_header_and_shows_the_wait(): void
    {
        Route::get('/limited-example', fn () => abort(429, headers: ['Retry-After' => '46']));
        Route::get('/unknown-limit-example', fn () => abort(429));

        $this->get('/limited-example')->assertTooManyRequests()->assertHeader('Retry-After', '46')
            ->assertSee('Too many requests')->assertSee('Try again in 46 seconds.');
        $this->get('/unknown-limit-example')->assertTooManyRequests()->assertSee('Wait a moment and try again.');
    }

    public function test_a_server_error_links_the_response_and_log_without_showing_private_details(): void
    {
        config(['app.debug' => false, 'metribay.support_email' => 'support@example.test']);
        $this->travelTo(CarbonImmutable::parse('2026-12-04T16:10:00Z'));
        $log = new TestHandler;
        logger()->getLogger()->pushHandler($log);
        Route::get('/broken-example/{token}', fn () => throw new RuntimeException('private exception message'));

        $response = $this->withHeader('X-Request-Id', 'untrusted-reference')->get('/broken-example/private-path-token?signature=private-query-token');

        $id = $response->headers->get('X-Request-Id');
        $this->assertIsString($id);
        $this->assertTrue(Str::isUlid($id));
        $response->assertInternalServerError()->assertSee('Something went wrong')->assertSee('Try again')->assertSee('Go home')
            ->assertSee('Error reference:')->assertSee($id)->assertSee('Report this problem')
            ->assertSee('mailto:support@example.test?subject=Metribay%20error%20'.$id, false)
            ->assertSee('UTC%20time%3A%202026-12-04T16%3A10%3A00', false)
            ->assertSee('%0D%0APath%3A%20%2Fbroken-example%2F%7Btoken%7D', false)
            ->assertDontSee('private exception message')->assertDontSee('private-query-token')->assertDontSee('private-path-token')
            ->assertDontSee('untrusted-reference')->assertDontSee('Core/Http/Responses/ErrorPage.php');
        $this->assertSame($id, $log->getRecords()[0]->extra['request_id']);
    }

    public function test_a_missing_request_reference_and_unconfigured_support_are_omitted(): void
    {
        config(['app.debug' => false, 'metribay.support_email' => null]);
        Route::get('/new-error', fn () => abort(500));

        $this->get('/new-error')->assertInternalServerError()->assertSee('Error reference:')->assertDontSee('mailto:');

        config(['metribay.support_email' => 'support@example.test,customer@example.test']);
        $this->get('/new-error')->assertInternalServerError()->assertDontSee('mailto:');

        $this->withoutMiddleware(RequestReference::class)->get('/new-error')
            ->assertInternalServerError()->assertSee('Something went wrong')->assertDontSee('Error reference:')
            ->assertHeaderMissing('X-Request-Id');
    }

    public function test_another_server_error_uses_the_same_layout_and_keeps_its_status(): void
    {
        Route::get('/gateway-example', fn () => abort(502, 'private upstream reason'));

        $response = $this->get('/gateway-example');

        $response->assertStatus(502)->assertSee('Something went wrong')->assertSee('Error reference:')
            ->assertDontSee('private upstream reason')->assertSee((string) $response->headers->get('X-Request-Id'));
    }

    public function test_maintenance_still_has_its_status_and_reference_before_the_web_group(): void
    {
        config(['app.maintenance.driver' => 'cache', 'app.maintenance.store' => 'array']);
        app()->maintenanceMode()->activate(['retry' => 60]);

        try {
            $response = $this->get('/login');
            $response->assertServiceUnavailable()->assertHeader('Retry-After', '60')
                ->assertSee('Temporarily unavailable')->assertSee('Try again')->assertSee('Error reference:');
            $response->assertSee((string) $response->headers->get('X-Request-Id'));
        } finally {
            app()->maintenanceMode()->deactivate();
        }
    }

    public function test_api_errors_keep_their_json_payload_and_get_a_reference_header(): void
    {
        config(['app.debug' => false]);
        $first = $this->get('/api/unknown-example')
            ->assertNotFound()->assertExactJson(['message' => 'The route api/unknown-example could not be found.']);
        $second = $this->getJson('/unknown-example')
            ->assertNotFound()->assertExactJson(['message' => 'The route unknown-example could not be found.']);

        $this->assertTrue(Str::isUlid((string) $first->headers->get('X-Request-Id')));
        $this->assertTrue(Str::isUlid((string) $second->headers->get('X-Request-Id')));
        $this->assertNotSame($first->headers->get('X-Request-Id'), $second->headers->get('X-Request-Id'));
    }
}
