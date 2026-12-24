# CLAUDE.md

Save and Share Cart for WooCommerce, version 3 (WordPress.org slug `woo-save-and-share-cart`, text domain `wcssc`, PHP namespace `Ankit\WCSSC`). Shoppers share their cart as a link and save named carts in My Account. Supports the Cart/Checkout/Mini-Cart blocks and the classic templates. `README.md` describes the architecture and extension points in detail. Read it before larger changes.

## Commands

```bash
composer install && nvm use && npm install
npm run build            # build/ (gitignored; CI builds it on release)
composer lint            # PHPCS: WPCS + PHPCompatibility 7.4
composer analyse         # PHPStan level 5
composer test            # PHPUnit unit tests (pure PHP, no WordPress)
npm run lint:js && npm run lint:css
npm run test:unit        # Vitest (src/js/**/__tests__)
npm run test:e2e         # Playwright against a real site; settings in tests/e2e/.env (see .env.example)
```

- Node: current LTS from `.nvmrc`. `@wordpress/scripts` with the WooCommerce dependency extraction plugin (`webpack.config.js`): `@wordpress/*` and `@woocommerce/*` imports are externals, so do not bundle React.
- `@wordpress/scripts` runs unit tests with Vitest: keep JSX out of modules that unit tests import (e.g. `channels/registry.js` has no icons).
- ESLint flat config in `eslint.config.cjs` declares the runtime-only externals as core modules.

## Architecture rules

- Composition root: `src/php/Plugin.php` boots service providers in `src/php/Providers/`. `register()` only binds factories into the `Container`; `boot()` adds hooks. New services get a binding in the relevant provider. Never instantiate services inside other services.
- Layers: `Domain` (pure, no WordPress calls beyond tiny helpers) → `Application` services → `Infrastructure` adapters. Only `PostTypeCartRepository` knows carts are posts. Only `WooCartGateway` touches `WC()->cart`. Only `Infrastructure\Database\TableEventStore` runs SQL on the plugin's own tables.
- Activity: `{prefix}wcssc_events` and `{prefix}wcssc_stats_daily`, defined in `Infrastructure\Database\Schema` (bump `Schema::VERSION` for table changes; `Upgrader` applies them with dbDelta). `Application\Analytics\EventRecorder` writes events only from the plugin's own hooks; reads go through `StatsService`. Never store IP addresses or email recipients in events.
- Add-on groundwork: the free plugin exposes extension points (cart attributes, `wcssc_cart_access`, admin tabs, event types, prompts… see README "Add-on extension points"). Bump `Plugin::API_VERSION` only for breaking changes to what add-ons use, `Plugin::API_REVISION` when adding extension points. `tests/fixtures/wcssc-extension-example.php` exercises the hooks.
- Admin prompts (notices, cards, one-line teasers, popovers) go through the prompt system, never ad-hoc `admin_notices` markup: `Domain\Prompts` (`Prompt`, `DismissPolicy`, `Dismissal`, conditions), `Application\Prompts` (`PromptRegistry`, `PromptSelector`, `Dismissals`, `PromotionsGate`, `CampaignUrl`), `Admin\Prompts` (placements, `PromptView`, templates in `templates/admin/prompts/`). Screens offer spots with `do_action( 'wcssc_admin_slot', $slot )` or a `wcssc_slot` settings field (`is_option => false`). Dismissals live in the user meta `wcssc_dismissed_prompts`.
- "New" markers use `Application\Seen\SeenTracker` (per-user user meta `wcssc_seen`) with its parts: `Admin\Seen\NewBadge`, the `new_until_seen` tab option, the `HasSeen`/`Not` prompt conditions and `data-wcssc-mark-seen` in the admin. Keys follow `Domain\Identifier`.
- Promoting Pro: only `Admin\Promotions\UpsellPrompts` mentions the paid add-on (Plugins screen links, the Pro tab shown until Pro replaces it, milestone notices, teasers next to the features Pro extends). Every promotion is a `Prompt` flagged promotional, so it shows only to store managers in wp-admin and disappears when `wcssc_show_promotions` is false (Pro returns false) or `WCSSC_DISABLE_PROMOTIONS` is true. Keep WordPress.org's rules: nothing on the front end, notices limited to the plugin's screens and the Plugins screen and always dismissible, no disabled or locked controls (no trialware), images bundled in `assets/`, nothing loaded from or reported to a remote server (links carry UTM tags only). The rest of the free plugin never refers to Pro.
- Front-end data comes from `Frontend\ClientConfig` (one payload: `window.wcsscSettings` for classic mounts, `getSetting('wcssc_data')` in blocks).
- Share channels are data-driven: PHP `ChannelRegistry` (option names) + JS behaviour in `src/js/channels/defaults.js`. Placements implement `Contracts\Placement` and are listed in `BlocksServiceProvider`.
- The dialog is a state machine in the `wcssc/share` `@wordpress/data` store, registered once per page across bundles (`ensureStore`). `DialogHost` renders a single native `<dialog>` and lazy-loads `ShareDialog`. The front end deliberately avoids `@wordpress/components` (bundle size).
- The REST client (`src/js/api/client.js`) uses `fetch` and sends `X-WP-Nonce` only for logged-in users: a stale nonce on a cached page would make guest requests fail with 403.

## Backward compatibility (do not break)

Existing sites upgrade from 2.x automatically, and links shared years ago must still open. Keep these as they are:
- **Plugin identity:** the main file `woo-save-share-cart.php`, the constants `WCSSC_BASE*` and the text domain.
- **Storage:** the post type `wcssc-cart`, its rewrite slug, the statuses `formed` (shared) and `publish` (saved), the meta `wcssc_cart_data` and `wcssc_cart_hash`, and the `wcssc_user` option and user.
- **Admin:** the page `admin.php?page=wcssc` (top-level menu Save & Share Cart since 3.1.3, before that WooCommerce > Share Cart) keeps its slug, and its old screen id `woocommerce_page_wcssc` keeps matching through `Domain\AdminScreens` (`OnScreens`, `wcssc_prompt_screens`). The cart list lives under Save & Share Cart > Carts (`edit.php?post_type=wcssc-cart` URLs keep working).
- **Settings:** every option name (`wc_wcssc_button_pos`, `wcssc_btn_txt`, `wcssc_sm_*`, `wcssc_email_*`, `wcssc_captcha_key`, `wcssc_saved_cart_title`, …).
- **Front-end hooks:** the account endpoint `saved-carts` and `#saved-carts-table`, and the template override `single-saved-cart.php` with its variables `$cart`, `$load_url` and `$content`.
- **APIs:** the REST routes `wcssc/v1/*` (in `Compat/LegacyRestRoutes`) and `wp/v2/wcssc-cart`, and the 2.x filters (see README).
- **Data upgrades:** schema changes go through `Install\Upgrader` (versioned with the `wcssc_db_version` option) and must be lazy or run in Action Scheduler batches. Activation hooks do not run on auto-updates.
- **Requirements:** keep PHP 7.4 compatibility (`composer.json` sets platform php 7.4.33). So: no union types, `match`, constructor promotion or nullsafe operator.

## Local testing notes

- LocalWP site: WP-CLI needs the site's MySQL socket, e.g. `wp --exec="define('DB_HOST','localhost:<socket>');" …`.
- `tests/fixtures/create-legacy-carts.php` (`wp eval-file`) creates carts in the exact 2.x format for upgrade tests.
- WooCommerce "coming soon" mode hides store pages from guests and customers. E2E runs need it off, or the store's private link plus `WCSSC_E2E_WOO_SHARE`.
