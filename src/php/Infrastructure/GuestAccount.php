<?php
/**
 * The user that owns carts shared by guests.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Contracts\Hookable;

defined( 'ABSPATH' ) || exit;

/**
 * Carts shared by guests are stored with this user as their author (the user and
 * its "wcssc_user" option exist since 2.x). It is a placeholder, not a person:
 *
 * - The plugin only trusts a user it created itself. A user someone registered
 *   under the name "wcssc_user" is never adopted, otherwise its owner would own
 *   every cart shared by guests.
 * - It has no role, cannot sign in, has no application passwords and cannot
 *   reset its password.
 */
final class GuestAccount implements Hookable {

	const LOGIN       = 'wcssc_user';
	const OPTION      = 'wcssc_user';
	const MARKER_META = '_wcssc_guest_account';

	// Users that were the guest owner before the plugin replaced them: user id => time replaced.
	const FORMER_OPTION = 'wcssc_former_guest_users';

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_filter( 'authenticate', array( $this, 'refuse_sign_in' ), 99 );
		add_filter( 'determine_current_user', array( $this, 'refuse_current_user' ), 99 );
		add_filter( 'wp_is_application_passwords_available_for_user', array( $this, 'refuse_for_guest' ), 10, 2 );
		add_filter( 'allow_password_reset', array( $this, 'refuse_password_reset' ), 10, 2 );
	}

	/**
	 * Returns the id of the guest user, creating it if needed, and keeps it locked down.
	 */
	public static function ensure(): int {
		$id   = (int) get_option( self::OPTION, 0 );
		$user = $id > 0 ? get_userdata( $id ) : false;

		if ( $user && self::is_trusted( $user ) ) {
			self::lock_down( $user );
			return (int) $user->ID;
		}

		// 2.x created the user without storing the option on some sites: only a user
		// that looks like the one 2.x created is taken over, never one a person registered.
		$existing = get_user_by( 'login', self::LOGIN );

		if ( $existing && self::is_trusted( $existing ) ) {
			$user = $existing;
		} else {
			$user = self::create( $existing ? self::LOGIN . '_' . strtolower( wp_generate_password( 8, false ) ) : self::LOGIN );
		}

		if ( ! $user ) {
			return 0;
		}

		if ( $id > 0 && $id !== (int) $user->ID && get_userdata( $id ) ) {
			self::remember_former( $id );
		}

		self::lock_down( $user );
		update_option( self::OPTION, (int) $user->ID, true );

		return (int) $user->ID;
	}

	/**
	 * Whether a user id is the guest user. Only compares with the stored option, so
	 * it is cheap enough for authentication filters.
	 *
	 * @param int $user_id User id.
	 */
	public static function is_guest( int $user_id ): bool {
		return $user_id > 0 && (int) get_option( self::OPTION, 0 ) === $user_id;
	}

	/**
	 * Whether a cart was shared by a guest: it belongs to the guest user, or to a user
	 * that was the guest owner when the cart was created and has been replaced since.
	 *
	 * @param int      $author_id  Cart author.
	 * @param int|null $created_at When the cart was created (Unix time), null if unknown.
	 */
	public static function owns_as_guest( int $author_id, ?int $created_at ): bool {
		if ( $author_id <= 0 || self::is_guest( $author_id ) ) {
			return true;
		}

		return self::was_guest_owner( (array) get_option( self::FORMER_OPTION, array() ), $author_id, $created_at );
	}

	/**
	 * Whether a user was the guest owner when a cart was created.
	 *
	 * @param array    $former     Former guest users: user id => time replaced.
	 * @param int      $author_id  Cart author.
	 * @param int|null $created_at When the cart was created (Unix time), null if unknown.
	 */
	public static function was_guest_owner( array $former, int $author_id, ?int $created_at ): bool {
		if ( ! isset( $former[ $author_id ] ) || null === $created_at ) {
			return false;
		}

		// Carts the user created after it was replaced are its own.
		return $created_at <= (int) $former[ $author_id ];
	}

	/**
	 * Whether the plugin may use a user as the guest owner.
	 *
	 * @param \WP_User $user User.
	 */
	public static function is_trusted( \WP_User $user ): bool {
		return self::looks_like_guest_account(
			(string) $user->user_login,
			(string) $user->user_email,
			(bool) get_user_meta( (int) $user->ID, self::MARKER_META, true )
		);
	}

	/**
	 * Users the plugin created carry a marker. Users 2.x created have no marker but
	 * have the "wcssc_user" login and no email address: WordPress and WooCommerce
	 * registration both require an email, so a person cannot register one like it.
	 *
	 * @param string $login  User login.
	 * @param string $email  User email.
	 * @param bool   $marked Whether the user carries the plugin's marker.
	 */
	public static function looks_like_guest_account( string $login, string $email, bool $marked ): bool {
		if ( '' !== trim( $email ) ) {
			return false;
		}

		return $marked || self::LOGIN === $login;
	}

	/**
	 * Refuses sign-in as the guest user, whatever the credentials.
	 *
	 * @param \WP_User|\WP_Error|null $user Authenticated user so far.
	 * @return \WP_User|\WP_Error|null
	 */
	public function refuse_sign_in( $user ) {
		if ( $user instanceof \WP_User && self::is_guest( (int) $user->ID ) ) {
			return new \WP_Error( 'wcssc_guest_account', __( 'This account cannot be used to sign in.', 'wcssc' ) );
		}

		return $user;
	}

	/**
	 * Treats a request authenticated as the guest user as anonymous, e.g. a cookie
	 * issued before it was locked down or by a plugin that skips "authenticate".
	 *
	 * @param int|false $user_id User id.
	 * @return int|false
	 */
	public function refuse_current_user( $user_id ) {
		return ( $user_id && self::is_guest( (int) $user_id ) ) ? 0 : $user_id;
	}

	/**
	 * Disables application passwords for the guest user.
	 *
	 * @param bool     $available Whether they are available.
	 * @param \WP_User $user      User.
	 */
	public function refuse_for_guest( $available, $user ): bool {
		return ( $user instanceof \WP_User && self::is_guest( (int) $user->ID ) ) ? false : (bool) $available;
	}

	/**
	 * Disables password resets for the guest user.
	 *
	 * @param bool|\WP_Error $allow   Whether to allow it.
	 * @param int            $user_id User id.
	 * @return bool|\WP_Error
	 */
	public function refuse_password_reset( $allow, $user_id ) {
		return self::is_guest( (int) $user_id ) ? false : $allow;
	}

	/**
	 * Records a user the plugin stops using as the guest owner, so that the carts
	 * guests shared under it are still shown as shared by a guest.
	 *
	 * @param int $user_id User id.
	 */
	private static function remember_former( int $user_id ): void {
		$former = (array) get_option( self::FORMER_OPTION, array() );

		if ( ! isset( $former[ $user_id ] ) ) {
			$former[ $user_id ] = time();
			update_option( self::FORMER_OPTION, $former, false );
		}
	}

	/**
	 * Creates the guest user.
	 *
	 * @param string $login Login.
	 * @return \WP_User|null
	 */
	private static function create( string $login ): ?\WP_User {
		$id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_pass'    => wp_generate_password( 64, true, true ),
				'display_name' => __( 'Guest shopper', 'wcssc' ),
				'role'         => '',
			)
		);

		if ( is_wp_error( $id ) ) {
			return null;
		}

		$user = get_userdata( (int) $id );

		return $user ? $user : null;
	}

	/**
	 * Marks the user, removes its roles and capabilities and ends its sessions. Only writes when
	 * something changed (2.x gave it the default role, other plugins may add one).
	 *
	 * @param \WP_User $user Guest user.
	 */
	private static function lock_down( \WP_User $user ): void {
		if ( ! get_user_meta( (int) $user->ID, self::MARKER_META, true ) ) {
			update_user_meta( (int) $user->ID, self::MARKER_META, 1 );

			if ( class_exists( '\WP_Session_Tokens' ) ) {
				\WP_Session_Tokens::get_instance( (int) $user->ID )->destroy_all();
			}
		}

		// Roles and capabilities granted one by one both live in "caps".
		if ( $user->caps ) {
			$user->remove_all_caps();
		}
	}
}
