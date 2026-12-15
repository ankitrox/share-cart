# Save and Share Cart for WooCommerce

Shoppers share their WooCommerce cart as a link (social networks, email, copy, the device share sheet) and logged-in customers save carts for later under **My Account > Saved carts**. The button works in the Cart, Checkout and Mini-Cart blocks as well as the classic cart, checkout and mini cart widget.

- [Requirements](#requirements)
- [Development](#development)
- [Architecture](#architecture)
- [Extending](#extending)
- [Backward compatibility with 2.x](#backward-compatibility-with-2x)
- [Settings](#settings)
- [Translations](#translations)

## Requirements

WordPress 6.6+, WooCommerce 8.3+, PHP 7.4+. Node.js (current LTS, see `.nvmrc`) and Composer for development.

## Development

```bash
composer install          # PHP autoloader and dev tools
nvm use && npm install    # JS tooling (@wordpress/scripts)
npm run build             # or: npm start (watch mode)
```

| Command | What it does |
| --- | --- |
| `composer lint` | PHPCS (WordPress Coding Standards, PHP 7.4 compatibility) |
| `composer analyse` | PHPStan level 5 with WordPress and WooCommerce stubs |
| `composer test` | PHP unit tests (no WordPress needed) |
| `npm run lint:js` / `npm run lint:css` | ESLint / Stylelint |
| `npm run test:unit` | JS unit tests (Vitest) |
| `npm run test:e2e` | Playwright end-to-end tests against a real site, see [tests/README.md](tests/README.md) |
| `npm run i18n:pot` | Regenerates `languages/wcssc.pot` |

Releases: push a tag. `.github/workflows/deploy.yml` builds the assets, installs production Composer dependencies and deploys to WordPress.org. `.distignore` decides what ships.

## Architecture

```
woo-save-share-cart.php      Bootstrap: constants, autoloader, activation hooks, Plugin::boot on plugins_loaded
src/php/                     PSR-4 namespace Ankit\WCSSC\
  Plugin.php, Container.php  Composition root and a small DI container
  Providers/                 Service providers: register() binds services, boot() hooks them
  Contracts/                 Interfaces: CartRepository, Channel, Placement, CaptchaVerifier, Hookable, ServiceProvider
  Domain/                    CartItem (value object), SharedCart (entity), CartException
  Infrastructure/            PostType, PostTypeCartRepository, LegacyCartNormalizer, SettingsRepository,
                             WooCartGateway (wraps WC()->cart), RateLimiter, TokenGenerator
  Application/               ShareCartService, SavedCartsService, LoadCartService, EmailCartService,
                             HumanVerification, Captcha/*, OrderAttribution
  Channels/                  ChannelRegistry + UrlChannel / ActionChannel (Facebook, X, WhatsApp, email, copy, save...)
  Placements/                Where the button appears: classic cart/checkout, mini cart, Cart/Checkout blocks
  Blocks/                    WooCommerce Blocks IntegrationInterface (loads the inner block script)
  Http/                      wcssc/v2 REST controllers
  Frontend/                  Assets, ClientConfig, MountPoint, SharedCartPage, LoadCartHandler, AccountPage, Shortcode
  Admin/                     WooCommerce settings tab (SettingsSchema + SettingsPage), notices, list columns
  Compat/                    2.x REST routes, wp/v2/wcssc-cart controller, WooCommerce feature declarations
  Install/                   Activation and versioned upgrades
  Maintenance/               Action Scheduler jobs: legacy cart migration, expired link clean-up
  Privacy/                   Personal data exporter and eraser
src/js/
  entries/frontend.js        Mounts buttons into .wcssc-mount elements (also ones added later by AJAX) and My Account
  entries/cart-blocks.js     registerCheckoutBlock() for the "Share Cart Button" inner block
  entries/blocks-editor.js   Editor registration of the inner block and the standalone "Share Cart" block
  data/                      @wordpress/data store "wcssc/share": the dialog state machine
  api/                       fetch-based client for wcssc/v2 (no REST nonce for guests, so cached pages work)
  channels/                  Channel behaviours and icons; window.wcssc.registerChannel() for extensions
  components/                ShareButton, DialogHost (lazy-loads ShareDialog), views, SavedCarts
blocks/                      block.json of the inner block and the standalone block
templates/single-saved-cart.php   Shared cart page (overridable from the theme)
```

### Request flows

- **Share**: the button opens the dialog → `POST wcssc/v2/share` → `ShareCartService` reads the session cart through `WooCartGateway`, returns the existing link for identical contents or stores a new `formed` cart with a random token.
- **Open a link**: `/wcssc-cart/<token>/` → `SharedCartPage` renders the template with live prices.
- **Load**: `/wcssc-cart/<token>/?wcssc_load=1` → `LoadCartHandler` → `LoadCartService` replaces (or merges) the visitor's cart, skips unavailable products, redirects to the cart. No nonce, like WooCommerce's `?add-to-cart=`, so it works on cached pages.
- **Save**: `POST wcssc/v2/carts` (logged in) → a `publish` cart owned by the customer, listed by `GET wcssc/v2/carts` and deleted with `DELETE wcssc/v2/carts/<id>`.
- **Email**: `POST wcssc/v2/email` with the cart token. The body comes from the settings template, and the link is built on the server.

### Cart and Checkout blocks

`CartBlockPlacement` registers `BlocksIntegration` on `woocommerce_blocks_cart_block_registration` (and the checkout one). The integration loads `build/cart-blocks.js`, which calls `registerCheckoutBlock()` for `wcssc/cart-share-button`. The block is locked (`"lock": { "remove": true }`) and registered with `force`, so WooCommerce renders it in existing Cart/Checkout pages without editing them, and inserts it when the page is opened in the editor. Merchants can move it within the order summary.

The Mini-Cart block is server-rendered (Interactivity API); `MiniCartPlacement` appends a mount point to `woocommerce/mini-cart-footer-block`.

## Extending

```php
// Add a share channel.
add_action( 'wcssc_register_channels', function ( Ankit\WCSSC\Channels\ChannelRegistry $channels ) {
	$channels->add( new Ankit\WCSSC\Channels\UrlChannel( 'pinterest', 'Pinterest', 'my_wcssc_pinterest', 'https://pinterest.com/pin/create/button/?url={url}&description={text}' ) );
} );

// Add a placement.
add_action( 'wcssc_register_placements', function ( Ankit\WCSSC\Placements\PlacementRegistry $placements ) { /* $placements->add( new MyPlacement() ); */ } );

// Replace a service (e.g. store carts in a custom table).
add_filter( 'wcssc_service_providers', function ( array $providers ) { $providers[] = new My\Provider(); return $providers; } );
```

Action channels need a front-end behaviour: `window.wcssc.registerChannel( 'my-id', { icon, onSelect: ( { cart, actions } ) => {} } )`.

Actions: `wcssc_loaded`, `wcssc_cart_shared`, `wcssc_cart_saved`, `wcssc_cart_deleted`, `wcssc_cart_loaded`, `wcssc_cart_emailed`, `wcssc_upgraded`.
Filters: `wcssc_client_config`, `wcssc_share_email`, `wcssc_captcha_verifier`, `wcssc_shared_cart_template`, `wcssc_shared_cart_hidden_blocks`, `wcssc_load_cart_redirect`, `wcssc_rate_limit_enabled`, `wcssc_enable_legacy_rest_routes`, plus the 2.x filters below.

## Backward compatibility with 2.x

Kept unchanged: the main file name, text domain `wcssc`, post type `wcssc-cart` and its rewrite slug (shared links keep working), statuses `formed`/`publish`, meta `wcssc_cart_data`/`wcssc_cart_hash`, the `wcssc_user` guest owner, every option name, the `saved-carts` account endpoint and `#saved-carts-table`, the `single-saved-cart.php` theme override (template variables `$cart`, `$load_url`, `$content`), the `wcssc/v1` REST routes and `wp/v2/wcssc-cart`, and the filters `wcssc_post_type_labels`, `wcssc_post_type_args`, `wcssc_post_type_supports`, `wcssc_settings_fields_general|email|save_cart` and `wcssc_enqueue_scripts`.

`Install\Upgrader` runs on every request (cheaply) because activation hooks do not run on automatic updates. 2.x carts stored raw WooCommerce `cart_contents` with serialized `WC_Product` objects. They are converted to the 3.x format (`wcssc_schema` = 2) when first read, and in the background by an Action Scheduler job.

## Settings

WooCommerce > Settings > Share Cart:

- **General**: where the button appears (classic cart and its hook, Cart block, mini cart, classic checkout, Checkout block), button text, shared page title, sharing options.
- **Email**: From address and name, body template (`{cart_link}`, `{blogname}`, `{siteurl}`), emails per visitor per hour.
- **Saved carts**: My Account menu label, cart name field label.
- **Security**: captcha provider (reCAPTCHA v2 or Turnstile), site key and secret key.
- **Advanced**: replace or merge when loading, link expiry, Open Graph tags, delete data on uninstall.

## Translations

The plugin is translated on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/woo-save-and-share-cart/), which also builds the JavaScript (JSON) translations from the released files. `languages/wcssc.pot` is regenerated with `npm run i18n:pot` for reference and for sites that ship their own translations.
