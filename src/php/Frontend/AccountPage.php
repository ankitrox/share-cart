<?php
/**
 * My Account > Saved carts.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Frontend;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the saved-carts endpoint (same slug as 2.x) through WooCommerce's
 * query vars and renders the React list into #saved-carts-table.
 */
final class AccountPage implements Hookable {

	const ENDPOINT = 'saved-carts';

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Assets.
	 *
	 * @var Assets
	 */
	private $assets;

	/**
	 * Constructor.
	 *
	 * @param SettingsRepository $settings Settings.
	 * @param CartRepository     $carts    Repository.
	 * @param Assets             $assets   Assets.
	 */
	public function __construct( SettingsRepository $settings, CartRepository $carts, Assets $assets ) {
		$this->settings = $settings;
		$this->carts    = $carts;
		$this->assets   = $assets;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'woocommerce_get_query_vars', array( $this, 'query_vars' ) );
		add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_items' ) );
		add_filter( 'woocommerce_endpoint_' . self::ENDPOINT . '_title', array( $this, 'title' ) );
		add_action( 'woocommerce_account_' . self::ENDPOINT . '_endpoint', array( $this, 'render' ) );
	}

	/**
	 * Adds the endpoint to WooCommerce's query vars (WooCommerce adds the rewrite endpoint).
	 *
	 * @param array $vars Query vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[ self::ENDPOINT ] = self::ENDPOINT;

		return $vars;
	}

	/**
	 * Adds "Saved carts" before "Log out" when saving is enabled or the customer has saved carts.
	 *
	 * @param array $items Menu items.
	 * @return array
	 */
	public function menu_items( $items ) {
		if ( ! $this->is_visible() ) {
			return $items;
		}

		$logout = null;
		if ( isset( $items['customer-logout'] ) ) {
			$logout = $items['customer-logout'];
			unset( $items['customer-logout'] );
		}

		$items[ self::ENDPOINT ] = $this->settings->saved_carts_title();

		if ( null !== $logout ) {
			$items['customer-logout'] = $logout;
		}

		return $items;
	}

	/**
	 * Endpoint title.
	 */
	public function title(): string {
		return $this->settings->saved_carts_title();
	}

	/**
	 * Endpoint content.
	 */
	public function render(): void {
		$this->assets->enqueue_frontend();

		echo '<div id="saved-carts-table" class="wcssc-saved-carts-root">';
		echo '<p class="wcssc-saved-carts__loading">' . esc_html__( 'Loading your saved carts…', 'wcssc' ) . '</p>';
		echo '</div>';
	}

	/**
	 * Whether the menu item shows.
	 */
	private function is_visible(): bool {
		if ( $this->settings->flag( 'wcssc_sm_save', true ) ) {
			return true;
		}

		return (bool) $this->carts->find_saved_by_author( get_current_user_id(), 1 );
	}
}
