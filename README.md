# Save and Share Cart for WooCommerce

Shoppers share their WooCommerce cart as a link (social networks, email, copy, the device share sheet) and logged-in customers save carts for later under **My Account > Saved carts**. The button works in the Cart, Checkout and Mini-Cart blocks as well as the classic cart, checkout and mini cart widget.

- [Pro add-on](#pro-add-on)
- [Requirements](#requirements)
- [Development](#development)
- [Architecture](#architecture)
- [Extending](#extending)
- [Backward compatibility with 2.x](#backward-compatibility-with-2x)
- [Settings](#settings)
- [Translations](#translations)

## Pro add-on

[Save and Share Cart Pro](https://sharecart.ankitgade.in/) is a paid add-on that turns cart links into a sales tool. Each feature is a module you switch on or off under **Save & Share Cart > Pro**:

| Module | What it does |
| --- | --- |
| [Cart builder](https://sharecart.ankitgade.in/features/cart-builder/) | Build carts for customers in the admin: products, quantities, coupons, a custom link, who can open it (anyone with the link, specific users, a password) and whether it can be changed. |
| [Coupon support](https://sharecart.ankitgade.in/features/coupon-support/) | Keeps the coupons of a shared or saved cart and applies them again when the cart is loaded, if they are still valid. |
| [Cart QR code](https://sharecart.ankitgade.in/features/cart-qr-code/) | A QR code of any cart link in the share dialog, My Account and the admin, downloadable as PNG or SVG in your colors. |
| [Email templates](https://sharecart.ankitgade.in/features/email-templates/) | Shared carts arrive as designed emails with your logo, colors and fonts, product images and prices, an "Add all to cart" button and a personal message. |

Pro needs this plugin, installed and active, and builds only on its public [add-on extension points](#add-on-extension-points). This plugin never depends on Pro: removing Pro, or letting its license expire, leaves carts, links and settings working as before.

Until Pro is installed, this plugin tells store managers about it in wp-admin, all from `Admin\Promotions\UpsellPrompts`: a "Get Pro" link and a "Pro features" link on the Plugins screen, a **Pro** tab under Save & Share Cart (Pro's own tab replaces it), one milestone notice at a time on the plugin's screens and the Plugins screen (first order from a shared cart, 50 shares, a month of use), a results card on the Overview tab, and teasers next to the features Pro extends (Email settings, share channels, the cart list). Shoppers never see any of it. Each notice and card can be closed, snoozed or turned off for good; after a user closes one, no other promotion shows to them for 7 days. Links go to the plugin's website with UTM tags; nothing is loaded from it or sent to it. Pro turns all of it off, and so do `define( 'WCSSC_DISABLE_PROMOTIONS', true );` and `add_filter( 'wcssc_show_promotions', '__return_false' );`.

[Documentation](https://sharecart.ankitgade.in/) · [Pricing](https://sharecart.ankitgade.in/pricing.html) (3-day trial, 7-day money-back guarantee)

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
  Contracts/                 Interfaces: CartRepository, EventStore, Channel, Placement, CaptchaVerifier, Hookable, ServiceProvider
  Domain/                    CartItem, Attribution (value objects), SharedCart (entity), Event, EventType, CartException
  Infrastructure/            PostType, PostTypeCartRepository, LegacyCartNormalizer, SettingsRepository,
                             WooCartGateway (wraps WC()->cart), RateLimiter, TokenGenerator, VisitorHasher
  Infrastructure/Database/   Schema (own tables, dbDelta) and TableEventStore (the only SQL on them)
  Application/               ShareCartService, SavedCartsService, LoadCartService, EmailCartService,
                             HumanVerification, Captcha/*, OrderAttribution
  Application/Analytics/     EventRecorder (hooks → events) and StatsService (read side)
  Channels/                  ChannelRegistry + UrlChannel / ActionChannel (Facebook, X, WhatsApp, email, copy, save...)
  Placements/                Where the button appears: classic cart/checkout, mini cart, Cart/Checkout blocks
  Blocks/                    WooCommerce Blocks IntegrationInterface (loads the inner block script)
  Http/                      wcssc/v2 REST controllers
  Frontend/                  Assets, ClientConfig, MountPoint, SharedCartPage, LoadCartHandler, AccountPage, Shortcode
  Admin/                     Save & Share Cart page (AdminMenu, AdminTabs, OverviewPage), cart boxes,
                             settings tab (SettingsSchema + SettingsPage), notices, list columns
  Domain/Prompts/            Admin prompts: Prompt, PromptContext, DismissPolicy, Dismissal, Conditions/*
  Application/Prompts/       PromptRegistry, PromptSelector, Dismissals, PromptActions, PromotionsGate, CampaignUrl
  Admin/Prompts/             NoticePlacement, SlotPlacement, PromptView, DismissLink (no-JS buttons), PromptContextFactory
  Admin/Promotions/          UpsellPrompts: the only code that mentions Pro
  Domain/Seen/, Application/Seen/, Admin/Seen/   "New" markers: SeenItems, SeenTracker, NewBadge
  Compat/                    2.x REST routes, wp/v2/wcssc-cart controller, WooCommerce feature declarations
  Install/                   Activation and versioned upgrades
  Maintenance/               Action Scheduler jobs: legacy cart migration, expired link clean-up,
                             daily stats rollup, raw event pruning
  Privacy/                   Personal data exporter and eraser
src/js/
  entries/frontend.js        Mounts buttons into .wcssc-mount elements (also ones added later by AJAX) and My Account
  entries/cart-blocks.js     registerCheckoutBlock() for the "Share Cart Button" inner block
  entries/blocks-editor.js   Editor registration of the inner block and the standalone "Share Cart" block
  entries/admin.js           Styles of Save & Share Cart
  entries/prompts.js         Admin prompt styles and their close, snooze and undo buttons (admin/prompts/)
  data/                      @wordpress/data store "wcssc/share": the dialog state machine
  api/                       fetch-based client for wcssc/v2 (no REST nonce for guests, so cached pages work)
  channels/                  Channel behaviours and icons; window.wcssc.registerChannel() for extensions
  components/                ShareButton, DialogHost (lazy-loads ShareDialog), views, SavedCarts
blocks/                      block.json of the inner block and the standalone block
templates/single-saved-cart.php   Shared cart page (overridable from the theme)
templates/admin/prompts/     Prompt views: notice, banner, card, line, popover (and parts/)
templates/admin/promotions/  The Pro tab shown until Pro is installed
assets/images/promotions/    Images of the promotions (bundled, never loaded from elsewhere)
```

### Request flows

- **Share**: the button opens the dialog → `POST wcssc/v2/share` → `ShareCartService` reads the session cart through `WooCartGateway`, returns the existing link for identical contents or stores a new `formed` cart with a random token. Customers get back any earlier link of theirs; guests only a link they shared in the same WooCommerce session (`Domain\GuestShares`), because every guest cart has the same owner.
- **Guest owner**: `Infrastructure\GuestAccount` manages the `wcssc_user` user. It only trusts a user it created (marked with `_wcssc_guest_account`, or the 2.x user: login `wcssc_user`, no email), never an account someone registered under that name. The user has no role and cannot sign in, use application passwords or reset its password. `Install\Upgrader` locks it down once per site (`wcssc_guest_account_secured`). When it replaces an untrusted user, it records it in `wcssc_former_guest_users` (user id → time), so the carts guests shared under that user still show as "Guest" in the admin; carts that user creates later show its name.
- **Open a link**: `/wcssc-cart/<token>/` → `SharedCartPage` renders the template with live prices. The token is the only way in: `Frontend\CartQueryGuard` turns other front-end cart queries (`?post_type=wcssc-cart`, `?p=<id>`, feeds) into a 404, and `wp/v2/wcssc-cart/<id>` answers only the owner or an editor.
- **Load**: `/wcssc-cart/<token>/?wcssc_load=1` → `LoadCartHandler` → `LoadCartService` replaces (or merges) the visitor's cart, skips unavailable products, redirects to the cart. No nonce, like WooCommerce's `?add-to-cart=`, so it works on cached pages.
- **Save**: `POST wcssc/v2/carts` (logged in) → a `publish` cart owned by the customer, listed by `GET wcssc/v2/carts` and deleted with `DELETE wcssc/v2/carts/<id>`.
- **Email**: `POST wcssc/v2/email` with the cart token. The body comes from the settings template, and the link is built on the server.

- **Attribution**: channel links carry `?via=<channel>` (and any `utm_*` tags pass through). The shared page copies them onto its load link, `LoadCartService` stores them in the WooCommerce session with the cart id, and `OrderAttribution` saves `_wcssc_source_cart` and `_wcssc_attribution` on the order.

### Activity data

Carts stay posts. Activity, which is written often and read in aggregate, has its own tables, created by `Install\Upgrader` through `Schema::maybe_install()` (versioned by the `wcssc_schema_version` option):

- `{prefix}wcssc_events`: one row per share, save, delete, view, load, email, order (paid, with the order total) and refund (negative amount). Columns: `cart_id`, `event_type`, `channel`, `user_id`, `visitor_hash`, `order_id`, `amount`, `currency`, `utm_source|medium|campaign`, `meta` (JSON), `created_at` (UTC).
- `{prefix}wcssc_stats_daily`: totals per day, cart, type, channel and currency. `StatsRollup` (hourly) fills in finished days; reports read those from here and today from the raw events, so totals are always complete. `EventsPruner` (daily) deletes raw events after 365 days (`wcssc_events_retention_days`, minimum 30) once they are rolled up.

Days are **store days**: midnight to midnight in the time zone of Settings > General (since 3.2.0; earlier versions used UTC days). `Application\Analytics\StoreDays` wraps WordPress's date functions (`wp_timezone()`, `wp_date()`, `get_gmt_from_date()`, `get_date_from_gmt()`) to turn store days into the UTC instants that SQL compares `created_at` with. Raw events are grouped by store day with a constant UTC offset per DST segment (`StoreDays::segments()`), so MySQL's time zone tables are not needed.

`Maintenance\StatsTimezoneSync` stores the time zone the daily totals were counted in (`wcssc_stats_timezone`). When the setting changes, or on the first request after updating from a version that counted UTC days, it moves the rolled-until marker (`wcssc_stats_rolled_until`) back to the oldest raw event, so reports read those days from the raw events in the new time zone straight away; queues the rollup, which recounts them in batches of 31 days; and fires `wcssc_stats_timezone_changed`. Days older than the oldest raw event keep the time zone they were counted in.

No IP address is stored: `visitor_hash` is an HMAC of IP and user agent with a key that is replaced every day. Recording can be turned off (Advanced > Activity). Activity is included in the personal data export, and erasure unlinks the user. `EventRecorder` only listens to the plugin's own hooks; reports read through `StatsService` and `GET wcssc/v2/stats` / `wcssc/v2/stats/events` (store managers).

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

Actions: `wcssc_admin_slot`, `wcssc_loaded`, `wcssc_cart_shared`, `wcssc_cart_saved`, `wcssc_cart_deleted`, `wcssc_cart_viewed`, `wcssc_before_load_cart`, `wcssc_cart_loaded`, `wcssc_cart_emailed`, `wcssc_order_attributed`, `wcssc_event_recorded`, `wcssc_before_shared_cart`, `wcssc_after_shared_cart_items`, `wcssc_after_shared_cart`, `wcssc_upgraded`.
Filters: `wcssc_prompts`, `wcssc_show_promotions`, `wcssc_campaign_url`, `wcssc_prompt_screens`, `wcssc_client_config`, `wcssc_share_email`, `wcssc_captcha_verifier`, `wcssc_shared_cart_template`, `wcssc_shared_cart_hidden_blocks`, `wcssc_open_graph_image`, `wcssc_link_preview_title`, `wcssc_link_preview_description`, `wcssc_load_cart_redirect`, `wcssc_rate_limit_enabled`, `wcssc_enable_legacy_rest_routes`, plus the 2.x filters below.

### Add-on extension points

Everything below works without any UI of its own in the free plugin. `tests/fixtures/wcssc-extension-example.php` uses each one (copy it to `mu-plugins` to try them).

- **Compatibility**: check `Ankit\WCSSC\Plugin::API_VERSION` (currently `1`) before hooking in; it only changes when something add-ons rely on breaks. `Plugin::API_REVISION` (currently `8`) goes up when backward-compatible extension points are added: revision 1 added restricted carts, `wcssc_reuse_shared_cart`, `wcssc_load_cart_mode` and `wcssc_cart_expires`; revision 2 added `wcssc_cart_display_title` and `wcssc_cart_edit_show_description`; revision 3 added `wcssc_frontend_extension_scripts`, the `wcssc.ready` action, page-wide channel behaviours and `wcssc.savedCart.actions`; revision 4 added `wcssc_structured_data`, `wcssc_structured_data_product`, `wcssc_shared_cart_summary` and `wcssc_bot_user_agents`; revision 5 added `wcssc_email_fields` and the `$fields` argument of `wcssc_share_email`; revision 6 added admin prompts (`wcssc_prompts`, `wcssc_admin_slot`, `wcssc_show_promotions`, `wcssc_campaign_url`, `wcssc_prompt_screens`, the `wcssc_slot` settings field type and `wcssc/v2/prompts/<id>/dismiss`) and "new" markers (`SeenTracker`, `NewBadge`, the `new_until_seen` tab option, `HasSeen`/`Not` conditions, `data-wcssc-mark-seen` and `wcssc/v2/seen/<key>`); revision 7 (3.1.3) moved the Share Cart page to its own top-level menu, Save & Share Cart, with the screen id `toplevel_page_wcssc` (`Domain\AdminScreens::PAGE`; the old `woocommerce_page_wcssc` still matches in `OnScreens` and `wcssc_prompt_screens`) and the tabs of `wcssc_admin_tabs` as submenu items; revision 8 (3.2.0) counts activity in store days and added the UTM group-by fields, `StatsService::today()`, `timezone()`, `store_days()` and `oldest_day()`, the `StoreDays` service and `wcssc_stats_timezone_changed`.
- **Data on carts**: `SharedCart::attribute( $key )` / `with_attribute( $key, $value )` (immutable; save the copy through `CartRepository`). Stored in the `wcssc_attributes` meta. Use namespaced keys such as `myaddon.expires_at`. `wcssc_prepare_cart( $cart, 'share'|'save' )` filters a new cart before it is stored.
- **Access and loading**: `wcssc_cart_access( true|WP_Error, $cart, 'view'|'load' )` blocks a link (expiry, usage limits, passwords); `wcssc_cart_access_denied_content( $html, $error, $cart )` replaces what the visitor sees. A cart with the attribute `SharedCart::ATTRIBUTE_RESTRICTED` (`wcssc.restricted`) is *restricted*: `wcssc_cart_access` starts with a `wcssc_cart_restricted` error and a callback must return `true` to grant access, so the cart stays closed if the extension that restricted it is turned off. `wcssc_load_cart_items( $items, $cart )` changes the lines that are added; `wcssc_load_cart_mode( 'replace'|'merge', $cart )` overrides the load mode setting for one cart; `wcssc_before_load_cart` / `wcssc_cart_loaded` run around the load.
- **Lifetime and reuse**: `wcssc_cart_expires( true, $cart )` returns false to keep an old shared link when link expiry is on. `wcssc_reuse_shared_cart( $reuse, $existing, $user_id )` decides whether sharing a cart with the same contents returns the existing link (default: yes, except for restricted carts).
- **URLs and output**: `wcssc_cart_display_title( $title, $cart )` changes the title shown for a cart (page heading, link preview `{title}`, REST responses; shared links use the configured title by default), `wcssc_cart_url( $url, $cart )` (short links), `wcssc_rest_cart_response( $payload, $cart )`, `wcssc_shared_cart_template_vars( $vars, $cart )` (available as `$template_vars`), `wcssc_shared_cart_summary( $summary, $preview )` (the one-sentence caption of the product table, `$summary` in the template). In JavaScript: `wp.hooks` filters `wcssc.shareUrl( url, channelId, cart )` and `wcssc.dialog.views` (`{ id: { title, Component } }`, open with `wp.data.dispatch( 'wcssc/share' ).setView( id )`).
- **Structured data**: cart pages print a JSON-LD graph in the head (`Frontend\StructuredData`, built by the pure `Application\StructuredData\CartSchemaBuilder`): `WebSite`, `WebPage`, the cart as a `ProductCollection` (each line a `TypeAndQuantityNode` in `includesObject`, an `Offer` for the estimated total and an `AddAction` with the load URL) and one `Product` per product (`@id` `<permalink>#product` as in WooCommerce's own structured data, `Offer`, `isVariantOf` for variations). Nothing about who shared the cart or when; deleted products are left out and products without a public page get no URL. `wcssc_structured_data_product( $node, $line, $cart )` changes or (with `[]`) removes a product, `wcssc_structured_data( $document, $cart, $preview )` changes the document or (with `[]`) prints none. Cart pages stay `noindex`: this is for assistants, shopping agents and link previews that open a link, not for search results. `wcssc_bot_user_agents( $pattern )` lists the crawlers, link previews and AI assistants whose visits are not counted as views.
- **Front-end scripts**: `wcssc_frontend_extension_scripts( $handles, 'classic'|'blocks' )` loads registered add-on scripts wherever the share UI is (classic placements and My Account, or the Cart/Checkout blocks), after the plugin's bundle, with a style of the same handle. Register them on `init` at priority 9 or lower. Channel behaviours are shared by every bundle of the page; `window.wcssc.registerChannel` exists once the plugin's bundle ran, which fires the `wp.hooks` action `wcssc.ready( api )` (once per page), so register with `window.wcssc?.registerChannel ? init( window.wcssc ) : addAction( 'wcssc.ready', 'my-plugin', init )`. `wcssc.savedCart.actions( actions, cart )` adds buttons to a row of My Account > Saved carts (`[ { id, render: ( cart ) => element } ]`).
- **Email form**: `wcssc_email_fields( $fields )` adds fields to the share dialog's Email form after the recipient and subject, keyed by id: `label`, `type` (`text` or `textarea`), `required`, `max_length` (at most 2000), `placeholder`, `help`, `sanitize( $value )` and `validate( $value, $values )` (return `true`, a message or a `WP_Error`). The form draws them from the front-end configuration (`emailFields`), the email endpoint takes them as `fields`, and `Application\EmailFields` cleans and checks them on the server (plain text, unknown keys dropped). The values reach `wcssc_share_email( $email, $cart, $fields )` as its third argument. In JavaScript, `wcssc.emailForm.fields( fields )` changes what is drawn.
- **Analytics**: add types with `wcssc_event_types` (and labels with `wcssc_event_type_labels`), record with `wcssc()->get( EventRecorder::class )->record( Event::create( 'my_type', $cart_id ) )`, read with `wcssc()->get( StatsService::class )->totals( $from, $to, [ 'day', 'channel' ], [ 'types' => [ 'order' ] ] )`. Days are store days; group by `utm_source`, `utm_medium` or `utm_campaign` too (`EventStore::RAW_ONLY_FIELDS`: read from raw events, so limited to the retention period). `StatsService::today()`, `timezone()`, `oldest_day()` and `store_days()` (the `StoreDays` calendar, for add-ons that query by store day) help add-ons count the same days. `wcssc_stats_timezone_changed( $new, $previous )` fires when the daily totals are queued for a recount in a new time zone, so add-ons can rebuild data of their own. `wcssc_record_event( $record, $event )` skips events; `wcssc_event_recorded( $event )` forwards them.
- **Admin**: `wcssc_admin_tabs` adds tabs to Save & Share Cart (`label` plus a `url` or a `render` callback), each also listed as a submenu item of the menu. The page's screen id is `toplevel_page_wcssc` (`Domain\AdminScreens::PAGE`); the id from before 3.1.3, `woocommerce_page_wcssc`, still matches in `OnScreens` and `wcssc_prompt_screens`, but code that compares `get_current_screen()->id` itself should accept both; `wcssc_admin_capability` changes who can open it; `wcssc_cart_list_columns` and `wcssc_cart_row_actions` extend the cart list; `wcssc_settings_sections` adds settings sections whose fields come from `wcssc_settings_fields_{section}`.
- **Admin prompts**: notices and teasers in wp-admin, each a `Domain\Prompts\Prompt`: `id`, `placement` (`notice` or a slot), `view` (`notice`, `banner`, `card`, `line` or `popover`), `data` for the view (`eyebrow`, `title`, `text` with a little HTML, `note`, `chip`, `image`, `image_alt`, `trigger` and `after` for popovers, `close_label`, `confirm` for an Undo line, and `actions`: `label` with a `url`, or with `action` `close`/`snooze`/`forever` and `days`; `style` `primary`, `teal`, `link`, `secondary` or `muted`; a text value may be a `Closure` run when shown), `conditions` (all must pass; cheap ones first), `dismiss` (a `DismissPolicy`, days, `'forever'` or none), `priority` and `promotional`. Add, change or remove them with `wcssc_prompts( $prompts )` (a `Prompt` or an array for `Prompt::from_array()`). Conditions implement `Contracts\PromptCondition`; built in: `MinEventCount( $type, $min, $days )`, `InstalledForDays( $days )` (from the `wcssc_installed_at` option), `OnScreens( $screen_ids )`, `UserCan( $capability )`, `AllOf`, `AnyOf`. `Application\Prompts\PromptSelector` picks, per placement, prompts whose conditions pass and that the user has not closed, highest priority first; at most one notice per page. Promotional prompts show only to users with the Share Cart capability and never when `wcssc_show_promotions` returns false or `WCSSC_DISABLE_PROMOTIONS` is true; after a user closes any of them, none shows to them for 7 days. Spots: `notice` (admin notices), and the slots `overview`, `carts-list`, `email-settings` and `share-channels`; screens add slots with `do_action( 'wcssc_admin_slot', $slot )` or a settings field `array( 'type' => 'wcssc_slot', 'id' => …, 'slot' => …, 'is_option' => false )`, and list their screen id in `wcssc_prompt_screens` so the styles load in the head. Closing is stored per user in the `wcssc_dismissed_prompts` meta by `Application\Prompts\Dismissals` (`dismiss`, `snooze`, `forever`, `undo`, `is_hidden`); buttons post to `wcssc/v2/prompts/<id>/dismiss` (`action`, `days`) and fall back to a nonce link to `admin-post.php` without JavaScript. `wcssc_campaign_url( $url, $path, $medium, $content )` changes links to the plugin's website.
- **"New" markers**: `Application\Seen\SeenTracker` remembers per user that they have seen something (`has_seen`, `mark_seen` (true only the first time), `seen_at`, `forget`), stored in the `wcssc_seen` user meta through `Contracts\SeenStore`; keys follow `Domain\Identifier` (lower-case letters, digits, `-`, `_`, up to 64), so namespace yours (`myaddon-reports-tab`). Building blocks: `Admin\Seen\NewBadge::html()` prints the red dot (WordPress alert red `#d63638`, with "New" for screen readers); a tab of `wcssc_admin_tabs` with `new_until_seen => $key` shows the dot (and its submenu item under Save & Share Cart the same dot) until the user opens it (`AdminTabs::mark_visited()` runs before the tab bar of the tab's own page); the prompt conditions `HasSeen( $key )` and `Not( … )` show a prompt until, or once, something was seen; in the admin, an element with `data-wcssc-mark-seen="key"` records the key when clicked (`POST wcssc/v2/seen/<key>`, the `wcssc-prompts` script) and removes the dots inside it. The free plugin's Pro tab uses `new_until_seen => 'pro-tab'`, and the Save & Share Cart menu item shows the same dot until the user first opens one of its screens (`AdminMenu::MENU_SEEN_KEY`, `admin-menu`).
- **Cart edit screen**: carts use the classic edit screen (no block editor). Its boxes come from `Admin\CartBoxes`: `wcssc_cart_edit_boxes( $boxes, ?SharedCart $cart, $post )` adds, replaces or removes boxes (`title`, `render( ?SharedCart $cart, WP_Post $post )`, `context`, `priority`, `capability`), e.g. swap the read-only `wcssc-cart-products` box for an editor. `wcssc_cart_edit_hidden_core_boxes` lists the core boxes hidden there (status, slug, author: they could break a link). `wcssc_cart_edit_show_description( $show, $post )` shows the description field for carts that have none by default (shared links). `wcssc_cart_products_box_after( $cart, $preview )` appends to the products box. Previews come from `Application\Preview\CartPreviewBuilder::build( CartItem[] )` (works for carts not stored yet), which reads products through `Contracts\ProductCatalog`; `wcssc_product_summary( $summary, $item, $product )` changes what a line shows.

## Backward compatibility with 2.x

Kept unchanged: the main file name, text domain `wcssc`, post type `wcssc-cart` and its rewrite slug (shared links keep working), statuses `formed`/`publish`, meta `wcssc_cart_data`/`wcssc_cart_hash`, the `wcssc_user` guest owner, every option name, the `saved-carts` account endpoint and `#saved-carts-table`, the `single-saved-cart.php` theme override (template variables `$cart`, `$load_url`, `$content`), the `wcssc/v1` REST routes and `wp/v2/wcssc-cart`, and the filters `wcssc_post_type_labels`, `wcssc_post_type_args`, `wcssc_post_type_supports`, `wcssc_settings_fields_general|email|save_cart` and `wcssc_enqueue_scripts`.

`Install\Upgrader` runs on every request (cheaply) because activation hooks do not run on automatic updates. 2.x carts stored raw WooCommerce `cart_contents` with serialized `WC_Product` objects. They are converted to the 3.x format (`wcssc_schema` = 2) when first read, and in the background by an Action Scheduler job.

## Settings

WooCommerce > Settings > Share Cart:

- **General**: where the button appears (classic cart and its hook, Cart block, mini cart, classic checkout, Checkout block), button text, shared page title, sharing options.
- **Email**: From address and name, body template (`{cart_link}`, `{blogname}`, `{siteurl}`), emails per visitor per hour.
- **Saved carts**: My Account menu label, cart name field label.
- **Security**: captcha provider (reCAPTCHA v2 or Turnstile), site key and secret key.
- **Advanced**: replace or merge when loading, link expiry, Open Graph tags the default preview image (at least 1200 × 630, cropped in the media library), the preview title and description templates (`{title}`, `{products}`, `{count}`, `{site}`; automatic when empty), structured data (JSON-LD) on cart pages, activity recording, delete data on uninstall.

The **Save & Share Cart** admin menu (its own top-level menu since 3.1.3; before that WooCommerce > Share Cart) opens a page with three tabs: **Overview** (last 30 days: links shared and opened, carts loaded, orders and revenue, top carts, recent activity), **Carts** (the cart list) and **Settings** (the settings tab above). A cart's edit screen shows its products and its activity. The tabs are also the menu's submenu items, and the settings stay a WooCommerce settings tab (WooCommerce > Settings > Share Cart), reached from the Settings tab or submenu item.

## Translations

The plugin is translated on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/woo-save-and-share-cart/), which also builds the JavaScript (JSON) translations from the released files. `languages/wcssc.pot` is regenerated with `npm run i18n:pot` for reference and for sites that ship their own translations.
