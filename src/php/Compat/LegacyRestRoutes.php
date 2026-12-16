<?php
/**
 * The 2.x REST routes (wcssc/v1).
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Compat;

use Ankit\WCSSC\Application\EmailCartService;
use Ankit\WCSSC\Application\SavedCartsService;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Http\EmailController;
use Ankit\WCSSC\Infrastructure\PostType;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Thin adapters that keep the 2.x request and response shapes, backed by the 3.x
 * services. Responses carry a Deprecation header pointing to wcssc/v2.
 *
 * @deprecated 3.0.0 Use the wcssc/v2 routes.
 */
final class LegacyRestRoutes implements Hookable {

	/**
	 * Share service.
	 *
	 * @var ShareCartService
	 */
	private $share;

	/**
	 * Saved carts service.
	 *
	 * @var SavedCartsService
	 */
	private $saved;

	/**
	 * Email service.
	 *
	 * @var EmailCartService
	 */
	private $email;

	/**
	 * The v2 email controller, reused for its captcha and rate limit checks.
	 *
	 * @var EmailController
	 */
	private $email_controller;

	/**
	 * Constructor.
	 *
	 * @param ShareCartService  $share            Share service.
	 * @param SavedCartsService $saved            Saved carts service.
	 * @param EmailCartService  $email            Email service.
	 * @param EmailController   $email_controller v2 email controller.
	 */
	public function __construct( ShareCartService $share, SavedCartsService $saved, EmailCartService $email, EmailController $email_controller ) {
		$this->share            = $share;
		$this->saved            = $saved;
		$this->email            = $email;
		$this->email_controller = $email_controller;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Registers wcssc/v1/get-link, save-cart and email-cart.
	 */
	public function register_routes(): void {
		register_rest_route(
			'wcssc/v1',
			'/get-link',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'get_link' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			'wcssc/v1',
			'/save-cart',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'save_cart' ),
				'permission_callback' => 'is_user_logged_in',
			)
		);

		register_rest_route(
			'wcssc/v1',
			'/email-cart',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'email_cart' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Version 2.x get-link: returns { link }.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_link( WP_REST_Request $request ): WP_REST_Response {
		try {
			$cart = $this->share->share_current_cart( get_current_user_id() );
		} catch ( CartException $e ) {
			return $this->deprecated( new WP_REST_Response( 'Forbidden!', 403 ) );
		}

		return $this->deprecated( new WP_REST_Response( array( 'link' => $this->share->url( $cart ) ), 200 ) );
	}

	/**
	 * 2.x: title and content fields, returns { success, message }.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function save_cart( WP_REST_Request $request ): WP_REST_Response {
		try {
			$this->saved->save_current_cart(
				get_current_user_id(),
				sanitize_text_field( (string) $request->get_param( 'title' ) ),
				sanitize_textarea_field( (string) $request->get_param( 'content' ) )
			);
		} catch ( CartException $e ) {
			return $this->deprecated( $this->result( false, $e->getMessage() ) );
		}

		return $this->deprecated( $this->result( true, __( 'Cart created successfully', 'wcssc' ) ) );
	}

	/**
	 * 2.x: to, title and link fields, returns { success, message }. The link must
	 * point to a stored cart; any other URL is refused.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function email_cart( WP_REST_Request $request ): WP_REST_Response {
		$check = $this->email_controller->guard( '' );

		if ( is_wp_error( $check ) ) {
			return $this->deprecated( $this->result( false, $check->get_error_message() ) );
		}

		$token = $this->token_from_link( esc_url_raw( (string) $request->get_param( 'link' ) ) );

		try {
			$cart = $this->share->get( $token );
			$this->email->send( $cart, (string) $request->get_param( 'to' ), (string) $request->get_param( 'title' ) );
		} catch ( CartException $e ) {
			return $this->deprecated( $this->result( false, __( 'Error: Email cannot be sent at this moment.', 'wcssc' ) ) );
		}

		return $this->deprecated( $this->result( true, __( 'Email sent successfully', 'wcssc' ) ) );
	}

	/**
	 * Extracts the cart token from a cart URL on this site.
	 *
	 * @param string $link URL.
	 */
	private function token_from_link( string $link ): string {
		if ( '' === $link || wp_parse_url( $link, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			return '';
		}

		$post_id = url_to_postid( $link );

		if ( $post_id && PostType::NAME === get_post_type( $post_id ) ) {
			return (string) get_post_field( 'post_name', $post_id );
		}

		if ( preg_match( '#/wcssc-cart/([A-Za-z0-9\-]+)/?#', (string) wp_parse_url( $link, PHP_URL_PATH ), $matches ) ) {
			return $matches[1];
		}

		return '';
	}

	/**
	 * 2.x result shape.
	 *
	 * @param bool   $success Success.
	 * @param string $message Message.
	 */
	private function result( bool $success, string $message ): WP_REST_Response {
		return new WP_REST_Response(
			array(
				'success' => $success,
				'message' => $message,
			)
		);
	}

	/**
	 * Adds deprecation headers.
	 *
	 * @param WP_REST_Response $response Response.
	 */
	private function deprecated( WP_REST_Response $response ): WP_REST_Response {
		$response->header( 'Deprecation', 'true' );
		$response->header( 'Link', '<' . rest_url( 'wcssc/v2' ) . '>; rel="successor-version"' );

		return $response;
	}
}
