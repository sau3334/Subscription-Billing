# Subscription billing and usage metering

Laravel 12 API and Blade dashboard with a database queue, shared database cache and SQLite demo. Composer resolves dependencies for PHP 8.2.12. The project also supports newer PHP 8.x versions compatible with the lockfile. Install Composer 2 and PHP extensions including PDO SQLite, mbstring, DOM, XML and XMLWriter. No JavaScript build is needed.

## Run a clean checkout

From the project root, run these commands once on an empty local database.

```sh
php -r "if (!file_exists('.env')) copy('.env.example', '.env');"
composer install
php artisan key:generate
php artisan migrate --seed
php artisan meter:run
php artisan queue:work --stop-when-empty
php vendor/bin/phpunit
php artisan serve
```

Visit http://127.0.0.1:8000 and enter merchant 1 with key **demo-1**, or merchant 2 with **demo-2**. The first merchant has six customers. Beta Retail changed plans last month and Lotus Labs joined mid-month. Expand their invoices. The keys are public fixtures for local development. Use random keys, store only their SHA-256 digests and omit the demo seeder in deployment.

For unattended operation run both commands below in separate terminals, or use a supervised worker and invoke schedule:run every minute from cron. The first queue command above drains the initial jobs and exits.

```sh
php artisan queue:work --tries=3
php artisan schedule:work
```

At minute 30 of each hour the scheduler refreshes this month. At 00:10 UTC daily it also closes the previous month, retrying any missing invoices. Run the two meter and drain commands again for an immediate refresh. Use e.g. `php artisan meter:run 2026-01` for a historical month with data. Review failures with `php artisan queue:failed`. Restart long-lived workers on deploy.

## API examples

Use Bash or Git Bash. Keep the same payload to demonstrate a retry.

```bash
url=http://127.0.0.1:8000
auth='Authorization: Bearer demo-1'
payload=$(printf '{"customer_id":2,"event_id":"demo_001","units":750,"day":"%s"}' "$(date -u +%F)")
curl -i -H "$auth" -H 'Content-Type: application/json' -d "$payload" "$url/usage"
curl -i -H "$auth" -H 'Content-Type: application/json' -d "$payload" "$url/usage"
curl -i -H "$auth" -H 'Content-Type: application/json' -d '{"plan_id":2}' "$url/customers/2/plan"
curl -s -H "$auth" "$url/merchants/1/dashboard"
curl -s -H "$auth" "$url/merchants/1/invoices?page=1"
```

| Operation | Contract |
|---|---|
| POST /usage | Supply a customer, lowercase event ID of 1–80 letters, digits, underscores or hyphens, UTC day (YYYY-MM-DD), and 1–1,000,000 integer units. A new event returns 201. A matching replay returns 200 with the original ID. A changed payload under that ID returns 409. |
| POST /customers/{customer}/plan | Subscribe an existing customer or change their plan for today. Merchant 1 owns plans 1 and 2. Merchant 2 owns plan 3. |
| GET /merchants/{merchant}/dashboard | Monthly usage, prorated allowance, active plan counts, top five, projected overage in paise, churn risk and 30 daily totals including zeros. |
| GET /merchants/{merchant}/invoices | Latest 20 per page, including immutable line details. |

Authentication uses one bearer key per merchant. Missing or wrong credentials return 401. Cross-tenant objects return 404. Validation failures return 422. The 121st usage request within the limiter window returns 429. Retries consume quota. For high request rates use a shared Redis limiter and review the demo quota.

## Billing decisions

* One monthly subscription per customer. Plans and customers are provisioned through fixtures or trusted administration. The brief does not specify other frequencies, cancellation, tax, payments or onboarding APIs.
* UTC calendar months use an inclusive start and exclusive end. A change applies to the entire UTC day including earlier events that day. The last same-day choice wins. Re-selecting the same plan does not split the period. No future or backdated changes through the API.
* A new event must fall within the current month through today and on or after subscription. Historical retries can still resolve. Closed months reject new events. Corrections would need separate credit or debit notes.
* For D calendar days and d subscribed days in a segment, charge round-half-up(base × d / D) paise and allow floor(included × d / D) units. Charge max(0, actual − allowance) × rate in paise. Sum segment charges without pooling allowances. All monetary math uses integers. Inputs and totals must fit signed 64-bit arithmetic.
* Example for 15 of 30 days on Starter at ₹300, 3,000 units and 10 paise per extra unit. With 1,650 units, the fee is ₹150, the allowance is 1,500 and 150 extra units cost ₹15. The invoice total is ₹165. Zero usage still incurs the prorated base.
* Forecasts keep completed segments at actual usage. The active segment projects observed units × segment days / elapsed days, rounded to the nearest unit, including today. The result can be low early in the day or before aggregation. It excludes base revenue.
* Churn compares current month to date with the previous month through the same day number, capped at that month's end. A decline must exceed 50%. Zero prior usage is excluded. Ranking ties use ascending customer ID.

## Storage, freshness and scale

Customers and plans reference merchants. Composite foreign keys on subscription changes enforce common ownership. A change stores its start only, so the next row supplies its end. The (customer_id, starts_on) key supports opening-plan lookup. Globally unique customer IDs determine tenant ownership for facts.

The append-only event table uses a unique (customer_id, event_id) index to arbitrate racing retries. A shared customer lock coordinates admission with the exclusive month-close lock on row-locking engines. SQLite uses immediate transactions and serializes writes. No synchronous rollup runs on ingestion.

Jobs use keyset chunks of 100 customer IDs. Each customer has a separate transaction. SQL groups by day using the covering (customer_id, day, units) index, transferring at most 31 rows per customer. An upsert replaces the daily count on retry. The worker recomputes from source before closing and persists one unique (customer_id, cycle_start) invoice with frozen plan data. The daily table is a deliberate read optimization. The dashboard batches customers and reads summaries, never raw events. A refresh may see customers at different points in a queue run.

At 50 lakh (5 million) events the indexed range scan costs roughly the matching customer-month rows plus the index seek. Repeating a full month hourly still scans the active month's events. This design has not been load-tested at that volume. Use PostgreSQL or MySQL for concurrent writers, inspect query plans and queue lag, and benchmark concentrated tenants. Split very large accounts into day jobs, track dirty days transactionally and recompute only those before a final close. Tune worker timeout below queue retry_after. Consider monthly range partitions for retention. Keep a separate unpartitioned unique event registry if partition rules require the date in every unique key, to preserve idempotency across dates. For large merchants precompute dashboard summaries and paginate risk results.

Pricing uses a 600-second cache keyed by merchant and plan ID. Price changes create a new plan ID and subscription change, preserving prior terms. For a metadata correction, forget pricing:{merchant_id}:{plan_id} after commit. The TTL bounds stale reads. The demo uses the database cache, tests use array, and shared Redis can replace the database cache. Do not reuse deleted plan IDs.

## Review materials

See [prompt log](prompts/Prompt-Log.md) and [walkthrough guide](WALKTHROUGH.md). Tests use a separate in-memory database with fixed dates and cover leap-year plan changes, proration, forecasts, idempotency, queue chunking, churn, isolation and throttling.
"# Subscription-Billing" 


1 - is the merchant ID and demo-1 is the api key for this merchant Acme
2 - is the merchant ID and demo-2 is the api key for this merchant Pine