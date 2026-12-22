# Stripe source

Metribay follows one Stripe account in one currency per data source. The Revenue section shows daily net revenue, monthly recurring revenue (MRR) and paying subscribers. Dates use UTC. An account with several currencies gets one source per currency; amounts are never converted or added across currencies.

## Key and customer data

- A workspace owner connects a restricted key (`rk_…`) with only **Balance: Read** and **Subscriptions: Read**, and confirms that project viewers and workspace exports include the figures. Full secret keys (`sk_…`) are refused.
- Stripe cannot list a key's permissions. At setup Metribay checks that both resources can be read, and at setup and before every collection that customers, charges, payment intents and invoices are refused (HTTP 403). Other extra permissions go unnoticed, so the setup guide must name the two needed.
- Stripe has no endpoint for MRR or subscriber totals. Subscription records, which include customer IDs and any metadata the merchant added, are read into memory, added up and dropped. Only dates, amounts, currencies and counts are stored, logged or exported. Names and emails need Customers: Read, which the key must not have.
- With these permissions a key cannot read its account ID. The source stores one balance transaction ID (`stripe_account`, `txn_…:EUR`) and looks it up on each collection; a key from another account does not find it and nothing is recorded. This is the only payment record ID kept. An account without transactions can be connected after its first payment.
- Requests send a fixed `Stripe-Version`. Without it Stripe answers in the account's default version, which can be years old. Changing it needs a check of every field below.

## Net revenue

The sum of `net` of balance transactions with `reporting_category` `charge`, on the UTC day they were created: payments after Stripe's processing fees. It **includes tax** collected from customers, unlike Paddle's figure. Refunds, disputes, failed bank payments and separately billed Stripe fees are not subtracted. Today is marked partial. Days before the first transaction in the currency are unknown, not zero. The currency is the one of the Stripe balance: payments that Stripe converts appear in the balance currency, while MRR stays in the currency of the subscription.

## MRR and paying subscribers

Stripe lists only the current state, so both start on the day the source is added and gain one value per day.

- Subscriptions with status `active` or `past_due` count. Trials, unpaid, paused-by-status and canceled ones do not.
- Prices are spread over months (a year is 12 months, a week 84/365), times quantity, with packages and graduated or volume tiers. Metered prices and items in a trial are left out.
- Discounts that last (`forever`, or `repeating` until they end) are subtracted, item discounts first. One-time discounts are ignored. Tax added on top is not included; tax inside a tax-inclusive price is.
- Paying subscribers are distinct customers with an MRR above zero in that currency. A customer with two subscriptions counts once.
- A currency that never had a subscription records neither metric. When the last subscription ends, both record 0.

Merchants can change how Stripe's own dashboard calculates MRR, so the two can differ.

## Limits

One collection reads up to 100,000 transactions and 30,000 subscriptions per status. Tiered prices, item discounts and prices in several currencies need one or two extra requests per subscription, up to 300. Beyond a limit the collection fails with a message instead of recording a partial total.

## Before release

Compare a closed month and the MRR with a live Stripe account, using a restricted key, and check that a key from a second account is refused.

See Stripe's [restricted keys](https://docs.stripe.com/keys/restricted-api-keys), [balance transactions](https://docs.stripe.com/api/balance_transactions) and [subscriptions](https://docs.stripe.com/api/subscriptions).
