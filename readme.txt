=== Save and Share Cart for WooCommerce ===
Contributors: wpgurudev
Donate link: https://ankitgade.in
Tags: share cart, save cart, cart link, save for later, woocommerce
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.1.3
WC requires at least: 8.3
WC tested up to: 11.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Shoppers share their WooCommerce cart as a link (WhatsApp, email, social) and save carts for later. Works with Cart, Checkout and Mini-Cart blocks.

== Description ==

**Save and Share Cart for WooCommerce** adds a **Share cart** button to your store. Shoppers send their whole cart as one link on WhatsApp, by email, on Facebook, X, Telegram or LinkedIn, and logged-in customers **save carts for later** in My Account.

**Turn a cart into a link.** Whoever opens a shared cart link sees the same products with today's prices and adds them all to their own cart in one click.

https://www.youtube.com/watch?v=A17-JRApit8

Logged-in customers can also **save carts** with a name and a note, and come back to them from My Account, like a wish list of whole carts.

It works out of the box with the WooCommerce **Cart and Checkout blocks** (the default since WooCommerce 8.3), the **Mini-Cart block** and the classic cart, checkout and mini cart widget. No page editing needed: activate the plugin and the button is there.

> **New: Save and Share Cart Pro.** Build carts for your customers, keep coupons in shared links, print cart QR codes and send beautifully designed cart emails. [Explore Pro features](https://sharecart.ankitgade.in/) · [Pricing](https://sharecart.ankitgade.in/pricing.html)

= How it works =

1. A shopper fills their cart and presses **Share cart**.
2. They copy the link or share it on WhatsApp, Facebook, X, Telegram, LinkedIn, by email or through their phone's share sheet.
3. The person who opens the link sees the products, prices and stock, and presses **Add these products to my cart**.
4. They go straight to the cart, ready to check out.

= Sharing =

* **Many ways to share:** Facebook, X (Twitter), WhatsApp, Telegram, LinkedIn, email, copy link and the device's own share sheet. Turn each one on or off.
* **Email the cart** from your store, with your own sender name, address and message.
* **One link per cart:** sharing the same cart again returns the same link.
* **Link previews:** shared links show a title and product image in chats and social posts (Open Graph). Choose your own preview image instead of the product image, cropped to 1200 × 630 pixels in the media library.
* **Structured data:** cart pages describe their products, quantities, prices and availability in schema.org markup (JSON-LD), so AI assistants, shopping agents and link previews understand a cart link. Cart pages stay hidden from search engines.
* **Variable products** keep the chosen size, color and other options.

= Saved carts =

* Logged-in customers name and save a cart, with an optional note.
* Saved carts are listed under **My Account > Saved carts**, where customers can add them back to their cart, copy their link or delete them.
* Rename the menu item and the cart name field to suit your store.

= Fits your store =

* **Cart, Checkout and Mini-Cart blocks**, plus the classic cart, checkout and mini cart widget. Choose where the button appears.
* In the Cart and Checkout blocks the button is a block of its own: move it within the order summary in the Site Editor.
* Place the button anywhere else with the **Share Cart block** or the `[wcssc_share_cart]` shortcode.
* **Shared cart pages** use your theme, show live prices and stock, and are kept out of search engines.
* **Works with page caching:** "Add to my cart" links work on cached pages, and products that are no longer for sale are skipped with a notice.
* Choose whether a shared cart **replaces** or is **added to** the visitor's cart.
* Lightweight: the plugin loads its scripts only where a button is shown, and nothing from external CDNs.
* Compatible with **High-Performance Order Storage (HPOS)** and translation ready.

= See what sharing brings in =

The **Save & Share Cart** page shows the last 30 days at a glance:

* links shared and opened, carts added to a cart, orders and revenue from shared carts;
* the top carts and the latest activity;
* the channel each link was shared through (WhatsApp, email…) and any UTM tags, so orders can be traced back to them.

Each cart's edit screen lists its products and its own activity.

= Security and privacy =

* Optional bot protection with **Google reCAPTCHA v2** or **Cloudflare Turnstile**, verified on the server.
* Emails are rate limited per visitor.
* Links use random tokens, so carts cannot be guessed.
* **No IP addresses are stored.** Visitors are counted with an anonymous id that changes every day. Activity recording can be turned off.
* Saved carts and activity are included in the WordPress **personal data export and erase** tools.
* Optionally delete old share links automatically, and all plugin data when the plugin is deleted.

= Go further with Save and Share Cart Pro =

Everything above is free, with no limits on carts, links or shoppers. When you want to sell more with cart links, **[Save and Share Cart Pro](https://sharecart.ankitgade.in/)** adds four modules. Switch each one on or off under **Save & Share Cart > Pro**: a module that is off does not load at all.

**🛒 Cart builder: carts made by your team**

Build a cart in the admin and send the link: products and variations, quantities, coupons, your own name and description, and a custom link. Decide who can open it (anyone with the link, specific customers, or a password) and whether shoppers may change it or must buy it as it is. Perfect for quotes, B2B orders, bundles, "starter kits" and private offers. [Cart builder docs](https://sharecart.ankitgade.in/features/cart-builder/)

**🏷️ Coupon support: discounts that travel with the link**

Coupons applied to a cart are kept when it is shared or saved, and applied again when the cart is loaded, with all of WooCommerce's coupon rules checked. Share a cart with a discount already in it. [Coupon support docs](https://sharecart.ankitgade.in/features/coupon-support/)

**📱 Cart QR codes: from print to cart in one scan**

A QR code of any cart link in the share dialog, in My Account > Saved carts and in the admin. Download it as PNG or SVG in your colors and put it on flyers, packaging, invoices or a shop counter. [Cart QR code docs](https://sharecart.ankitgade.in/features/cart-qr-code/)

**✉️ Email templates: cart emails that sell**

Turn the plain "email this cart" message into a designed email with your logo, colors and fonts, product images and prices, one **Add all to cart** button and a personal message from the sender. Choose from four designs (Classic, Showcase, Personal Note and Bold) and check them in a live preview. [Email templates docs](https://sharecart.ankitgade.in/features/email-templates/)

**Why Pro?**

* One plan with every feature, for 1, 5 or unlimited websites. Local development sites do not count.
* 3-day trial and 7-day money-back guarantee.
* Email support and updates while your license is active.
* Built on this plugin: your carts, links and settings stay where they are, and the free plugin keeps working on its own if you ever remove Pro.

[Read the Pro documentation](https://sharecart.ankitgade.in/) · [See pricing](https://sharecart.ankitgade.in/pricing.html)

= Upgrading from 2.x =

Version 3 is a complete rewrite that keeps everything you already have: links shared years ago still open, and saved carts, settings, template overrides and REST routes keep working. Stored carts are converted to a lighter format in the background.

= For developers =

Add share channels and button placements, attach your own data to carts, control who can open a link, add tabs to the Share Cart admin page and record your own activity types. See the [developer documentation on GitHub](https://github.com/ankitrox/share-cart/blob/master/README.md).

== Use cases ==

* **Get a second opinion:** a shopper sends their cart to a partner, friend or family member before buying.
* **Gift lists and group orders:** someone puts together a list of products and shares it, and others buy from it.
* **Customer support:** a shopper shares their cart so your team sees exactly what they have. Or your team builds a cart and sends the link to the customer.
* **Sales and quotes:** your staff prepare a cart for a business customer, who checks out in one click. With [Pro's Cart builder](https://sharecart.ankitgade.in/features/cart-builder/) they build it in the admin, add coupons and lock it to that customer.
* **Bundles in marketing:** put a ready-made cart link in a newsletter, social post or ad ("Everything you need for your first aquarium") so customers add the whole set at once.
* **Influencers and creators:** creators share their favourite products as one cart, and the UTM tags show which links brought in orders.
* **Print and in-store:** with [Pro's QR codes](https://sharecart.ankitgade.in/features/cart-qr-code/), put a cart on a flyer, a package insert or a counter sign, and shoppers scan it straight into their cart.
* **Shop now, buy later:** customers save carts for the next payday, a recurring order or a project, like a wish list.

== Installation ==

= Automatic installation =

1. In your WordPress admin, go to **Plugins > Add New Plugin**.
2. Search for "Save and Share Cart for WooCommerce", then press **Install Now** and **Activate**.

= Manual installation =

1. Download the plugin and upload the `woo-save-and-share-cart` folder to `wp-content/plugins/`.
2. Activate it under **Plugins**.

= Getting started =

WooCommerce must be installed and active.

1. Go to **WooCommerce > Settings > Share Cart**.
2. Under **General**, choose where the button appears and which sharing options shoppers get.
3. Under **Email**, set the sender and the message, if you enabled email sharing.
4. Optionally, turn on a captcha under **Security**.

The button appears in the Cart block, the classic cart page and the mini cart straight away. To move it inside the Cart block, edit the cart page in the Site Editor: it is the **Share Cart Button** block in the order summary.

= Adding Pro (optional) =

1. Get [Save and Share Cart Pro](https://sharecart.ankitgade.in/pricing.html) and download the Pro zip from your purchase email or customer account.
2. Keep this plugin installed and active, then upload the Pro zip under **Plugins > Add New Plugin > Upload Plugin** and activate it.
3. Enter your license key, then switch modules on under **Save & Share Cart > Pro**.

See the [Pro documentation](https://sharecart.ankitgade.in/) for each feature.

== Frequently Asked Questions ==

= How do shoppers share their WooCommerce cart? =

They press **Share cart** on the cart page, in the mini cart or at checkout, then copy the link or send it on WhatsApp, by email, on Facebook, X, Telegram or LinkedIn, or through their phone's share sheet. The cart link opens a page with the same products and an **Add these products to my cart** button.

= Can customers save their cart for later? =

Yes. Logged-in customers save a cart with a name and an optional note, and find it again under **My Account > Saved carts**, where they add it back to their cart in one click. It works like a wish list for whole carts.

= Can I make a link that adds several products to the cart at once? =

Yes. Fill a cart with the products and quantities you want, press **Share cart** and copy the link. Anyone who opens it adds all of those products to their cart in one click. Use it in newsletters, social posts, ads or customer support replies. With [Pro's Cart builder](https://sharecart.ankitgade.in/features/cart-builder/) you build these carts in the admin instead.

= Does it work with the Cart and Checkout blocks? =

Yes. The button is added to the Cart block automatically, and you can also show it in the Checkout block, the Mini-Cart block, the classic cart and checkout pages and the classic mini cart widget. Choose under WooCommerce > Settings > Share Cart > General > Show the button in.

= The button does not show up. What should I check? =

Make sure the place you are looking at (for example "Cart block" or "Classic cart page") is selected under **Show the button in**, and that at least one sharing option is enabled. If your store is in WooCommerce "Coming soon" mode, store pages are hidden from visitors.

= Can I put the button somewhere else? =

Yes. Add the **Share Cart** block in the editor, or use the `[wcssc_share_cart]` shortcode. To show a text link instead of a button, use `[wcssc_share_cart variant="link"]`.

= Do shoppers need an account? =

No. Anyone can share a cart. Saving carts to My Account needs a logged-in customer.

= Where do customers find their saved carts? =

Under **My Account > Saved carts**. The **Save cart** option must be enabled under General > Sharing options. You can rename the menu item under Saved carts.

= What happens when someone opens a shared link? =

They see the products with current prices and stock, and a button to add them all to their cart. If a product is no longer for sale it is skipped, and the shopper is told. By default the shared products replace their cart; under Advanced you can add them to the cart instead.

= Are coupons shared too? =

Not in the free plugin. A shared cart contains the products, quantities and chosen options, and prices always come from your store when the link is opened. The [Coupon support](https://sharecart.ankitgade.in/features/coupon-support/) module of Save and Share Cart Pro keeps a cart's coupons with its link and applies them again when it is loaded, if they are still valid.

= Do old links keep working after I update from version 2? =

Yes. Links, saved carts and settings from 2.x keep working, and so do theme overrides of `single-saved-cart.php`.

= Can share links expire? =

Yes. Under **Advanced > Delete shared links after (days)**, links older than the number of days you set are deleted every day. Carts that customers saved are never deleted. Leave it at 0 to keep links forever.

= How do I stop bots from abusing the share and email features? =

Emails are rate limited per visitor (Email > Emails per visitor per hour). You can also turn on Google reCAPTCHA v2 or Cloudflare Turnstile under **Security**. Enter both the site key and the secret key, so answers are checked on the server.

= Emails are not being sent. What can I do? =

The plugin sends emails with WordPress, like WooCommerce does. If other store emails do not arrive either, install an SMTP plugin. Also check that the email body under **Email** contains `{cart_link}`.

= Can I see which shared carts led to orders? =

Yes. **Save & Share Cart** shows how many links were shared and opened, how many carts were loaded, and the orders and revenue that came from shared carts, along with the top carts and recent activity.

= Does the plugin store personal data? =

Saved carts belong to the customer who saved them. Activity records do not include IP addresses or email recipients: visitors are counted with an anonymous id that changes daily. Both are included in the WordPress personal data export and erase tools, and activity recording can be turned off under Advanced.

= Does it work with page caching? =

Yes. Share buttons and "Add to my cart" links work on cached pages.

= Can I change how the shared cart page looks? =

Yes. Copy `templates/single-saved-cart.php` from the plugin to `yourtheme/woocommerce/single-saved-cart.php` and edit the copy. You can also change the page title under General.

= Is it compatible with HPOS? =

Yes. The plugin supports WooCommerce High-Performance Order Storage.

= What happens to my data if I delete the plugin? =

It is kept, so nothing is lost if you reinstall. To remove all carts, activity and settings, tick **Advanced > Uninstall** before deleting the plugin.

= Is there a Pro version? =

Yes. [Save and Share Cart Pro](https://sharecart.ankitgade.in/) is a paid add-on with a Cart builder, Coupon support, Cart QR codes and Email templates. Everything described above stays free, and this plugin works fully without Pro.

= Do I need the free plugin to use Pro? =

Yes. Pro adds features to this plugin, so keep both installed and active. If you remove Pro or your license expires, the Pro modules switch off, and this plugin, your saved carts and your shared links keep working.

= Where can I find the Pro documentation and pricing? =

The documentation for every Pro feature is at [sharecart.ankitgade.in](https://sharecart.ankitgade.in/), and plans are on the [pricing page](https://sharecart.ankitgade.in/pricing.html). Pro has a 3-day trial and a 7-day money-back guarantee.

= Can I hide the notes about Pro? =

Yes. Close a note, choose "Remind me in 30 days", or choose "Don't show again". To turn them all off for every user, add `define( 'WCSSC_DISABLE_PROMOTIONS', true );` to wp-config.php, or `add_filter( 'wcssc_show_promotions', '__return_false' );` to your theme or a plugin. They also go away once Pro is installed. Shoppers never see them, and the plugin sends nothing to our website: links to it only carry UTM tags.

= Where do I get support? =

For the free plugin, ask in the [support forum](https://wordpress.org/support/plugin/woo-save-and-share-cart/). Pro customers get email support at contact@ankitgade.in while their license is active.

= How do I translate the plugin? =

Help translate it on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/woo-save-and-share-cart/).

== External services ==

The plugin only contacts other services in the cases below.

**Google reCAPTCHA** (only if you select it under Security). The reCAPTCHA script is loaded from google.com in the share dialog. When a visitor shares or emails a cart, the captcha answer, the visitor's IP address and your secret key are sent to Google to check the answer. [Terms of service](https://policies.google.com/terms), [privacy policy](https://policies.google.com/privacy).

**Cloudflare Turnstile** (only if you select it under Security). The Turnstile script is loaded from challenges.cloudflare.com in the share dialog. When a visitor shares or emails a cart, the captcha answer, the visitor's IP address and your secret key are sent to Cloudflare to check the answer. [Terms of service](https://www.cloudflare.com/website-terms/), [privacy policy](https://www.cloudflare.com/privacypolicy/).

**Social networks and messaging apps.** When a shopper chooses Facebook, X, WhatsApp, Telegram or LinkedIn, the plugin opens that service's share page with the cart link, in the shopper's browser. Nothing is sent before the shopper chooses one. Each service's own terms and privacy policy apply: [Facebook](https://www.facebook.com/privacy/policy/), [X](https://x.com/en/privacy), [WhatsApp](https://www.whatsapp.com/legal/privacy-policy), [Telegram](https://telegram.org/privacy), [LinkedIn](https://www.linkedin.com/legal/privacy-policy).

== Screenshots ==

1. General settings: where the button appears, button text and sharing options.
2. Email settings: sender, message and rate limit.
3. Saved cart settings.
4. The Share cart button in the Cart block.
5. The share dialog with the link, sharing options and Save cart.
6. Save & Share Cart overview: links shared and opened, carts loaded, orders and revenue.
7. Emailing a cart from the share dialog.
8. Saving a cart with a name and a note.

== Changelog ==

= 3.2.0 =

* Changed: activity totals now follow your store's time zone (Settings > General), so "today" starts at your local midnight. The Overview shows the dates and the time zone its numbers cover. Overview numbers may shift slightly once after the update, while past days are recounted in the background.
* Developers: activity totals can be grouped by UTM source, medium and campaign. `StatsService::today()`, `timezone()`, `store_days()` and `oldest_day()`, and the `wcssc_stats_timezone_changed` action. `Plugin::API_REVISION` is now 8.

= 3.1.3 =

* Changed: Share Cart moved from the WooCommerce menu to its own menu, Save & Share Cart, with Overview, Carts, Settings and Pro as submenu items. Its pages, links, bookmarks and settings are unchanged, and the settings stay under WooCommerce > Settings > Share Cart. A red dot marks the new menu for each store manager until they first open it, and the submenu item of a tab marked new (such as Pro) until they open that tab.
* Developers: the Share Cart page's screen id is now `toplevel_page_wcssc` (`AdminScreens::PAGE`). The old id, `woocommerce_page_wcssc`, still matches in the `OnScreens` prompt condition and the `wcssc_prompt_screens` filter; code that compares `get_current_screen()->id` itself should accept both. `Plugin::API_REVISION` is now 7.

= 3.1.2 =

* New: a Pro tab under WooCommerce > Share Cart and short notes next to the features Save and Share Cart Pro extends, shown to store managers only until Pro is installed. Every notice can be closed, snoozed or turned off for good, and none appears on your store's pages.
* New: results card on the Overview tab once shared carts bring in orders.
* New: a dot marks the Pro tab as new for each store manager until they open it.
* Developers: admin prompts: `wcssc_prompts` adds notices and teasers with conditions and dismiss rules, `wcssc_admin_slot` and the `wcssc_slot` settings field add spots for them, and `wcssc/v2/prompts/<id>/dismiss` stores a user's choice. `wcssc_show_promotions` (or the `WCSSC_DISABLE_PROMOTIONS` constant) turns all promotions off; `wcssc_campaign_url` changes their links. "New" markers: `SeenTracker` remembers per user what they have seen, tabs take `new_until_seen`, prompts take the `HasSeen` and `Not` conditions, and `wcssc/v2/seen/<key>` records a key. `Plugin::API_REVISION` is now 6.

= 3.1.1 =

* New: cart pages describe their products, quantities, prices and availability in schema.org structured data (JSON-LD), so AI assistants, shopping agents and link previews understand a cart link. Cart pages stay hidden from search engines. Turn it off under Share Cart > Advanced > Structured data.
* New: link previews in Slack, Discord and similar apps show the number of items and the estimated total of a cart.
* Improvement: shared cart pages have a canonical link without the channel and UTM tags of a visit.
* Improvement: the product table of a cart page has a one-sentence summary for screen readers, for example "3 items from Store, estimated total $120.00."
* Improvement: visits from AI assistants (ChatGPT, Claude, Perplexity, Meta AI and others) are no longer counted as cart views.
* Fix: products sold individually are counted and priced once in cart previews, as WooCommerce adds them.
* Fix: the "Leave site?" warning no longer appears after saving a cart on its edit screen.
* Developers: new extension points, listed by `Plugin::API_REVISION` (now 4): restricted carts (`SharedCart::ATTRIBUTE_RESTRICTED`), `wcssc_cart_expires`, `wcssc_reuse_shared_cart`, `wcssc_load_cart_mode`, `wcssc_cart_display_title`, `wcssc_cart_edit_show_description`, `wcssc_frontend_extension_scripts`, `wcssc_structured_data`, `wcssc_structured_data_product`, `wcssc_shared_cart_summary` and `wcssc_bot_user_agents`. In JavaScript: the `wcssc.ready` action, the `wcssc.savedCart.actions` filter, and channel behaviours shared by every script on the page.
* Developers: the shared cart template gets a `$summary` variable. Template overrides keep working without it.

= 3.1.0 =

* Security: a shared cart can only be opened by someone who has its link. Carts are no longer listed or found by id on the front end (`?post_type=wcssc-cart`, `?p=<id>`), and the `wp/v2/wcssc-cart/<id>` REST endpoint only returns a cart to its owner or to an editor.
* Security: the user that stores carts shared by guests (`wcssc_user`) is locked down. It has no role and cannot sign in, use application passwords or reset its password, and the plugin never takes over an account someone registered under that name.
* Security: customers who saved a cart are no longer listed by the public users REST endpoint.
* Improvement: a guest who shares the same cart again gets the same link, and never another guest's link.
* Improvement: carts shared by guests show "Guest" as their owner in the cart list and on the cart screen.
* Fix: block themes no longer show leftover "— by" or "Written by … in" text under the title of cart pages.
* New: default link preview image (`og:image`) under Share Cart > Advanced, used for every shared cart (without one, the first product image is used). Images must be at least 1200 × 630 pixels; larger images can be cropped to 1200 × 630 in the media library, from the centre by default.
* New: "Preview title" and "Preview description" settings under Share Cart > Advanced, with {title}, {products}, {count} and {site} placeholders. When left empty, cart pages get a title and description built from the cart's products, for example "Cart: High Heel Shoe and Test Product 1".
* New: cart pages have a meta description and og:site_name, and link previews include the image width, height and alt text.
* New: redesigned cart screen under WooCommerce > Share Cart > Carts. Products are listed with their image, variation, SKU, quantity and total at today's prices, and missing or out-of-stock products are marked. A side box shows the cart type, owner, creation date and link (with a Copy button), and activity is summed up in views, loads and orders.
* Improvement: carts open on the classic edit screen instead of the block editor.
* Fix: saving a shared cart in the admin could change its status or link. The status, slug and author boxes are no longer shown for carts.
* Developers: `wcssc_open_graph_image`, `wcssc_link_preview_title` and `wcssc_link_preview_description` filters. `wcssc_cart_edit_boxes`, `wcssc_cart_edit_hidden_core_boxes` and `wcssc_product_summary` filters and the `wcssc_cart_products_box_after` action for the cart screen.
* Developers: `wp/v2/wcssc-cart/<id>` no longer returns carts to visitors or to customers who do not own them. Listing and deleting your own saved carts there work as before.

= 3.0.0 =

A complete rewrite. Everything from 2.x keeps working.

* New: the share button works in the Cart, Checkout and Mini-Cart blocks and the classic mini cart widget.
* New: "Share Cart" block and `[wcssc_share_cart]` shortcode.
* New: Telegram, LinkedIn and device share sheet options. Twitter is now X. Skype was removed (the service was shut down).
* New: WooCommerce > Share Cart page with an overview of the last 30 days: links shared and opened, carts loaded, orders and revenue from shared carts, top carts and recent activity. Each cart shows its own activity.
* New: shared links record the channel they were shared through and any UTM tags, so orders can be attributed to them. No IP addresses are stored, and recording can be turned off.
* New: link previews (Open Graph) and optional automatic deletion of old share links.
* New: choose whether a shared cart replaces or is added to the visitor's cart.
* New: Cloudflare Turnstile, server-side captcha verification and email rate limiting.
* New: personal data export and erase for saved carts and activity, and an opt-in "delete data on uninstall".
* New: HPOS compatibility.
* Developers: new architecture (service container, repositories, REST controllers) and hooks to extend carts, access, the share dialog, activity and the admin page. See the README on GitHub.
* Improvement: shared links use random tokens; sharing the same cart again returns the same link.
* Improvement: the dialog no longer loads Bootstrap, React or Font Awesome from a CDN, and scripts load only where a button is shown.
* Improvement: "Add to my cart" links work on cached pages, skip products that are no longer available and tell the shopper.
* Fix: the share button did not appear with the Cart block.
* Fix: PHP 8.1+ deprecation notices and a JavaScript error when closing the dialog.
* Compatibility: links, saved carts, settings, REST routes and template overrides from 2.x keep working. Stored carts are converted to a lighter format in the background.
* Requirements: WordPress 6.6, WooCommerce 8.3 and PHP 7.4 or later.

= 2.0.10 =

* Fix: the compiled JavaScript and CSS files were missing from the release.

= 2.0.9 =

* Fix: fatal error when autoloading classes.

[See the changelog of earlier versions](https://plugins.trac.wordpress.org/browser/woo-save-and-share-cart/trunk/changelog.txt).

== Upgrade Notice ==

= 3.1.3 =
Share Cart moves from the WooCommerce menu to its own Save & Share Cart menu. Pages, links, bookmarks and settings are unchanged. Using Save and Share Cart Pro? Update Pro too so its tab keeps working.

= 3.1.1 =
Adds structured data (JSON-LD) to cart pages, item count and total in link previews, and new hooks for extensions. Safe to update: links, saved carts and settings keep working.

= 3.1.0 =
Security update: share links can no longer be found without their link, and the guest user that stores guests' carts is locked down. Also adds link preview settings and a redesigned cart screen. Recommended for all sites.

= 3.0.0 =
Major update with Cart, Checkout and Mini-Cart block support. Links, saved carts and settings keep working. Needs WordPress 6.6, WooCommerce 8.3 and PHP 7.4. Using reCAPTCHA? Add your secret key under Share Cart > Security.
