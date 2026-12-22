<?php

namespace Metribay\Core\Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Metribay\Core\Connectors\SafeHttpClient;
use Metribay\Core\Jobs\CollectSource;
use Metribay\Core\Models\Connection;
use Metribay\Core\Models\DailyMetric;
use Metribay\Core\Models\Project;
use Metribay\Core\Models\Source;
use Metribay\Core\Models\Workspace;
use Metribay\Core\Services\Collector;
use Metribay\Core\Services\WorkspaceContext;
use Tests\TestCase;

class StripeSourceTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'rk_live_synthetic';

    public function test_owner_connects_a_restricted_key_and_follows_one_currency(): void
    {
        $owner = User::factory()->create();
        $workspace = Workspace::create(['owner_id' => $owner->id, 'name' => 'Studio', 'slug' => 'studio']);
        $scope = app(WorkspaceContext::class);
        $project = $scope->run($workspace, fn () => Project::create(['name' => 'Shop', 'slug' => 'shop']));
        $this->travelTo(CarbonImmutable::parse('2026-11-04T12:00:00Z'));
        Queue::fake();
        Http::preventStrayRequests();
        $this->app->instance(SafeHttpClient::class, new SafeHttpClient(fn () => ['93.184.216.34']));

        $broad = true;
        $empty = true;
        $anchor = 'txn_first';
        $latest = 'txn_first';
        Http::fake(function (Request $request) use (&$broad, &$empty, &$anchor, &$latest) {
            $this->assertSame('GET', $request->method());
            $this->assertSame('api.stripe.com', parse_url($request->url(), PHP_URL_HOST));
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.self::KEY));
            $path = substr((string) parse_url($request->url(), PHP_URL_PATH), 4);
            $page = fn (array $rows) => Http::response(['data' => $rows, 'has_more' => false]);
            if (str_starts_with($path, 'balance_transactions/')) {
                return $path === 'balance_transactions/'.$anchor ? Http::response(['id' => $anchor]) : Http::response(['error' => ['code' => 'resource_missing']], 404);
            }

            return match ($path) {
                'balance' => Http::response(['available' => [['currency' => 'eur', 'amount' => 0], ['currency' => 'gbp', 'amount' => 0]], 'pending' => [['currency' => 'eur', 'amount' => 0]]]),
                'balance_transactions' => $page($empty || ($request['currency'] ?? 'eur') !== 'eur' || isset($request['created']['lt']) && ! isset($request['created']['gte']) ? [] : [
                    ['id' => $latest, 'created' => strtotime('2026-11-03T10:00:00Z'), 'currency' => 'eur', 'net' => 12550, 'reporting_category' => 'charge'],
                ]),
                'subscriptions' => $page(($request['status'] ?? 'active') !== 'active' ? [] : array_map(fn (string $currency): array => ['id' => 'sub_'.$currency, 'customer' => 'cus_secret', 'currency' => $currency, 'discounts' => [],
                    'items' => ['has_more' => false, 'data' => [['id' => 'si_1', 'quantity' => 2, 'discounts' => [], 'price' => ['currency' => $currency, 'billing_scheme' => 'per_unit', 'unit_amount' => 2900,
                        'recurring' => ['interval' => 'month', 'interval_count' => 1, 'usage_type' => 'licensed']]]]]], ['eur', 'usd'])),
                'customers', 'charges', 'payment_intents', 'invoices' => $broad ? $page([]) : Http::response(['error' => ['code' => 'more_permissions_required']], 403),
                default => $this->fail('Unexpected Stripe request: '.$path),
            };
        });

        $setup = '/w/studio/sources/setup';
        $this->actingAs($owner)->get('/w/studio/sources/new?project='.$project->id)->assertOk()->assertSeeInOrder(['Revenue', 'Paddle Billing', 'Stripe', 'PrestaShop']);
        $this->post($setup, ['action' => 'provider', 'kind' => 'stripe'])->assertSessionHasNoErrors();
        $this->get('/w/studio/sources/new')->assertOk()->assertSee('Create a restricted Stripe key');
        $this->post($setup, ['action' => 'account', 'values' => ['api_key' => self::KEY]])->assertSessionHasErrors('values.api_key');
        $this->assertDatabaseCount('connections', 0);
        $this->assertNull(session()->getOldInput('values'));

        $broad = false;
        $this->post($setup, ['action' => 'account', 'values' => ['api_key' => self::KEY]])->assertSessionHasNoErrors();
        $connection = $scope->run($workspace, fn () => Connection::query()->sole());
        $this->assertStringNotContainsString(self::KEY, $connection->getRawOriginal('encrypted_payload'));
        $this->get('/w/studio/sources/new')->assertOk()->assertSee('This Stripe account has no transactions yet.')->assertDontSee('Enter it manually');

        $empty = false;
        $this->post($setup, ['action' => 'discover'])->assertSessionHasNoErrors();
        $this->get('/w/studio/sources/new')->assertOk()->assertSee('Net revenue, MRR and subscribers in EUR')->assertSee('MRR and subscribers in USD. Payments are converted')->assertDontSee('in GBP')->assertDontSee(self::KEY);
        $this->post($setup, ['action' => 'resource', 'resource' => 0])->assertSessionHasNoErrors();
        $this->get('/w/studio/sources/new')->assertOk()->assertSee('Share this Stripe account');
        $this->post($setup, ['action' => 'finish', 'days' => 3])->assertSessionHasErrors('share_revenue');
        $this->post($setup, ['action' => 'finish', 'days' => 3, 'share_revenue' => '1'])->assertSessionHasNoErrors();
        $source = $scope->run($workspace, fn () => Source::query()->sole());
        $this->assertSame('txn_first:EUR', $source->config['stripe_account']);
        Queue::assertPushed(CollectSource::class, fn ($job) => $job->sourceId === $source->id);

        $scope->run($workspace, function () use ($source, &$anchor): void {
            $collector = app(Collector::class);
            $this->assertSame('success', $collector->run($source)->status);
            $this->assertSame('success', $collector->run($source)->status);
            $stored = fn (string $metric): array => DailyMetric::query()->where('metric', $metric)->orderBy('date')->pluck('value')->map(fn ($value): float => (float) $value)->all();
            $this->assertSame([125.5, 0.0], $stored('stripe_revenue'));
            $this->assertSame([58.0], $stored('stripe_mrr'));
            $this->assertSame([1.0], $stored('stripe_active_subscribers'));

            $anchor = 'txn_other_account';
            $this->assertSame('failed', $collector->run($source)->status);
            $this->assertSame(4, DailyMetric::query()->count());
            $anchor = 'txn_first';
        });
        $this->assertStringNotContainsString('cus_secret', (string) json_encode([$source->fresh(), DailyMetric::query()->withoutGlobalScopes()->get()]));

        $this->get('/w/studio/projects/'.$project->id)->assertOk()->assertSee('Stripe net revenue')->assertSee('€125.50')
            ->assertSee('MRR and subscribers start on the day you connected the account.')->assertDontSee('Whole Paddle account');
        $this->assertStringContainsString('stripe_revenue,2026-11-03,2026-11-03,125.5,no,EUR', $this->get('/w/studio/export/history')->assertOk()->streamedContent());

        // After newer payments the same account keeps its stored identity, so it is recognised as already added.
        $latest = 'txn_newer';
        $this->get('/w/studio/sources/new?project='.$project->id);
        $this->post($setup, ['action' => 'provider', 'kind' => 'stripe']);
        $this->post($setup, ['action' => 'account', 'connection_id' => $connection->id]);
        $this->get('/w/studio/sources/new')->assertOk()->assertSee('This data source is already in this project.');
        $this->post($setup, ['action' => 'resource', 'resource' => 0])->assertSessionHasErrors('resource');
        $this->assertDatabaseCount('sources', 1);
    }
}
