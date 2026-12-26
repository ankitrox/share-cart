# Tests

## PHP unit tests

Pure unit tests for the domain, container and channel classes. They do not need WordPress or a database.

```bash
composer install
composer test
```

## JavaScript unit tests

```bash
npm install
npm run test:unit
```

## End-to-end tests (Playwright)

The specs run against an existing WordPress + WooCommerce site (for example a LocalWP site) using your installed Google Chrome.

1. Activate the plugin and create a test customer and legacy fixtures:

   ```bash
   wp user create wcssc_e2e wcssc_e2e@example.test --role=customer --user_pass=<choose-a-password>
   wp eval-file tests/fixtures/create-legacy-carts.php <product_id> wcssc_e2e
   ```

   The fixture script prints the slug of a cart stored in the 2.x format.

2. Run the specs:

   ```bash
   WCSSC_E2E_BASE_URL=http://example.local \
   WCSSC_E2E_PRODUCT_ID=<product_id> \
   WCSSC_E2E_USER=wcssc_e2e WCSSC_E2E_PASS=<password> \
   WCSSC_E2E_LEGACY_SLUG=<slug> \
   WCSSC_E2E_CLASSIC_CART_PATH=/classic-cart/ \
   npm run test:e2e
   ```

   Specs whose variables are missing are skipped. `WCSSC_E2E_CLASSIC_CART_PATH` should point at a page containing the `[woocommerce_cart]` shortcode.

   `overview-store-days.spec.js` checks that activity totals follow the store's time zone. It needs `WCSSC_E2E_WP_CLI`, the WP-CLI command for the site (on LocalWP, with the site's MySQL socket: `wp --path="/path/to/site/app/public" --exec="define('DB_HOST','localhost:/path/to/mysqld.sock');"`), and, for the Overview check, a store manager in `WCSSC_E2E_ADMIN_USER` / `WCSSC_E2E_ADMIN_PASS`. It changes the time zone and adds one event, and restores both afterwards.

## Store-day SQL check

`TableEventStore`'s SQL needs a database, so it is checked with a script instead of a unit test. It runs inside a transaction that is rolled back, so the site's data is left as it was:

```bash
wp eval-file tests/fixtures/stats-store-days-check.php
```

It prints PASS or FAIL for each check (+5:30 and DST day boundaries, rollup against a raw recount, UTM grouping, pruning) and exits with status 1 on a failure.
