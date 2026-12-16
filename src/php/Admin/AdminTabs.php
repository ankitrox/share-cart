<?php
/**
 * Tabs of the Share Cart admin page.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Tab registry for WooCommerce > Share Cart. A tab either links somewhere (the
 * carts list, the settings tab) or renders inside the page with a callback.
 * Extensions add tabs with the wcssc_admin_tabs filter.
 */
final class AdminTabs {

	const PAGE = 'wcssc';

	/**
	 * Core tabs, filled in by AdminMenu.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private $core = array();

	/**
	 * Filtered tabs, built on first use.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private $tabs = null;

	/**
	 * Adds a core tab.
	 *
	 * @param string               $id  Tab id.
	 * @param array<string, mixed> $tab label, and url or render.
	 */
	public function add( string $id, array $tab ): void {
		$this->core[ $id ] = $tab;
		$this->tabs        = null;
	}

	/**
	 * All tabs the current user can open, in order.
	 *
	 * @return array<string, array{label: string, url: string, render: callable|null, capability: string}>
	 */
	public function all(): array {
		if ( null === $this->tabs ) {
			/**
			 * Filters the tabs of WooCommerce > Share Cart.
			 *
			 * Each tab is an array with a label, and either a url (link) or a render
			 * callback (shown at admin.php?page=wcssc&tab=<id>). capability defaults
			 * to the wcssc_admin_capability value.
			 *
			 * @since 3.0.0
			 *
			 * @param array<string, array<string, mixed>> $tabs Tabs keyed by id.
			 */
			$tabs = (array) apply_filters( 'wcssc_admin_tabs', $this->core );

			$this->tabs = array();
			foreach ( $tabs as $id => $tab ) {
				if ( ! is_array( $tab ) || empty( $tab['label'] ) ) {
					continue;
				}

				$id     = sanitize_key( (string) $id );
				$render = isset( $tab['render'] ) && is_callable( $tab['render'] ) ? $tab['render'] : null;

				$this->tabs[ $id ] = array(
					'label'      => (string) $tab['label'],
					'url'        => ! empty( $tab['url'] ) ? (string) $tab['url'] : self::url( $id ),
					'render'     => $render,
					'capability' => ! empty( $tab['capability'] ) ? (string) $tab['capability'] : Capability::manage(),
				);
			}
		}

		return array_filter(
			$this->tabs,
			static function ( array $tab ): bool {
				return current_user_can( $tab['capability'] ); // phpcs:ignore WordPress.WP.Capabilities.Undetermined -- per-tab capability.
			}
		);
	}

	/**
	 * A tab, if the user can open it.
	 *
	 * @param string $id Tab id.
	 * @return array{label: string, url: string, render: callable|null, capability: string}|null
	 */
	public function get( string $id ): ?array {
		$tabs = $this->all();

		return $tabs[ $id ] ?? null;
	}

	/**
	 * URL of a tab rendered inside the page.
	 *
	 * @param string $id Tab id.
	 */
	public static function url( string $id = 'overview' ): string {
		return add_query_arg(
			array(
				'page' => self::PAGE,
				'tab'  => $id,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Prints the tab bar.
	 *
	 * @param string $active Active tab id.
	 */
	public function render_nav( string $active ): void {
		echo '<nav class="nav-tab-wrapper wcssc-admin-tabs" aria-label="' . esc_attr__( 'Share Cart', 'wcssc' ) . '">';

		foreach ( $this->all() as $id => $tab ) {
			printf(
				'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s</a>',
				esc_url( $tab['url'] ),
				$id === $active ? ' nav-tab-active' : '',
				$id === $active ? ' aria-current="page"' : '',
				esc_html( $tab['label'] )
			);
		}

		echo '</nav>';
	}
}
