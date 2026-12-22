<?php

declare(strict_types=1);

namespace Metribay\Core\Connectors;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;

/**
 * Daily net revenue, MRR and active paying subscribers of one Stripe account in one currency. Stripe has no endpoint for
 * these totals, so transactions and subscriptions are added up in memory; only dates, amounts, currencies and counts
 * leave this class. Customer IDs are used to count subscribers once and are never stored, logged or returned.
 * Definitions and limits: docs/STRIPE.md.
 */
final class StripeConnector extends AbstractConnector
{
    /** Pinned: without it Stripe answers in the account's own default version, which can be many years old. */
    public const API_VERSION = '2026-12-16.endive';

    /** What a source tracks: a balance transaction that identifies the account, and a currency. */
    public const ACCOUNT_PATTERN = '/^txn_[A-Za-z0-9_]{1,80}:[A-Z]{3}$/D';

    private const KEY_PATTERN = '/^rk_(?:live|test)_[A-Za-z0-9_]{1,250}$/D';

    /** Resources a revenue-only key must not be able to read. */
    private const FORBIDDEN = ['customers', 'charges', 'payment_intents', 'invoices'];

    private const PAGE_SIZE = 100;

    /** 100 000 transactions in one window. */
    private const MAX_TRANSACTION_PAGES = 1000;

    /** 30 000 active subscriptions. */
    private const MAX_SUBSCRIPTION_PAGES = 300;

    /** Subscriptions whose tiered prices or discounts need a request of their own. */
    private const MAX_DETAIL_REQUESTS = 300;

    private const ZERO_DECIMAL = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];

    private const THREE_DECIMAL = ['BHD', 'JOD', 'KWD', 'OMR', 'TND'];

    private int $details = 0;

    /**
     * Checks that a key reads balance transactions and subscriptions, and nothing that names a customer or a payment.
     * Stripe cannot list a key's permissions, so this only catches the resources it tries.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function verifyKey(array $credentials): void
    {
        $this->get('/v1/balance_transactions', $credentials, ['limit' => 1]);
        $this->get('/v1/subscriptions', $credentials, ['limit' => 1]);
        $this->refuseBroadKey($credentials);
    }

    /** @param array<string, mixed> $credentials */
    private function refuseBroadKey(array $credentials): void
    {
        foreach (self::FORBIDDEN as $resource) {
            if ($this->send('/v1/'.$resource, $credentials, ['limit' => 1])->status() !== 403) {
                throw new ConnectorException('Use a restricted Stripe key with only Balance (Read) and Subscriptions (Read).');
            }
        }
    }

    /**
     * One entry per currency the account has transactions or active subscriptions in. Reuses a transaction ID the
     * workspace already stores for the same account, so that a second key does not look like a second account.
     *
     * @param  array<string, mixed>  $credentials
     * @param  list<string>  $knownAccounts  Stored source accounts of this workspace.
     * @return list<array{id: string, currency: string, revenue: bool}>
     */
    public function accounts(array $credentials, array $knownAccounts = []): array
    {
        $anchor = null;
        foreach (array_unique(array_map(fn (string $account): string => explode(':', $account)[0], $knownAccounts)) as $known) {
            if ($this->hasTransaction($known, $credentials)) {
                $anchor = $known;
                break;
            }
        }
        if ($anchor === null) {
            $latest = $this->list($this->get('/v1/balance_transactions', $credentials, ['limit' => 1])['data'] ?? null, 'Stripe');
            if ($latest === []) {
                throw new DiscoveryException(__('This Stripe account has no transactions yet. Connect it after the first payment.'));
            }
            $anchor = $this->text($this->object($latest[0], 'Stripe')['id'] ?? null, 'Stripe transaction ID', 84);
        }
        $currencies = [];
        $balance = $this->get('/v1/balance', $credentials);
        foreach (['available', 'pending'] as $part) {
            foreach ($this->list($balance[$part] ?? [], 'Stripe') as $row) {
                $currency = $this->currency($this->object($row, 'Stripe')['currency'] ?? null);
                $currencies[$currency] ??= $this->list($this->get('/v1/balance_transactions', $credentials, ['limit' => 1, 'currency' => strtolower($currency)])['data'] ?? null, 'Stripe') !== [];
            }
        }
        $currencies = array_filter($currencies);
        foreach ($this->subscriptions($credentials) as $subscription) {
            $currencies[$this->currency($subscription['currency'] ?? null)] ??= false;
        }
        $accounts = [];
        foreach ($currencies as $currency => $revenue) {
            $accounts[] = ['id' => $anchor.':'.$currency, 'currency' => $currency, 'revenue' => $revenue];
        }

        return $accounts;
    }

    public function collect(SourceConfiguration $source, array $credentials, CarbonImmutable $now): CollectionResult
    {
        $this->utcOnly($source, 'Stripe');
        $account = $source->config['stripe_account'] ?? null;
        if (! is_string($account) || ! preg_match(self::ACCOUNT_PATTERN, $account)) {
            throw new ConnectorException('A valid Stripe account is required.');
        }
        [$anchor, $currency] = explode(':', $account);
        if (! $this->hasTransaction($anchor, $credentials)) {
            throw new ConnectorException('The Stripe API key belongs to a different account.');
        }
        // A key's permissions can be widened in Stripe after setup.
        $this->refuseBroadKey($credentials);
        [$start, $today] = $this->window($source, $now->utc(), defaultDays: 180);

        return new CollectionResult(daily: [
            ...$this->revenue($credentials, $currency, $start, $today),
            ...$this->recurring($credentials, $currency, $now->utc()),
        ]);
    }

    /**
     * Payments after Stripe's processing fees. Refunds, disputes and failed bank payments are not subtracted.
     *
     * @param  array<string, mixed>  $credentials
     * @return list<array{metric: string, date: string, value: float, is_partial: bool, context: array<string, string>}>
     */
    private function revenue(array $credentials, string $currency, CarbonImmutable $start, CarbonImmutable $today): array
    {
        $end = $today->addDay();
        $query = ['currency' => strtolower($currency), 'created' => ['gte' => $start->getTimestamp(), 'lt' => $end->getTimestamp()]];
        $days = [];
        $first = null;
        foreach ($this->pages('/v1/balance_transactions', $credentials, $query, self::MAX_TRANSACTION_PAGES, 'This Stripe account has too many transactions for the history window. Choose a shorter history window.') as $row) {
            $created = $row['created'] ?? null;
            $net = $row['net'] ?? null;
            if (! is_int($created) || $created < $start->getTimestamp() || $created >= $end->getTimestamp()
                || ! is_int($net) || $this->currency($row['currency'] ?? null) !== $currency) {
                throw new ConnectorException('Stripe returned an unexpected transaction.');
            }
            $day = CarbonImmutable::createFromTimestampUTC($created)->toDateString();
            $first = $first === null ? $day : min($first, $day);
            if (($row['reporting_category'] ?? null) === 'charge') {
                $days[$day] = ($days[$day] ?? 0) + $net;
            }
        }
        // Days before the account's first transaction in this currency are unknown, not zero.
        $older = $this->list($this->get('/v1/balance_transactions', $credentials, ['limit' => 1, 'currency' => strtolower($currency), 'created' => ['lt' => $start->getTimestamp()]])['data'] ?? null, 'Stripe') !== [];
        if (! $older && $first === null) {
            return [];
        }
        $daily = [];
        for ($date = $older ? $start : CarbonImmutable::parse($first, 'UTC'); $date <= $today; $date = $date->addDay()) {
            $day = $date->toDateString();
            // Fees can exceed a tiny payment; stored amounts are never negative.
            $daily[] = $this->daily('stripe_revenue', $day, max(0, $days[$day] ?? 0) / self::scale($currency), $date->equalTo($today)) + ['context' => ['currency' => $currency]];
        }

        return $daily;
    }

    /**
     * Today's MRR and paying subscribers. Stripe lists only the current state, so earlier days stay unknown.
     *
     * @param  array<string, mixed>  $credentials
     * @return list<array{metric: string, date: string, value: float, is_partial: bool, context?: array<string, string>}>
     */
    private function recurring(array $credentials, string $currency, CarbonImmutable $now): array
    {
        $this->details = 0;
        $mrr = 0.0;
        $customers = [];
        $seen = false;
        foreach ($this->subscriptions($credentials) as $subscription) {
            if ($this->currency($subscription['currency'] ?? null) !== $currency) {
                continue;
            }
            $seen = true;
            $amount = $this->monthlyAmount($subscription, $credentials, $currency, $now);
            if ($amount > 0) {
                $mrr += $amount;
                $customers[$this->text($subscription['customer'] ?? $subscription['customer_account'] ?? null, 'Stripe customer ID', 255)] = true;
            }
        }
        if (! $seen && ! $this->hadSubscriptions($credentials, $currency)) {
            return [];
        }
        $scale = self::scale($currency);
        $today = $now->toDateString();

        return [
            $this->daily('stripe_mrr', $today, round($mrr) / $scale) + ['context' => ['currency' => $currency]],
            $this->daily('stripe_active_subscribers', $today, (float) count($customers)),
        ];
    }

    /** @param array<string, mixed> $credentials */
    private function hadSubscriptions(array $credentials, string $currency): bool
    {
        foreach ($this->list($this->get('/v1/subscriptions', $credentials, ['limit' => self::PAGE_SIZE, 'status' => 'all'])['data'] ?? null, 'Stripe') as $row) {
            if ($this->currency($this->object($row, 'Stripe')['currency'] ?? null) === $currency) {
                return true;
            }
        }

        return false;
    }

    /**
     * Active and past-due subscriptions, as Stripe counts MRR. Trials, unpaid and canceled ones have other statuses.
     *
     * @param  array<string, mixed>  $credentials
     * @return \Generator<int, array<string, mixed>>
     */
    private function subscriptions(array $credentials): \Generator
    {
        $seen = [];
        foreach (['active', 'past_due'] as $status) {
            $query = ['status' => $status, 'expand' => ['data.discounts.source.coupon', 'data.items.data.discounts']];
            foreach ($this->pages('/v1/subscriptions', $credentials, $query, self::MAX_SUBSCRIPTION_PAGES, 'This Stripe account has too many subscriptions to read.') as $subscription) {
                // A subscription can change status between the two lists.
                if (! isset($seen[$subscription['id']])) {
                    $seen[$subscription['id']] = true;
                    yield $subscription;
                }
            }
        }
    }

    /**
     * A subscription's monthly amount in minor units: licensed prices after lasting discounts, without tax rates.
     *
     * @param  array<string, mixed>  $subscription
     * @param  array<string, mixed>  $credentials
     */
    private function monthlyAmount(array $subscription, array $credentials, string $currency, CarbonImmutable $now): float
    {
        $list = $this->object($subscription['items'] ?? null, 'Stripe');
        $items = $this->list($list['data'] ?? null, 'Stripe');
        if (($list['has_more'] ?? false) === true || $this->needsDetails($items, $currency, $now)) {
            $this->detail();
            $items = iterator_to_array($this->pages('/v1/subscription_items', $credentials, ['subscription' => $subscription['id'],
                'expand' => ['data.price.tiers', 'data.price.currency_options', 'data.discounts.source.coupon']], 5, 'Stripe returned too many items for one subscription.'), false);
        }
        $total = 0.0;
        $invoiceMonths = INF;
        foreach ($items as $row) {
            $item = $this->object($row, 'Stripe');
            $price = $this->object($item['price'] ?? null, 'Stripe');
            $recurring = $this->object($price['recurring'] ?? null, 'Stripe');
            if (($recurring['usage_type'] ?? null) === 'metered' || ($item['current_trial'] ?? null) !== null) {
                continue;
            }
            $months = $this->months($recurring);
            if ($this->currency($price['currency'] ?? null) !== $currency) {
                $price = $this->priceIn($currency, $price, $item, $credentials);
            }
            $amount = $this->itemAmount($price, $this->count($item['quantity'] ?? 1, 'Stripe'));
            $amount = $this->discounted($amount, $item['discounts'] ?? [], $currency, $now, '/v1/subscription_items/'.($item['id'] ?? ''), $credentials);
            $total += $amount / $months;
            $invoiceMonths = min($invoiceMonths, $months);
        }
        if ($total <= 0) {
            return 0.0;
        }

        // Fixed subscription discounts come off each invoice, so they are applied to one invoice's worth.
        return $this->discounted($total * $invoiceMonths, $subscription['discounts'] ?? [], $currency, $now, '/v1/subscriptions/'.$subscription['id'], $credentials) / $invoiceMonths;
    }

    /** @param list<mixed> $items */
    private function needsDetails(array $items, string $currency, CarbonImmutable $now): bool
    {
        foreach ($items as $row) {
            $item = $this->object($row, 'Stripe');
            $price = $this->object($item['price'] ?? null, 'Stripe');
            if (($price['billing_scheme'] ?? null) === 'tiered' || $this->currency($price['currency'] ?? null) !== $currency) {
                return true;
            }
            // Item discounts name their coupon only by ID in the subscription list.
            foreach ($this->list($item['discounts'] ?? [], 'Stripe') as $discount) {
                if ($this->applies($this->object($discount, 'Stripe'), $now)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * A price can hold amounts in several currencies. Stripe always shows its default one, whatever the subscription bills.
     *
     * @param  array<string, mixed>  $price
     * @param  array<string, mixed>  $item
     * @param  array<string, mixed>  $credentials
     * @return array<string, mixed>
     */
    private function priceIn(string $currency, array $price, array $item, array $credentials): array
    {
        $code = strtolower($currency);
        if (($price['billing_scheme'] ?? null) === 'tiered') {
            // Tiers in another currency are returned only for a single item.
            $this->detail();
            $price = $this->object($this->get('/v1/subscription_items/'.$this->text($item['id'] ?? null, 'Stripe object ID', 255), $credentials,
                ['expand' => ['price.currency_options.'.$code.'.tiers']])['price'] ?? null, 'Stripe');
        }
        $option = $this->object($price['currency_options'][$code] ?? null, 'Stripe');

        return array_intersect_key($option, ['unit_amount' => true, 'unit_amount_decimal' => true, 'tiers' => true])
            + array_diff_key($price, ['unit_amount' => true, 'unit_amount_decimal' => true, 'tiers' => true]);
    }

    /** @param array<string, mixed> $price */
    private function itemAmount(array $price, int $quantity): float
    {
        $transform = $price['transform_quantity'] ?? null;
        if (is_array($transform)) {
            $packages = $quantity / max(1, $this->count($transform['divide_by'] ?? null, 'Stripe'));
            $quantity = (int) (($transform['round'] ?? null) === 'up' ? ceil($packages) : floor($packages));
        }
        if (($price['billing_scheme'] ?? null) !== 'tiered') {
            return $this->minor($price, 'unit_amount') * $quantity;
        }
        $volume = ($price['tiers_mode'] ?? null) === 'volume';
        $amount = 0.0;
        $previous = 0;
        foreach ($this->list($price['tiers'] ?? null, 'Stripe') as $row) {
            $tier = $this->object($row, 'Stripe');
            $limit = ($tier['up_to'] ?? null) === null ? PHP_INT_MAX : $this->count($tier['up_to'], 'Stripe');
            if ($volume && $quantity > $limit) {
                continue;
            }
            $units = $volume ? $quantity : min($quantity, $limit) - $previous;
            $amount += $this->minor($tier, 'unit_amount') * $units + $this->minor($tier, 'flat_amount');
            if ($volume || $quantity <= $limit) {
                return $amount;
            }
            $previous = $limit;
        }

        throw new ConnectorException('Stripe returned price tiers that do not cover the quantity.');
    }

    /**
     * The decimal form keeps fractions of a cent. Missing amounts are zero only where Stripe documents null.
     *
     * @param  array<string, mixed>  $row
     */
    private function minor(array $row, string $field): float
    {
        return $this->number($row[$field.'_decimal'] ?? $row[$field] ?? 0, 'Stripe');
    }

    /** @param array<string, mixed> $recurring */
    private function months(array $recurring): float
    {
        $count = $this->count($recurring['interval_count'] ?? null, 'Stripe');
        $months = match ($recurring['interval'] ?? null) {
            'day' => 12 / 365, 'week' => 84 / 365, 'month' => 1, 'year' => 12,
            default => throw new ConnectorException('Stripe returned an unsupported billing interval.'),
        } * $count;
        if ($months <= 0) {
            throw new ConnectorException('Stripe returned an unsupported billing interval.');
        }

        return (float) $months;
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    private function discounted(float $amount, mixed $discounts, string $currency, CarbonImmutable $now, string $path, array $credentials): float
    {
        foreach ($this->list($discounts ?? [], 'Stripe') as $row) {
            $discount = $this->object($row, 'Stripe');
            if (! $this->applies($discount, $now)) {
                continue;
            }
            $coupon = $this->object($discount['source']['coupon'] ?? null, 'Stripe');
            if (($coupon['duration'] ?? null) === 'once') {
                continue;
            }
            $percent = $coupon['percent_off'] ?? null;
            $amount -= $percent !== null
                ? $amount * $this->number($percent, 'Stripe', 100) / 100
                : $this->amountOff($discount, $coupon, $currency, $path, $credentials);
            $amount = max(0.0, $amount);
        }

        return $amount;
    }

    /** @param array<string, mixed> $discount */
    private function applies(array $discount, CarbonImmutable $now): bool
    {
        $end = $discount['end'] ?? null;

        return $end === null || (is_int($end) && $end > $now->getTimestamp());
    }

    /**
     * @param  array<string, mixed>  $discount
     * @param  array<string, mixed>  $coupon
     * @param  array<string, mixed>  $credentials
     */
    private function amountOff(array $discount, array $coupon, string $currency, string $path, array $credentials): float
    {
        if ($this->currency($coupon['currency'] ?? null) === $currency) {
            return (float) $this->count($coupon['amount_off'] ?? null, 'Stripe');
        }
        // A coupon can hold amounts in more currencies, which Stripe returns only when asked for one object.
        $this->detail();
        foreach ($this->list($this->get($path, $credentials, ['expand' => ['discounts.source.coupon.currency_options']])['discounts'] ?? null, 'Stripe') as $row) {
            $detailed = $this->object($row, 'Stripe');
            if (($detailed['id'] ?? null) === ($discount['id'] ?? null)) {
                return (float) $this->count($detailed['source']['coupon']['currency_options'][strtolower($currency)]['amount_off'] ?? null, 'Stripe');
            }
        }

        throw new ConnectorException('Stripe returned a discount without an amount in the subscription currency.');
    }

    private function detail(): void
    {
        if (++$this->details > self::MAX_DETAIL_REQUESTS) {
            throw new ConnectorException('Too many Stripe subscriptions use tiered prices or item discounts to calculate MRR.');
        }
    }

    private function currency(mixed $value): string
    {
        if (! is_string($value) || ! preg_match('/^[a-z]{3}$/D', $value)) {
            throw new ConnectorException('Stripe returned an invalid currency.');
        }

        return strtoupper($value);
    }

    /** Stripe's own minor units, which differ from ISO 4217 for some currencies (ISK and UGX have two decimals). */
    private static function scale(string $currency): int
    {
        return in_array($currency, self::ZERO_DECIMAL, true) ? 1 : (in_array($currency, self::THREE_DECIMAL, true) ? 1000 : 100);
    }

    /** @param array<string, mixed> $credentials */
    private function hasTransaction(string $id, array $credentials): bool
    {
        $response = $this->send('/v1/balance_transactions/'.$id, $credentials);
        if ($response->status() === 404) {
            return false;
        }

        return ($this->json($response, 'Stripe')['id'] ?? null) === $id;
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @param  array<string, mixed>  $query
     * @return \Generator<int, array<string, mixed>>
     */
    private function pages(string $path, array $credentials, array $query, int $maximum, string $tooMany): \Generator
    {
        $cursor = [];
        for ($page = 0; $page < $maximum; $page++) {
            $data = $this->get($path, $credentials, $query + $cursor + ['limit' => self::PAGE_SIZE]);
            $rows = $this->list($data['data'] ?? null, 'Stripe');
            $id = null;
            foreach ($rows as $row) {
                $row = $this->object($row, 'Stripe');
                $id = $this->text($row['id'] ?? null, 'Stripe object ID', 255);
                yield $row;
            }
            if (! is_bool($data['has_more'] ?? null) || ($data['has_more'] && ($id === null || $cursor === ['starting_after' => $id]))) {
                throw new ConnectorException('Stripe returned an invalid page.');
            }
            if (! $data['has_more']) {
                return;
            }
            $cursor = ['starting_after' => $id];
        }

        throw new ConnectorException($tooMany);
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $credentials, array $query = []): array
    {
        return $this->json($this->send($path, $credentials, $query), 'Stripe');
    }

    /**
     * @param  array<string, mixed>  $credentials
     * @param  array<string, mixed>  $query
     */
    private function send(string $path, array $credentials, array $query = []): Response
    {
        $key = $credentials['api_key'] ?? null;
        if (! is_string($key) || ! preg_match(self::KEY_PATTERN, $key)) {
            throw new ConnectorException('Use a restricted Stripe key with only Balance (Read) and Subscriptions (Read).');
        }
        $response = $this->http->request('GET', 'https://api.stripe.com'.$path, [
            'headers' => ['Authorization' => 'Bearer '.$key, 'Stripe-Version' => self::API_VERSION],
            'query' => $query,
        ]);
        if ($response->status() === 429) {
            throw new RequestLimited('Stripe');
        }

        return $response;
    }
}
