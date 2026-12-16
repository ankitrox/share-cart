<?php
/**
 * POST wcssc/v2/share
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Http;

use Ankit\WCSSC\Application\HumanVerification;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Infrastructure\RateLimiter;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Creates (or returns) the share link of the visitor's current cart.
 */
final class ShareController extends AbstractController {

	/**
	 * Captcha verifier.
	 *
	 * @var CaptchaVerifier
	 */
	private $captcha;

	/**
	 * Human verification tokens.
	 *
	 * @var HumanVerification
	 */
	private $human;

	/**
	 * Rate limiter.
	 *
	 * @var RateLimiter
	 */
	private $limiter;

	/**
	 * Constructor.
	 *
	 * @param ShareCartService  $share   Share service.
	 * @param CaptchaVerifier   $captcha Captcha.
	 * @param HumanVerification $human   Human verification.
	 * @param RateLimiter       $limiter Rate limiter.
	 */
	public function __construct( ShareCartService $share, CaptchaVerifier $captcha, HumanVerification $human, RateLimiter $limiter ) {
		parent::__construct( $share );
		$this->captcha = $captcha;
		$this->human   = $human;
		$this->limiter = $limiter;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/share',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'captcha'      => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'verification' => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				),
				'schema' => array( $this, 'get_public_item_schema' ),
			)
		);
	}

	/**
	 * Creates the link.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create_item( $request ) {
		$ip = RateLimiter::client_key();

		if ( ! $this->limiter->attempt( 'share', $ip, 30, 10 * MINUTE_IN_SECONDS ) ) {
			return $this->rate_limited();
		}

		$verification = '';

		if ( $this->captcha->is_enabled() ) {
			$verification = (string) $request['verification'];

			if ( '' === $verification || ! $this->human->verify( $verification ) ) {
				if ( ! $this->captcha->verify( (string) $request['captcha'], $ip ) ) {
					return new WP_Error( 'wcssc_captcha_failed', __( 'Please confirm you are not a robot.', 'wcssc' ), array( 'status' => 403 ) );
				}

				$verification = $this->human->issue();
			}
		}

		try {
			$cart = $this->share->share_current_cart( get_current_user_id() );
		} catch ( CartException $e ) {
			return $this->error( $e );
		}

		$payload                 = $this->cart_payload( $cart );
		$payload['verification'] = $verification;

		return $this->respond( $payload );
	}
}
