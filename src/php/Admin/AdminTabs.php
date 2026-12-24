<?php
/**
 * Tabs of the Share Cart admin page.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Admin\Seen\NewBadge;
use Ankit\WCSSC\Application\Seen\SeenTracker;

defined( 'ABSPATH' ) || exit;

/**
 * Tab registry for Save & Share Cart. A tab either links somewhere (the
 * carts list, the settings tab) or renders inside the page with a callback.
 * Extensions add tabs with the wcssc_admin_tabs filter.
 */
final class AdminTabs {

	const PAGE = 'wcssc';

	/**
	 * What users have seen, for tabs marked new until opened.
	 *
	 * @var SeenTracker|null
	 */
	private $seen;

	/**
	 * Constructor.
	 *
	 * @param SeenTracker|null $seen What users have seen; without it no tab is marked new.
	 */
	public function __construct( ?SeenTracker $seen = null ) {
		$this->seen = $seen;
	}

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
	 * @return array<string, array{label: string, url: string, render: callable|null, capability: string, new_until_seen: string}>
	 */
	public function all(): array {
		if ( null === $this->tabs ) {
			/**
			 * Filters the tabs of Save & Share Cart.
			 *
			 * Each tab is an array with a label, and either a url (link) or a render
			 * callback (shown at admin.php?page=wcssc&tab=<id>). capability defaults
			 * to the wcssc_admin_capability value. new_until_seen (a seen key, since
			 * 3.1.2) shows a "new" dot on the tab for each user until they open it.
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
					'label'          => (string) $tab['label'],
					'url'            => ! empty( $tab['url'] ) ? (string) $tab['url'] : self::url( $id ),
					'render'         => $render,
					'capability'     => ! empty( $tab['capability'] ) ? (string) $tab['capability'] : Capability::manage(),
					'new_until_seen' => isset( $tab['new_until_seen'] ) && is_string( $tab['new_until_seen'] ) ? $tab['new_until_seen'] : '',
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
	 * @return array{label: string, url: string, render: callable|null, capability: string, new_until_seen: string}|null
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
				'<a href="%1$s" class="nav-tab%2$s"%3$s>%4$s%5$s</a>',
				esc_url( $tab['url'] ),
				$id === $active ? ' nav-tab-active' : '',
				$id === $active ? ' aria-current="page"' : '',
				esc_html( $tab['label'] ),
				$this->is_new( $tab ) ? NewBadge::html() : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in NewBadge.
			);
		}

		echo '</nav>';
	}

	/**
	 * Records that the current user opened a tab, so its "new" dot goes away. Call
	 * it before render_nav() on the tab's own page.
	 *
	 * @param string $id Tab id.
	 */
	public function mark_visited( string $id ): void {
		$tab = $this->get( $id );

		if ( null !== $this->seen && null !== $tab && '' !== $tab['new_until_seen'] ) {
			$this->seen->mark_seen( get_current_user_id(), $tab['new_until_seen'] );
		}
	}

	/**
	 * Whether a tab the user can open is marked new for them (new_until_seen,
	 * not seen yet).
	 *
	 * @param string $id Tab id.
	 */
	public function is_new_tab( string $id ): bool {
		$tab = $this->get( $id );

		return null !== $tab && $this->is_new( $tab );
	}

	/**
	 * Whether a tab shows the "new" dot to the current user.
	 *
	 * @param array<string, mixed> $tab Normalised tab.
	 */
	private function is_new( array $tab ): bool {
		return null !== $this->seen
			&& '' !== $tab['new_until_seen']
			&& ! $this->seen->has_seen( get_current_user_id(), (string) $tab['new_until_seen'] );
	}
}
