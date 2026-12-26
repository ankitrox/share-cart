<?php
/**
 * Plugin bootstrap.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC;

use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Providers\AdminServiceProvider;
use Ankit\WCSSC\Providers\AnalyticsServiceProvider;
use Ankit\WCSSC\Providers\BlocksServiceProvider;
use Ankit\WCSSC\Providers\CompatServiceProvider;
use Ankit\WCSSC\Providers\CoreServiceProvider;
use Ankit\WCSSC\Providers\FrontendServiceProvider;
use Ankit\WCSSC\Providers\MaintenanceServiceProvider;
use Ankit\WCSSC\Providers\PromptsServiceProvider;
use Ankit\WCSSC\Providers\RestServiceProvider;

defined( 'ABSPATH' ) || exit;

/**
 * Composition root: registers every service provider, then boots them.
 */
final class Plugin {

	/**
	 * Version of the extension API (hooks, contracts and container services that
	 * add-ons use). Raised only when something add-ons rely on changes in a way
	 * that is not backward compatible; add-ons check it before they boot.
	 */
	const API_VERSION = 1;

	/**
	 * Revision of the extension API within API_VERSION, raised when backward
	 * compatible extension points are added, so add-ons can check that the hooks
	 * they need exist.
	 *
	 * 1: wcssc_cart_expires, wcssc_reuse_shared_cart, wcssc_load_cart_mode and
	 *    restricted carts (SharedCart::ATTRIBUTE_RESTRICTED).
	 * 2: wcssc_cart_display_title and wcssc_cart_edit_show_description.
	 * 3: wcssc_frontend_extension_scripts, and in JavaScript the wcssc.ready
	 *    action, channel behaviours shared by every bundle of the page and the
	 *    wcssc.savedCart.actions filter.
	 * 4: wcssc_structured_data, wcssc_structured_data_product,
	 *    wcssc_shared_cart_summary and wcssc_bot_user_agents.
	 * 5: wcssc_email_fields (extra fields of the Email form) and the $fields
	 *    argument of wcssc_share_email.
	 * 6: admin prompts: wcssc_prompts, wcssc_admin_slot, wcssc_show_promotions,
	 *    wcssc_campaign_url, wcssc_prompt_screens, the wcssc_slot settings field
	 *    type and the wcssc/v2/prompts/<id>/dismiss route; "new" markers:
	 *    SeenTracker, NewBadge, the new_until_seen tab option, the HasSeen and Not
	 *    prompt conditions and the wcssc/v2/seen/<key> route.
	 * 7: the Share Cart page has its own top-level menu (Save & Share Cart), with
	 *    the screen id AdminScreens::PAGE (toplevel_page_wcssc). The old id,
	 *    woocommerce_page_wcssc, still matches in OnScreens and
	 *    wcssc_prompt_screens. Tabs of wcssc_admin_tabs are also submenu items.
	 * 8: activity totals in store days (Settings > General time zone), UTM fields
	 *    in EventStore::GROUP_FIELDS (RAW_ONLY_FIELDS), StatsService::today(),
	 *    timezone(), store_days() and oldest_day(), the StoreDays service and the
	 *    wcssc_stats_timezone_changed action.
	 */
	const API_REVISION = 8;

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Service container.
	 *
	 * @var Container
	 */
	private $container;

	/**
	 * Constructor.
	 *
	 * @param Container $container Service container.
	 */
	private function __construct( Container $container ) {
		$this->container = $container;
	}

	/**
	 * Boots the plugin once WooCommerce is available. Hooked to plugins_loaded.
	 */
	public static function boot(): void {
		if ( null !== self::$instance ) {
			return;
		}

		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action( 'admin_notices', array( self::class, 'woocommerce_missing_notice' ) );
			return;
		}

		self::$instance = new self( new Container() );
		self::$instance->start();
	}

	/**
	 * Returns the running instance, or null before boot.
	 */
	public static function instance(): ?self {
		return self::$instance;
	}

	/**
	 * Service container.
	 */
	public function container(): Container {
		return $this->container;
	}

	/**
	 * Shortcut for container()->get().
	 *
	 * @param string $id Service id.
	 * @return mixed
	 */
	public function get( string $id ) {
		return $this->container->get( $id );
	}

	/**
	 * Registers and boots the service providers.
	 */
	private function start(): void {
		$providers = array(
			new CoreServiceProvider(),
			new AnalyticsServiceProvider(),
			new CompatServiceProvider(),
			new RestServiceProvider(),
			new FrontendServiceProvider(),
			new BlocksServiceProvider(),
			new PromptsServiceProvider(),
			new AdminServiceProvider(),
			new MaintenanceServiceProvider(),
		);

		/**
		 * Filters the service providers. Add your own to extend the plugin.
		 *
		 * @since 3.0.0
		 *
		 * @param ServiceProvider[] $providers Providers.
		 */
		$providers = apply_filters( 'wcssc_service_providers', $providers );

		foreach ( $providers as $provider ) {
			if ( $provider instanceof ServiceProvider ) {
				$provider->register( $this->container );
			}
		}

		foreach ( $providers as $provider ) {
			if ( $provider instanceof ServiceProvider ) {
				$provider->boot( $this->container );
			}
		}

		/**
		 * Fires once the plugin has booted.
		 *
		 * @since 3.0.0
		 *
		 * @param Plugin $plugin Plugin instance.
		 */
		do_action( 'wcssc_loaded', $this );
	}

	/**
	 * Admin notice shown when WooCommerce is not active.
	 */
	public static function woocommerce_missing_notice(): void {
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'Save and Share Cart for WooCommerce requires WooCommerce to be installed and active.', 'wcssc' );
		echo '</p></div>';
	}
}
