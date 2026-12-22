<?php

declare(strict_types=1);

namespace Metribay\Core\Tests\Connectors;

use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Metribay\Core\Connectors\CollectionResult;
use Metribay\Core\Connectors\ConnectorException;
use Metribay\Core\Connectors\RequestLimited;
use Metribay\Core\Connectors\SourceConfiguration;
use Metribay\Core\Connectors\StripeConnector;
use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__.'/FixtureTestCase.php';

/** Response shapes follow Stripe API 2026-12-16.endive; every value is synthetic. "Now" is 2026-10-25T10:00:00Z. */
final class StripeConnectorTest extends FixtureTestCase
{
    private const CREDENTIALS = ['api_key' => 'rk_test_synthetic'];

    private bool $broadKey = false;

    private const FOREVER = ['duration' => 'forever', 'percent_off' => null, 'amount_off' => null, 'currency' => null];

    public function test_net_revenue_is_added_up_per_utc_day_page_by_page(): void
    {
        $pages = [];
        $result = $this->collect(function (Request $request) use (&$pages) {
            $this->assertSame('eur', $request['currency']);
            if (! isset($request['created']['gte'])) {
                return $this->page([$this->transaction('txn_old', '2026-09-01T00:00:00Z', 100)]);
            }
            $this->assertSame([strtotime('2026-10-22T00:00:00Z'), strtotime('2026-10-26T00:00:00Z')], [(int) $request['created']['gte'], (int) $request['created']['lt']]);
            $pages[] = $request['starting_after'] ?? null;

            return ! isset($request['starting_after'])
                ? $this->page([$this->transaction('txn_4', '2026-10-25T09:00:00Z', 943), $this->transaction('txn_3', '2026-10-24T23:59:59Z', 1912)], more: true)
                : $this->page([
                    $this->transaction('txn_2', '2026-10-24T00:00:00Z', 88),
                    // Payouts, refunds and Stripe's own fees are not payments.
                    $this->transaction('txn_b', '2026-10-24T00:00:00Z', -5000, 'payout'),
                    $this->transaction('txn_a', '2026-10-22T10:00:00Z', -2000, 'refund'),
                ]);
        });

        $this->assertSame([null, 'txn_3'], $pages);
        $revenue = $this->series($result, 'stripe_revenue');
        $this->assertSame(['2026-10-22' => 0.0, '2026-10-23' => 0.0, '2026-10-24' => 20.0, '2026-10-25' => 9.43], $revenue);
        foreach ($result->daily as $row) {
            $this->assertSame(['currency' => 'EUR'], $row['context'] ?? null);
            $this->assertSame($row['date'] === '2026-10-25', $row['is_partial']);
        }
    }

    public function test_days_before_the_first_transaction_and_unused_currencies_stay_unknown(): void
    {
        $result = $this->collect(fn (Request $request) => $this->page(isset($request['created']['gte']) ? [$this->transaction('txn_1', '2026-10-24T08:00:00Z', 500)] : []));
        $this->assertSame(['2026-10-24' => 5.0, '2026-10-25' => 0.0], $this->series($result, 'stripe_revenue'));

        $this->assertSame([], $this->collect(fn () => $this->page([]))->daily);
    }

    /** @return iterable<string, array{0: list<array<string, mixed>>, 1: float, 2: int}> */
    public static function subscriptions(): iterable
    {
        $forever = self::FOREVER;
        yield 'one customer with two subscriptions counts once' => [[self::subscription('sub_1', [self::item(2000)], customer: 'cus_a'), self::subscription('sub_2', [self::item(500)], customer: 'cus_a')], 25.0, 1];
        yield 'yearly and quarterly prices are spread over months' => [[self::subscription('sub_1', [self::item(12000, interval: 'year')]), self::subscription('sub_2', [self::item(3000, count: 3)], customer: 'cus_b')], 20.0, 2];
        yield 'quantity' => [[self::subscription('sub_1', [self::item(500, quantity: 3)])], 15.0, 1];
        yield 'packages round up' => [[self::subscription('sub_1', [self::item(500, quantity: 11, price: ['transform_quantity' => ['divide_by' => 5, 'round' => 'up']])])], 15.0, 1];
        yield 'fractions of a cent' => [[self::subscription('sub_1', [self::item(null, quantity: 1000, price: ['unit_amount_decimal' => '0.5'])])], 5.0, 1];
        yield 'lasting percentage' => [[self::subscription('sub_1', [self::item(2000)], [self::discount(['percent_off' => 50.0] + $forever)])], 10.0, 1];
        yield 'fixed amount off a yearly invoice' => [[self::subscription('sub_1', [self::item(12000, interval: 'year')], [self::discount(['amount_off' => 1200, 'currency' => 'eur'] + $forever)])], 9.0, 1];
        yield 'ended and one-time discounts are ignored' => [[self::subscription('sub_1', [self::item(2000)], [
            self::discount(['percent_off' => 50.0, 'duration' => 'repeating'] + $forever, end: strtotime('2026-10-01T00:00:00Z')),
            self::discount(['percent_off' => 25.0, 'duration' => 'once'] + $forever),
        ])], 20.0, 1];
        yield 'fully discounted, free, metered and trial items do not pay' => [[
            self::subscription('sub_1', [self::item(2000)], [self::discount(['percent_off' => 100.0] + $forever)]),
            self::subscription('sub_2', [self::item(0)]),
            self::subscription('sub_3', [self::item(900, price: ['recurring' => ['interval' => 'month', 'interval_count' => 1, 'usage_type' => 'metered']])]),
            self::subscription('sub_4', [['current_trial' => ['trial_offer' => 'to_1']] + self::item(2000)]),
        ], 0.0, 0];
        yield 'other currencies are left to their own source' => [[self::subscription('sub_1', [self::item(2000)]), ['currency' => 'usd', 'customer' => 'cus_z'] + self::subscription('sub_2', [self::item(3000)])], 20.0, 1];
    }

    /** @param list<array<string, mixed>> $subscriptions */
    #[DataProvider('subscriptions')]
    public function test_mrr_and_subscribers(array $subscriptions, float $mrr, int $subscribers): void
    {
        $result = $this->collect(fn () => $this->page([]), $subscriptions);

        $this->assertSame(['2026-10-25' => $mrr], $this->series($result, 'stripe_mrr'));
        $this->assertSame(['2026-10-25' => (float) $subscribers], $this->series($result, 'stripe_active_subscribers'));
        $this->assertStringNotContainsString('cus_', json_encode($result, JSON_THROW_ON_ERROR));
    }

    public function test_past_due_subscriptions_count_once_and_a_lost_last_subscriber_is_zero(): void
    {
        $moved = self::subscription('sub_1', [self::item(2000)]);
        $result = $this->collect(fn () => $this->page([]), [$moved], pastDue: [$moved, self::subscription('sub_2', [self::item(1000)], customer: 'cus_b')]);
        $this->assertSame(['2026-10-25' => 30.0], $this->series($result, 'stripe_mrr'));
        $this->assertSame(['2026-10-25' => 2.0], $this->series($result, 'stripe_active_subscribers'));

        $result = $this->collect(fn () => $this->page([]), [], ended: [$moved]);
        $this->assertSame(['2026-10-25' => 0.0], $this->series($result, 'stripe_mrr'));
        $this->assertSame(['2026-10-25' => 0.0], $this->series($result, 'stripe_active_subscribers'));
    }

    public function test_tiers_item_discounts_and_other_price_currencies_are_read_per_subscription(): void
    {
        $tiers = fn (int $first, int $rest): array => [['up_to' => 2, 'unit_amount' => $first, 'flat_amount' => null], ['up_to' => null, 'unit_amount' => $rest, 'flat_amount' => 100]];
        $graduated = ['billing_scheme' => 'tiered', 'tiers_mode' => 'graduated', 'unit_amount' => null];
        $half = ['percent_off' => 50.0] + self::FOREVER;
        $listed = [
            self::subscription('sub_tier', [self::item(null, quantity: 4, price: $graduated)], customer: 'cus_a'),
            self::subscription('sub_half', [['discounts' => [['source' => ['coupon' => 'co_1']] + self::discount($half)]] + self::item(2000)], customer: 'cus_b'),
            self::subscription('sub_usd', [self::item(2400, price: ['currency' => 'usd'])], [self::discount(['amount_off' => 500, 'currency' => 'usd'] + self::FOREVER)], 'cus_c'),
            self::subscription('sub_usd_tier', [self::item(null, quantity: 3, price: ['currency' => 'usd', 'tiers_mode' => 'volume'] + $graduated)], customer: 'cus_d'),
        ];
        $details = [
            // 2 × 10 + 2 × 5 + 1 flat = 31; 20 at half = 10.
            'sub_tier' => self::item(null, quantity: 4, price: ['tiers' => $tiers(1000, 500)] + $graduated),
            'sub_half' => ['discounts' => [self::discount($half)]] + self::item(2000),
            // The price defaults to USD and holds 20 EUR; the coupon takes 4 EUR off.
            'sub_usd' => self::item(2400, price: ['currency' => 'usd', 'currency_options' => ['eur' => ['unit_amount' => 2000, 'unit_amount_decimal' => '2000']]]),
            'sub_usd_tier' => ['id' => 'si_usd'] + self::item(null, quantity: 3, price: ['currency' => 'usd', 'tiers_mode' => 'volume', 'tiers' => $tiers(9999, 9999)] + $graduated),
        ];
        $result = $this->collect(fn () => $this->page([]), $listed, details: function (string $path, Request $request) use ($details, $tiers, $graduated) {
            if ($path === '/v1/subscription_items') {
                return $this->page([$details[$request['subscription']]]);
            }
            if ($path === '/v1/subscription_items/si_usd') {
                $this->assertSame(['price.currency_options.eur.tiers'], $request['expand']);

                // Volume pricing: 3 × 5 + 1 flat = 16.
                return ['price' => ['currency' => 'usd', 'tiers_mode' => 'volume', 'currency_options' => ['eur' => ['unit_amount' => null, 'tiers' => $tiers(1000, 500)]]] + $graduated];
            }
            $this->assertSame('/v1/subscriptions/sub_usd', $path);

            return ['discounts' => [self::discount(['amount_off' => 500, 'currency' => 'usd', 'currency_options' => ['eur' => ['amount_off' => 400]]] + self::FOREVER)]];
        });

        $this->assertSame(['2026-10-25' => 31.0 + 10.0 + 16.0 + 16.0], $this->series($result, 'stripe_mrr'));
        $this->assertSame(['2026-10-25' => 4.0], $this->series($result, 'stripe_active_subscribers'));
    }

    public function test_currencies_use_stripes_minor_units(): void
    {
        foreach (['JPY' => 1234.0, 'ISK' => 12.34, 'KWD' => 1.234] as $currency => $expected) {
            $result = $this->collect(fn () => $this->page([['currency' => strtolower($currency)] + $this->transaction('txn_1', '2026-10-25T01:00:00Z', 1234)]), currency: $currency);
            $this->assertSame($expected, $this->series($result, 'stripe_revenue')['2026-10-25']);
        }
    }

    public function test_a_key_from_another_account_or_a_bad_answer_records_nothing(): void
    {
        Http::fake(fn () => Http::response(['error' => ['code' => 'resource_missing']], 404));
        $this->assertFails('belongs to a different account', fn () => (new StripeConnector($this->http()))->collect($this->source(), self::CREDENTIALS, $this->now()));

        $this->assertFails('unexpected transaction', fn () => $this->collect(fn () => $this->page([$this->transaction('txn_1', '2026-10-21T00:00:00Z', 1)])));
        $this->assertFails('invalid page', fn () => $this->collect(fn () => ['data' => [], 'has_more' => true]));
        $this->assertFails('do not cover the quantity', fn () => $this->collect(fn () => $this->page([]), [self::subscription('sub_1', [self::item(null, quantity: 9, price: ['billing_scheme' => 'tiered', 'tiers' => []])])],
            details: fn () => $this->page([self::item(null, quantity: 9, price: ['billing_scheme' => 'tiered', 'tiers' => [['up_to' => 2, 'unit_amount' => 1]]])])));

        $this->broadKey = true;
        $this->assertFails('only Balance (Read) and Subscriptions (Read)', fn () => $this->collect(fn () => $this->page([])));

        Http::swap(new Factory);
        Http::fake(fn () => Http::response([], 429));
        $this->expectException(RequestLimited::class);
        (new StripeConnector($this->http()))->collect($this->source(), self::CREDENTIALS, $this->now());
    }

    public function test_only_a_restricted_key_that_cannot_read_customers_or_payments_is_accepted(): void
    {
        $readable = null;
        Http::fake(function (Request $request) use (&$readable) {
            $path = substr((string) parse_url($request->url(), PHP_URL_PATH), 4);

            return in_array($path, ['balance_transactions', 'subscriptions', $readable], true) ? Http::response($this->page([])) : Http::response(['error' => ['code' => 'more_permissions_required']], 403);
        });
        $stripe = new StripeConnector($this->http());
        $stripe->verifyKey(self::CREDENTIALS);
        foreach (['customers', 'charges', 'payment_intents', 'invoices'] as $readable) {
            $this->assertFails('only Balance (Read) and Subscriptions (Read)', fn () => $stripe->verifyKey(self::CREDENTIALS));
        }
        $sent = count(Http::recorded());
        foreach (['sk_test_synthetic', 'rk_test_', "rk_test_a\nb", null] as $key) {
            $this->assertFails('only Balance (Read) and Subscriptions (Read)', fn () => $stripe->verifyKey(['api_key' => $key]));
        }
        $this->assertCount($sent, Http::recorded());
    }

    /**
     * @param  callable(Request): array<string, mixed>  $transactions
     * @param  list<array<string, mixed>>  $active
     * @param  list<array<string, mixed>>  $pastDue
     * @param  list<array<string, mixed>>  $ended
     */
    private function collect(callable $transactions, array $active = [], array $pastDue = [], array $ended = [], ?callable $details = null, string $currency = 'EUR'): CollectionResult
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($transactions, $active, $pastDue, $ended, $details) {
            $this->assertSame('GET', $request->method());
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer rk_test_synthetic'));
            $this->assertTrue($request->hasHeader('Stripe-Version', StripeConnector::API_VERSION));
            $path = (string) parse_url($request->url(), PHP_URL_PATH);
            if (in_array($path, ['/v1/customers', '/v1/charges', '/v1/payment_intents', '/v1/invoices'], true)) {
                return Http::response(['error' => ['code' => 'more_permissions_required']], $this->broadKey ? 200 : 403);
            }

            return Http::response(match (true) {
                $path === '/v1/balance_transactions/txn_anchor' => ['id' => 'txn_anchor'],
                $path === '/v1/balance_transactions' => $transactions($request),
                $path === '/v1/subscriptions' => $this->page(match ($request['status']) {
                    'active' => $active, 'past_due' => $pastDue, 'all' => [...$active, ...$pastDue, ...$ended]
                }),
                $details !== null => $details($path, $request),
                default => $this->fail('Unexpected Stripe request: '.$path),
            });
        });

        return (new StripeConnector($this->http()))->collect($this->source($currency), self::CREDENTIALS, $this->now());
    }

    private function source(string $currency = 'EUR'): SourceConfiguration
    {
        return new SourceConfiguration('stripe', ['stripe_account' => 'txn_anchor:'.$currency, 'days' => 4]);
    }

    private function assertFails(string $message, callable $call): void
    {
        try {
            $call();
        } catch (ConnectorException $exception) {
            $this->assertStringContainsString($message, $exception->getMessage());

            return;
        }
        $this->fail('Expected: '.$message);
    }

    /** @return array<string, float> */
    private function series(CollectionResult $result, string $metric): array
    {
        return array_column(array_filter($result->daily, fn (array $row): bool => $row['metric'] === $metric), 'value', 'date');
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return array<string, mixed>
     */
    private function page(array $rows, bool $more = false): array
    {
        return ['object' => 'list', 'data' => $rows, 'has_more' => $more];
    }

    /** @return array<string, mixed> */
    private function transaction(string $id, string $created, int $net, string $category = 'charge'): array
    {
        return ['id' => $id, 'created' => strtotime($created), 'currency' => 'eur', 'net' => $net, 'amount' => $net, 'fee' => 0, 'reporting_category' => $category, 'description' => 'Synthetic', 'source' => 'ch_synthetic'];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @param  list<array<string, mixed>>  $discounts
     * @return array<string, mixed>
     */
    private static function subscription(string $id, array $items, array $discounts = [], string $customer = 'cus_a'): array
    {
        return ['id' => $id, 'customer' => $customer, 'currency' => 'eur', 'discounts' => $discounts, 'items' => ['data' => $items, 'has_more' => false]];
    }

    /**
     * @param  array<string, mixed>  $price
     * @return array<string, mixed>
     */
    private static function item(?int $amount, string $interval = 'month', int $count = 1, int $quantity = 1, array $price = []): array
    {
        return ['id' => 'si_1', 'quantity' => $quantity, 'discounts' => [], 'current_trial' => null, 'price' => $price + ['currency' => 'eur', 'billing_scheme' => 'per_unit', 'unit_amount' => $amount, 'transform_quantity' => null,
            'recurring' => ['interval' => $interval, 'interval_count' => $count, 'usage_type' => 'licensed']]];
    }

    /**
     * @param  array<string, mixed>  $coupon
     * @return array<string, mixed>
     */
    private static function discount(array $coupon, ?int $end = null): array
    {
        return ['id' => 'di_1', 'end' => $end, 'source' => ['type' => 'coupon', 'coupon' => $coupon]];
    }
}
