<?php
/**
 * Save & Share Cart admin menu.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Admin\Seen\NewBadge;
use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\AdminScreens;
use Ankit\WCSSC\Frontend\Assets;
use Ankit\WCSSC\Infrastructure\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * The Save & Share Cart menu, with a page that has a tab bar: Overview (rendered
 * here), Carts (the cart list) and Settings (the WooCommerce settings tab). The
 * same tab bar is shown on the cart list and the settings tab so they feel like
 * one page, and the menu lists the same tabs as submenu items.
 *
 * Until each user first opens one of these screens, the menu item shows a "new"
 * dot (the seen key MENU_SEEN_KEY): the plugin's own NewBadge, as on the Pro tab.
 * Submenu items of tabs marked new (new_until_seen, e.g. Pro) show the same dot
 * until the tab is opened.
 *
 * Until 3.1.3 the page was the WooCommerce > Share Cart submenu. Its address
 * (admin.php?page=wcssc) is unchanged; its screen id changed (see AdminScreens).
 */
final class AdminMenu implements Hookable {

	/**
	 * Menu position: below WooCommerce's own menus (WooCommerce, Products,
	 * Payments, Analytics, Marketing).
	 */
	const POSITION = 58.7;

	/**
	 * Seen key of the menu item: set the first time the user opens a Share Cart
	 * screen (Overview or another tab, the cart list or a cart, the settings tab).
	 */
	const MENU_SEEN_KEY = 'admin-menu';

	/**
	 * Submenu slug of each tab, keyed by tab id.
	 *
	 * @var array<string, string>
	 */
	private $submenu_slugs = array();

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
	 * What users have seen, for the menu item's "new" dot.
	 *
	 * @var SeenTracker|null
	 */
	private $seen;

	/**
	 * Whether the menu item shows the "new" dot on this screen.
	 *
	 * @var bool
	 */
	private $shows_dot = false;

	/**
	 * Constructor.
	 *
	 * @param AdminTabs        $tabs     Tabs.
	 * @param OverviewPage     $overview Overview tab.
	 * @param SeenTracker|null $seen     What users have seen; without it the menu has no dot.
	 */
	public function __construct( AdminTabs $tabs, OverviewPage $overview, ?SeenTracker $seen = null ) {
		$this->tabs     = $tabs;
		$this->overview = $overview;
		$this->seen     = $seen;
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
		// After admin_menu and before the menu is printed.
		add_action( 'current_screen', array( $this, 'menu_dot' ) );
		add_action( 'current_screen', array( $this, 'clear_current_tab_dot' ) );
	}

	/**
	 * On a tab of the Share Cart page, records the visit before the menu is
	 * printed (the page itself renders after it), so the tab's submenu item has
	 * no dot on its own page.
	 */
	public function clear_current_tab_dot(): void {
		global $submenu;

		if ( ! $this->is_own_page() ) {
			return;
		}

		$id = $this->current_tab();

		if ( ! $this->tabs->is_new_tab( $id ) ) {
			return;
		}

		$this->tabs->mark_visited( $id );

		if ( ! isset( $this->submenu_slugs[ $id ], $submenu[ AdminTabs::PAGE ] ) || ! is_array( $submenu[ AdminTabs::PAGE ] ) ) {
			return;
		}

		$tab = $this->tabs->get( $id );

		foreach ( $submenu[ AdminTabs::PAGE ] as $position => $item ) {
			if ( null !== $tab && isset( $item[2] ) && $this->submenu_slugs[ $id ] === $item[2] ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- removes the dot from our own submenu item.
				$submenu[ AdminTabs::PAGE ][ $position ][0] = $tab['label'];
			}
		}
	}

	/**
	 * Marks the menu as seen on Share Cart screens, and adds the "new" dot to the
	 * menu item on other screens until then.
	 */
	public function menu_dot(): void {
		global $menu;

		$user = get_current_user_id();

		if ( null === $this->seen || $user <= 0 || $this->seen->has_seen( $user, self::MENU_SEEN_KEY ) ) {
			return;
		}

		if ( '' !== $this->current_tab() ) {
			$this->seen->mark_seen( $user, self::MENU_SEEN_KEY );
			return;
		}

		if ( ! is_array( $menu ) ) {
			return;
		}

		foreach ( $menu as $position => $item ) {
			if ( isset( $item[0], $item[2] ) && AdminTabs::PAGE === $item[2] ) {
				// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- adds the dot to our own menu item.
				$menu[ $position ][0] = $item[0] . self::menu_dot_html();
				$this->shows_dot      = true;
				break;
			}
		}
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

		add_menu_page(
			__( 'Share Cart', 'wcssc' ),
			__( 'Save & Share Cart', 'wcssc' ),
			Capability::manage(),
			AdminTabs::PAGE,
			array( $this, 'render' ),
			'dashicons-share',
			self::POSITION
		);

		$this->add_submenus();
	}

	/**
	 * One submenu item per tab the user can open. The first renders the page
	 * itself (same slug as the menu, so the menu does not repeat its own title);
	 * the others link to their tab, so no new admin screens are added.
	 */
	private function add_submenus(): void {
		$first = true;

		foreach ( $this->tabs->all() as $id => $tab ) {
			$slug  = $first ? AdminTabs::PAGE : $tab['url'];
			$title = $tab['label'];

			if ( $this->tabs->is_new_tab( $id ) ) {
				$title          .= self::menu_dot_html();
				$this->shows_dot = true;
			}

			add_submenu_page(
				AdminTabs::PAGE,
				// The page keeps its "Share Cart" title; links have no page of their own.
				$first ? __( 'Share Cart', 'wcssc' ) : $tab['label'],
				$title,
				$tab['capability'],
				$slug,
				$first ? array( $this, 'render' ) : ''
			);

			$this->submenu_slugs[ $id ] = $slug;
			$first                      = false;
		}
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
	 * Keeps the Save & Share Cart menu open on the cart screens and the settings tab.
	 *
	 * @param string $parent_file Parent menu.
	 * @return string
	 */
	public function parent_file( $parent_file ) {
		return '' !== $this->current_tab() ? AdminTabs::PAGE : $parent_file;
	}

	/**
	 * Highlights the submenu item of the current tab.
	 *
	 * @param string|null $submenu_file Submenu.
	 * @return string|null
	 */
	public function submenu_file( $submenu_file ) {
		$tab = $this->current_tab();

		return '' !== $tab && isset( $this->submenu_slugs[ $tab ] ) ? $this->submenu_slugs[ $tab ] : $submenu_file;
	}

	/**
	 * Admin styles on Share Cart screens.
	 */
	public function enqueue(): void {
		if ( $this->is_cart_screen() || $this->linked_tab() || $this->is_own_page() ) {
			wp_enqueue_style( Assets::ADMIN );
		}

		if ( $this->shows_dot ) {
			wp_enqueue_style( Assets::MENU_DOT );
		}

		if ( 'settings' === $this->linked_tab() ) {
			$this->keep_menu_open_on_settings();
		}
	}

	/**
	 * The "new" dot: the same red dot (and pulse) as the tab bar's NewBadge,
	 * styled in the admin menu by the menu-badge bundle.
	 */
	private static function menu_dot_html(): string {
		return NewBadge::html();
	}

	/**
	 * WooCommerce's settings screens are "embed" pages: WooCommerce's script opens
	 * the WooCommerce menu after the page loads, over the parent_file filter. On
	 * the Share Cart settings tab this puts the highlight back on Save & Share Cart
	 * (and only changes classes that are wrong, so it cannot loop).
	 */
	private function keep_menu_open_on_settings(): void {
		$handle = 'wcssc-menu-highlight';
		$script = <<<'JS'
( function () {
	var menu = document.getElementById( 'adminmenu' );
	var own = document.getElementById( 'toplevel_page_wcssc' );
	if ( ! menu || ! own || ! window.MutationObserver ) {
		return;
	}
	var open = [ 'wp-has-current-submenu', 'wp-menu-open' ];
	function setOpen( li, isOpen ) {
		[ li, li.firstElementChild ].forEach( function ( el ) {
			if ( ! el || el.classList.contains( open[ 0 ] ) === isOpen ) {
				return;
			}
			if ( isOpen ) {
				el.classList.remove( 'wp-not-current-submenu' );
				el.classList.add.apply( el.classList, open );
			} else {
				el.classList.remove( open[ 0 ], open[ 1 ], 'selected' );
				el.classList.add( 'wp-not-current-submenu' );
			}
		} );
	}
	function fix() {
		menu.querySelectorAll( 'li.menu-top.wp-has-current-submenu' ).forEach( function ( li ) {
			if ( li !== own ) {
				setOpen( li, false );
			}
		} );
		setOpen( own, true );
		menu.querySelectorAll( 'li.current' ).forEach( function ( li ) {
			if ( ! own.contains( li ) ) {
				li.classList.remove( 'current' );
			}
		} );
		var link = own.querySelector( '.wp-submenu a[href*="page=wc-settings"]' );
		if ( link && ! link.parentElement.classList.contains( 'current' ) ) {
			link.parentElement.classList.add( 'current' );
		}
	}
	fix();
	new MutationObserver( fix ).observe( menu, { attributes: true, attributeFilter: [ 'class' ], subtree: true } );
}() );
JS;

		wp_register_script( $handle, false, array(), WCSSC_VERSION, true );
		wp_enqueue_script( $handle );
		wp_add_inline_script( $handle, $script );
	}

	/**
	 * Tab shown on the current screen, if it belongs to Share Cart.
	 */
	private function current_tab(): string {
		if ( $this->is_cart_screen() ) {
			return 'carts';
		}

		if ( $this->is_own_page() ) {
			$id = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.

			$tab = $this->tabs->get( $id );

			// Matches render(): a tab without a render callback shows the overview.
			return $tab && $tab['render'] ? $id : 'overview';
		}

		return $this->linked_tab();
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

		return $screen && AdminScreens::PAGE === $screen->id;
	}
}
