<?php
/**
 * Admin-only hooks.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Admin;

use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\GuestAccount;
use Ankit\WCSSC\Infrastructure\PostType;

defined( 'ABSPATH' ) || exit;

/**
 * Settings tab registration, plugin action link, notices and cart list columns.
 */
final class AdminHooks implements Hookable {

	/**
	 * Field definitions.
	 *
	 * @var SettingsSchema
	 */
	private $schema;

	/**
	 * Captcha.
	 *
	 * @var CaptchaVerifier
	 */
	private $captcha;

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Constructor.
	 *
	 * @param SettingsSchema  $schema  Field definitions.
	 * @param CaptchaVerifier $captcha Captcha.
	 * @param CartRepository  $carts   Repository.
	 */
	public function __construct( SettingsSchema $schema, CaptchaVerifier $captcha, CartRepository $carts ) {
		$this->schema  = $schema;
		$this->captcha = $captcha;
		$this->carts   = $carts;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_settings_page' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WCSSC_BASE_FILE ), array( $this, 'action_links' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		add_filter( 'manage_' . PostType::NAME . '_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_' . PostType::NAME . '_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_action( 'load-edit.php', array( $this, 'label_guest_authors' ) );
		add_action( 'woocommerce_update_options_wcssc', array( $this, 'after_save' ) );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );
	}

	/**
	 * Adds the settings tab.
	 *
	 * @param array $pages Settings pages.
	 * @return array
	 */
	public function add_settings_page( $pages ) {
		$pages[] = new SettingsPage( $this->schema );

		return $pages;
	}

	/**
	 * Placements change rewrite needs (My Account endpoint); flush on the next request.
	 */
	public function after_save(): void {
		update_option( 'wcssc_flush_rewrite', 'yes', false );
	}

	/**
	 * Settings URL.
	 *
	 * @param string $section Section id.
	 */
	public static function settings_url( string $section = '' ): string {
		return add_query_arg(
			array_filter(
				array(
					'page'    => 'wc-settings',
					'tab'     => 'wcssc',
					'section' => $section,
				)
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * "Settings" link on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::settings_url() ) . '">' . esc_html__( 'Settings', 'wcssc' ) . '</a>' );

		return $links;
	}

	/**
	 * Configuration warnings.
	 */
	public function notices(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		if ( ! file_exists( WCSSC_PATH . 'build/frontend.asset.php' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Save and Share Cart: the JavaScript build is missing. Run "npm install && npm run build" in the plugin folder.', 'wcssc' ) . '</p></div>';
		}

		if ( $this->captcha->is_enabled() && ! $this->captcha->verifies_on_server() ) {
			printf(
				'<div class="notice notice-warning"><p>%s <a href="%s">%s</a></p></div>',
				esc_html__( 'Save and Share Cart: add your captcha secret key so captchas are verified on the server. Until then bots can skip the captcha.', 'wcssc' ),
				esc_url( self::settings_url( 'security' ) ),
				esc_html__( 'Open security settings', 'wcssc' )
			);
		}
	}

	/**
	 * On the cart list, shows "Guest" in the Author column for carts shared by guests
	 * instead of the name of the user that stores them.
	 */
	public function label_guest_authors(): void {
		$screen = get_current_screen();

		if ( $screen && PostType::NAME === $screen->post_type ) {
			add_filter( 'the_author', array( $this, 'guest_author_name' ) );
		}
	}

	/**
	 * Author name of the cart in the current list row.
	 *
	 * @param string|null $name Author name.
	 * @return string|null
	 */
	public function guest_author_name( $name ) {
		$post = get_post();

		if ( ! $post instanceof \WP_Post || PostType::NAME !== $post->post_type ) {
			return $name;
		}

		$created = strtotime( $post->post_date_gmt . ' UTC' );

		return GuestAccount::owns_as_guest( (int) $post->post_author, false === $created ? null : $created )
			? __( 'Guest', 'wcssc' )
			: $name;
	}

	/**
	 * Extra list columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		$date = $columns['date'] ?? null;
		unset( $columns['date'] );

		$columns['wcssc_type']   = __( 'Type', 'wcssc' );
		$columns['wcssc_items']  = __( 'Items', 'wcssc' );
		$columns['wcssc_views']  = __( 'Views', 'wcssc' );
		$columns['wcssc_loads']  = __( 'Loads', 'wcssc' );
		$columns['wcssc_orders'] = __( 'Orders', 'wcssc' );

		if ( $date ) {
			$columns['date'] = $date;
		}

		/**
		 * Filters the columns of the cart list. Render added columns with the
		 * manage_wcssc-cart_posts_custom_column action.
		 *
		 * @since 3.0.0
		 *
		 * @param array<string, string> $columns Columns.
		 */
		return (array) apply_filters( 'wcssc_cart_list_columns', $columns );
	}

	/**
	 * Row actions of the cart list.
	 *
	 * @param array    $actions Actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public function row_actions( $actions, $post ) {
		if ( ! $post instanceof \WP_Post || PostType::NAME !== $post->post_type ) {
			return $actions;
		}

		$cart = $this->carts->find( (int) $post->ID );

		if ( ! $cart ) {
			return $actions;
		}

		/**
		 * Filters the row actions of a cart in the cart list.
		 *
		 * @since 3.0.0
		 *
		 * @param array<string, string> $actions Action links keyed by id.
		 * @param SharedCart            $cart    Cart.
		 */
		return (array) apply_filters( 'wcssc_cart_row_actions', $actions, $cart );
	}

	/**
	 * Column content.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post id.
	 */
	public function column( $column, $post_id ): void {
		$cart = $this->carts->find( (int) $post_id );

		if ( ! $cart instanceof SharedCart ) {
			return;
		}

		switch ( $column ) {
			case 'wcssc_type':
				echo esc_html( $cart->is_saved() ? __( 'Saved', 'wcssc' ) : __( 'Shared link', 'wcssc' ) );
				break;
			case 'wcssc_items':
				echo esc_html( (string) $cart->item_count() );
				break;
			case 'wcssc_views':
			case 'wcssc_loads':
			case 'wcssc_orders':
				echo esc_html( (string) $cart->stat( substr( $column, 6 ) ) );
				break;
		}
	}
}
