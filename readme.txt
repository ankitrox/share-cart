=== Save and Share Cart for WooCommerce ===
Contributors: wpgurudev
Donate link: http://sharethingz.com
Tags: woocommerce, cart, share, save cart, wishlist
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 3.0.0
WC requires at least: 8.3
WC tested up to: 11.3
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

Let shoppers share their WooCommerce cart as a link and save carts for later. Works with the Cart and Checkout blocks, the Mini-Cart and classic carts.

== Description ==

Shoppers press **Share cart** and get a link to their cart. Anyone who opens the link sees the products and can add them all to their own cart in one click.

= Features =

* Works with the **Cart block**, **Checkout block** and **Mini-Cart block** (the defaults since WooCommerce 8.3), and with the classic cart, checkout and mini cart widget.
* Share on Facebook, X (Twitter), WhatsApp, Telegram and LinkedIn, by email, by copying the link, or through the phone's own share sheet.
* Logged-in customers can **save carts** and find them under My Account > Saved carts.
* Put the button anywhere with the **Share Cart block** or the `[wcssc_share_cart]` shortcode.
* Shared cart pages show live prices and stock, with link previews (Open Graph) for chats and social posts. They are kept out of search engines.
* Bot protection: Google reCAPTCHA v2 or Cloudflare Turnstile, verified on the server, plus rate-limited emails.
* See how often each shared cart is viewed, loaded and turned into an order.
* Optional automatic clean-up of old share links. Compatible with HPOS and the WordPress privacy tools.

= Use cases =

* Customers share carts with friends and family, or with your support team.
* Saved carts work like wish lists.
* Add cart links to newsletters and ads so customers can add a set of products in one click.

[Developer documentation](https://github.com/ankitrox/share-cart/blob/master/README.md)

== Installation ==

1. Install the plugin from Plugins > Add New (search for "Save and Share Cart for WooCommerce"), or upload it to `wp-content/plugins`.
2. Activate it. WooCommerce must be active.
3. Go to WooCommerce > Settings > Share Cart to choose where the button appears and which sharing options are available.

The button appears in the Cart block automatically. To move it, edit the cart page in the Site Editor: it is the "Share Cart Button" block inside the order summary.

== Frequently Asked Questions ==

= The button does not show in my Cart block =
Check that "Cart block" is selected under WooCommerce > Settings > Share Cart > Show the button in.

= Where do customers find their saved carts? =
Under My Account > Saved carts. Saving must be enabled under Sharing options.

= How do I stop bots from abusing the share and email features? =
Emails are rate limited per visitor (WooCommerce > Settings > Share Cart > Email). You can also enable Google reCAPTCHA v2 or Cloudflare Turnstile under Security. Enter both the site key and the secret key, so answers are verified on the server.

= Can I change the shared cart page? =
Copy `templates/single-saved-cart.php` to `yourtheme/woocommerce/single-saved-cart.php` and edit it.

= How do I translate the plugin? =
Translations are managed on [translate.wordpress.org](https://translate.wordpress.org/projects/wp-plugins/woo-save-and-share-cart/).

== Screenshots ==

1. General Settings
2. Email Settings
3. Saved cart settings
4. Share cart button
5. Share cart pop-up
6. Insights
7. Email cart
8. Save your cart

== Changelog ==

= 3.0.0 =
* Rewrite: new architecture (service container, repositories, REST controllers) and a new front end built with WordPress packages.
* New: the share button works in the Cart and Checkout blocks, the Mini-Cart block and the classic mini cart widget.
* New: "Share Cart" block and `[wcssc_share_cart]` shortcode.
* New: Telegram, LinkedIn and native device sharing. Twitter is now X. Skype was removed (the service was shut down).
* New: WooCommerce > Share Cart page with an overview of the last 30 days: links shared and opened, carts loaded, orders and revenue from shared carts, top carts and recent activity. Each cart shows its own activity.
* New: shared links record the channel they were shared through and any UTM tags, so orders can be attributed to them. No IP addresses are stored, and recording can be turned off.
* New: link previews (Open Graph), view/load/order counters, optional expiry of old share links.
* New: Cloudflare Turnstile, server-side captcha verification and email rate limiting.
* New: privacy export/erase for saved carts and cart activity, and an opt-in "delete data on uninstall".
* Developers: hooks to extend carts, access, the share dialog, activity and the admin page (see the plugin's README on GitHub).
* Improvement: shared links use random tokens; sharing the same cart again returns the same link.
* Improvement: the dialog no longer loads Bootstrap, React or Font Awesome from a CDN; the page only loads the plugin where a button is shown.
* Improvement: "Load cart" links work on cached pages, skip products that are no longer available and tell the shopper.
* Fix: the share button did not appear with the Cart block.
* Fix: PHP 8.1+ deprecation notices and a JavaScript error when closing the dialog.
* Compatibility: links, saved carts, settings, REST routes and template overrides from 2.x keep working. Stored carts are converted to a lighter format in the background.

= 2.0.9 =

* Fix: fatal error for autoloading classes.


= 2.0.8 =

* Fix: fatal error vendor not found.


= 2.0.7 =

* Minor internal adjustments in code.

= 2.0.4 =
* JSX issue fixes.
* Default user for `formed` carts.
* Fix: Captcha is now optional.
* Fix: CSS only for modal.
* Performance: Optimize build.
* Performance: Load scripts and styles only on cart and account page.

= 2.0.3 =
* Default user for `formed` carts.

= 2.0.2 =
* Fix: Captcha is now optional.
* Fix: CSS only for modal.
* Performance: Optimize build.
* Performance: Load scripts and styles only on cart and account page.

= 2.0.1 =
* Add support for localization in JS.
* Fix: Bundled products not getting added back to cart.

= 2.0.0 =
* Rewrite: Revamp entire plugin to use React.js components.
* API: Use APIs to read/write data via plugin.
* UI: Change the entire UI to be more intuitive.
* Fix: Copy link to clipboard.
* Fix: Translation domain.

= 1.0.7 =
* Hook: `wcssc_cart_saved` added in save_cart function.
* JS: `sharebox_updated` event added for modal update.
* Feature: Total quantity and Total price in cart template.

= 1.0.6 =
* Fix: Icon breaking on single saved cart page.

= 1.0.5 =
* Update: Fontawesome to version 5.x
* Fix: Fix icon classes.

= 1.0.4 =
* Fix: Ajax loader displaying on non-wc pages.
* Fix: Share cart button text not changing.
* Feature: Copy to clipboard option.

= 1.0.3 =
* Filter to add custom shared cart single template.
* Description field for save cart.

= 1.0.2 =
* Bug fix: Remove saved cart.

= 1.0.1 =
* Default title for saved cart pages in settings.
* Docblock changes.
* Code formatting.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 3.0.0 =
Major update with Cart/Checkout block support. Existing links, saved carts and settings keep working. Requires WordPress 6.6, WooCommerce 8.3 and PHP 7.4. If you use reCAPTCHA, add your secret key under WooCommerce > Settings > Share Cart > Security.

= 2.0.5 =
* Fix: After creating the shared cart, link showing no cart.
