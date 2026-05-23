# Testing Strategy

The plugin is refactored so business logic can be unit-tested without a running WordPress site, WooCommerce database, external API endpoint, or webhook HTTP traffic.

## Why unit tests use mocks

- WordPress and WooCommerce functions are mocked to keep tests deterministic.
- External API calls are mocked to avoid network dependency and side effects.
- Webhook handling is tested through payload methods, not real HTTP requests.
- Queue and order side effects are validated via mocks, not real order updates.

## Run tests

```bash
composer install
composer dump-autoload
composer test
composer test:verbose
composer test:debug
composer test:coverage
composer test:log
```

## What tests prove

- Hook registration and plugin boot wiring.
- Settings defaults and sanitization behavior.
- API request handling branches (200/201, 400/401/500, WP error, JSON edge cases).
- Order synchronization flow and queue fallback behavior.
- Queue retry lifecycle without cron runtime dependency.
- WP-Cron scheduling via `CronScheduler` (activation, deactivation, 15-minute interval).
- Line item `meta_data` and sensitive meta filtering in `OrderDataFactory`.
- Webhook signature and payload processing.
- Logger masking for sensitive values, including nested context payloads.

## Test classes

- `tests/Unit/ApiClientTest.php`
- `tests/Unit/ApiResponseTest.php`
- `tests/Unit/SettingsTest.php`
- `tests/Unit/LoggerTest.php`
- `tests/Unit/OrderDataFactoryTest.php`
- `tests/Unit/OrderSyncTest.php`
- `tests/Unit/QueueHandlerTest.php`
- `tests/Unit/WebhookControllerTest.php`
- `tests/Unit/PluginTest.php`
- `tests/Unit/CronSchedulerTest.php`

## Current result snapshot

- Total tests: 65+
- Total assertions: 140+
- Failed/Error/Skipped: 0/0/0
- PHPUnit deprecations: 0

## TestDox example

- Api Client
  - Returns success response for 2xx
  - Returns failure response for http error
  - Returns failure for wp error response
- Queue Handler
  - Lock active skips processing
  - Malformed queue item handled
- Webhook Controller
  - Unknown event type handled
  - Duplicate webhook is idempotent

## Out of scope for unit tests

- Real WordPress integration boot.
- Real WooCommerce order lifecycle and database writes.
- Real external API and transport behavior.
- Real REST webhook HTTP environment.

## Next step after unit coverage

Add integration tests with a disposable WordPress + WooCommerce container to verify end-to-end behavior and plugin admin UI flows.
