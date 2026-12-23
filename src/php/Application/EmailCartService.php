<?php
/**
 * Emails a shared cart link.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Domain\SharedCart;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * The body comes from the merchant's template and the link is always built on the
 * server from a stored cart, so the endpoint cannot be used to email arbitrary text.
 */
class EmailCartService {

	/**
	 * Repository.
	 *
	 * @var CartRepository
	 */
	private $carts;

	/**
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param CartRepository     $carts    Repository.
	 * @param SettingsRepository $settings Settings.
	 */
	public function __construct( CartRepository $carts, SettingsRepository $settings ) {
		$this->carts    = $carts;
		$this->settings = $settings;
	}

	/**
	 * Sends the email.
	 *
	 * @param SharedCart $cart    Cart.
	 * @param string     $to      Recipient.
	 * @param string     $subject Subject, optional.
	 * @param array      $fields  Values of the extra Email form fields (EmailFields), already cleaned.
	 * @throws CartException When the address is invalid or sending fails.
	 */
	public function send( SharedCart $cart, string $to, string $subject = '', array $fields = array() ): void {
		$to = sanitize_email( $to );

		if ( ! is_email( $to ) ) {
			throw new CartException( 'wcssc_invalid_email', __( 'Please enter a valid email address.', 'wcssc' ) );
		}

		$subject = trim( preg_replace( '/[\r\n]+/', ' ', wp_strip_all_tags( $subject ) ) );
		$subject = '' !== $subject
			? mb_substr( $subject, 0, 150 )
			/* translators: %s: site name. */
			: sprintf( __( 'A cart from %s was shared with you', 'wcssc' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );

		$body    = $this->body( add_query_arg( 'via', 'email', $this->carts->url( $cart ) ) );
		$headers = array( 'Content-Type: text/plain; charset=UTF-8' );

		if ( '' !== $this->settings->email_from() ) {
			$name      = str_replace( array( "\r", "\n", '<', '>' ), '', $this->settings->email_from_name() );
			$headers[] = 'From: ' . ( '' !== $name ? $name . ' ' : '' ) . '<' . $this->settings->email_from() . '>';
		}

		/**
		 * Filters the share email before it is sent.
		 *
		 * @since 3.0.0
		 * @since 3.1.2 The $fields argument.
		 *
		 * @param array                 $email  { to, subject, body, headers }.
		 * @param SharedCart            $cart   Cart.
		 * @param array<string, string> $fields Values of the extra Email form fields (wcssc_email_fields), keyed by id.
		 */
		$email = apply_filters(
			'wcssc_share_email',
			array(
				'to'      => $to,
				'subject' => $subject,
				'body'    => $body,
				'headers' => $headers,
			),
			$cart,
			$fields
		);

		if ( ! wp_mail( $email['to'], $email['subject'], $email['body'], $email['headers'] ) ) {
			throw new CartException( 'wcssc_email_failed', __( 'The email could not be sent right now. Please try again later.', 'wcssc' ), 500 );
		}

		/**
		 * Fires after a cart was emailed.
		 *
		 * @since 3.0.0
		 *
		 * @param SharedCart $cart Cart.
		 * @param string     $to   Recipient.
		 */
		do_action( 'wcssc_cart_emailed', $cart, $to );
	}

	/**
	 * Replaces the template placeholders.
	 *
	 * @param string $link Cart URL.
	 */
	public function body( string $link ): string {
		return strtr(
			$this->settings->email_body(),
			array(
				'{cart_link}' => $link,
				'{blogname}'  => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
				'{siteurl}'   => home_url( '/' ),
			)
		);
	}
}
