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
