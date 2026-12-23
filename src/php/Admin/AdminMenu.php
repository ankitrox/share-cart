<?php
/**
 * WooCommerce > Share Cart.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Frontend\Assets;
use Ankit\WCSSC\Infrastructure\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * One menu item under WooCommerce with a tab bar: Overview (rendered here),
 * Carts (the cart list) and Settings (the WooCommerce settings tab). The same tab
 * bar is shown on the cart list and the settings tab so they feel like one page.
 */
final class AdminMenu implements Hookable {

	/**
	 * Tabs.
	 *
	 * @var AdminTabs
	 */
	private $tabs;

	/**
	 * Overview tab.
	 *
	 * @var OverviewPage
	 */
	private $overview;

	/**
	 * Constructor.
	 *
	 * @param AdminTabs    $tabs     Tabs.
	 * @param OverviewPage $overview Overview tab.
	 */
	public function __construct( AdminTabs $tabs, OverviewPage $overview ) {
		$this->tabs     = $tabs;
		$this->overview = $overview;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ), 70 );
		add_action( 'all_admin_notices', array( $this, 'linked_screen_nav' ), 1 );
		add_filter( 'parent_file', array( $this, 'parent_file' ) );
		add_filter( 'submenu_file', array( $this, 'submenu_file' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Registers the core tabs and the menu item.
	 */
	public function add_menu(): void {
		$this->tabs->add(
			'overview',
			array(
				'label'  => __( 'Overview', 'wcssc' ),
				'render' => array( $this->overview, 'render' ),
			)
		);
		$this->tabs->add(
			'carts',
			array(
				'label' => __( 'Carts', 'wcssc' ),
				'url'   => admin_url( 'edit.php?post_type=' . PostType::NAME ),
			)
		);
		$this->tabs->add(
			'settings',
			array(
				'label'      => __( 'Settings', 'wcssc' ),
				'url'        => AdminHooks::settings_url(),
				'capability' => 'manage_woocommerce',
			)
		);

		add_submenu_page(
			'woocommerce',
			__( 'Share Cart', 'wcssc' ),
			__( 'Share Cart', 'wcssc' ),
			Capability::manage(),
			AdminTabs::PAGE,
			array( $this, 'render' )
		);
	}

	/**
	 * Renders admin.php?page=wcssc.
	 */
	public function render(): void {
		$id  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$tab = $this->tabs->get( $id );

		if ( ! $tab || ! $tab['render'] ) {
			$id  = 'overview';
			$tab = $this->tabs->get( $id );
		}

		// Opening a tab clears its "new" dot before the tab bar is printed.
		$this->tabs->mark_visited( $id );

		echo '<div class="wrap wcssc-admin">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Share Cart', 'wcssc' ) . '</h1>';
		$this->tabs->render_nav( $id );

		if ( $tab && $tab['render'] ) {
			call_user_func( $tab['render'] );
		}

		echo '</div>';
	}

	/**
	 * Tab bar on the cart list and the settings tab.
	 */
	public function linked_screen_nav(): void {
		$active = $this->linked_tab();

		if ( $active ) {
			echo '<div class="wrap wcssc-admin wcssc-admin--linked">';
			$this->tabs->render_nav( $active );

			$screen = get_current_screen();
			if ( $screen && 'edit-' . PostType::NAME === $screen->id ) {
				/** This action is documented in src/php/Admin/Prompts/SlotPlacement.php. */
				do_action( 'wcssc_admin_slot', 'carts-list' );
			}

			echo '</div>';
		}
	}

	/**
	 * Keeps WooCommerce > Share Cart highlighted on the cart screens.
	 *
	 * @param string $parent_file Parent menu.
	 * @return string
	 */
	public function parent_file( $parent_file ) {
		return $this->is_cart_screen() ? 'woocommerce' : $parent_file;
	}

	/**
	 * Highlights the Share Cart submenu on the cart screens.
	 *
	 * @param string|null $submenu_file Submenu.
	 * @return string|null
	 */
	public function submenu_file( $submenu_file ) {
		return $this->is_cart_screen() ? AdminTabs::PAGE : $submenu_file;
	}

	/**
	 * Admin styles on Share Cart screens.
	 */
	public function enqueue(): void {
		if ( $this->is_cart_screen() || $this->linked_tab() || $this->is_own_page() ) {
			wp_enqueue_style( Assets::ADMIN );
		}
	}

	/**
	 * Tab to highlight on screens that are not the Share Cart page itself.
	 */
	private function linked_tab(): string {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen ) {
			return '';
		}

		if ( in_array( $screen->id, array( 'edit-' . PostType::NAME, PostType::NAME ), true ) ) {
			return 'carts';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		if ( 'woocommerce_page_wc-settings' === $screen->id && isset( $_GET['tab'] ) && 'wcssc' === $_GET['tab'] ) {
			return 'settings';
		}

		return '';
	}

	/**
	 * Whether this is the cart list or a cart's edit screen.
	 */
	private function is_cart_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && PostType::NAME === $screen->post_type;
	}

	/**
	 * Whether this is admin.php?page=wcssc.
	 */
	private function is_own_page(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen && 'woocommerce_page_' . AdminTabs::PAGE === $screen->id;
	}
}
