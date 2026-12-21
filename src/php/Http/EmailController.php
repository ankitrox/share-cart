<?php
/**
 * POST wcssc/v2/email
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Http;

use Ankit\WCSSC\Application\EmailCartService;
use Ankit\WCSSC\Application\EmailFields;
use Ankit\WCSSC\Application\HumanVerification;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Infrastructure\RateLimiter;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Emails a stored cart. Rate limited per visitor, and protected by the captcha
 * when one is configured.
 */
final class EmailController extends AbstractController {

	/**
	 * Email service.
	 *
	 * @var EmailCartService
	 */
	private $email;

	/**
	 * Extra form fields.
	 *
	 * @var EmailFields|null
	 */
	private $fields;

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
	 * Settings.
	 *
	 * @var SettingsRepository
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param ShareCartService   $share    Share service.
	 * @param EmailCartService   $email    Email service.
	 * @param CaptchaVerifier    $captcha  Captcha.
	 * @param HumanVerification  $human    Human verification.
	 * @param RateLimiter        $limiter  Rate limiter.
	 * @param SettingsRepository $settings Settings.
	 * @param EmailFields|null   $fields   Extra form fields.
	 */
	public function __construct( ShareCartService $share, EmailCartService $email, CaptchaVerifier $captcha, HumanVerification $human, RateLimiter $limiter, SettingsRepository $settings, ?EmailFields $fields = null ) {
		parent::__construct( $share );
		$this->email    = $email;
		$this->captcha  = $captcha;
		$this->human    = $human;
		$this->limiter  = $limiter;
		$this->settings = $settings;
		$this->fields   = $fields;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/email',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => '__return_true',
					'args'                => array(
						'cart'         => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_key',
						),
						'to'           => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_email',
						),
						'subject'      => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'verification' => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
						'fields'       => array(
							'description'          => __( 'Values of the extra form fields (wcssc_email_fields), keyed by field id.', 'wcssc' ),
							'type'                 => 'object',
							'default'              => array(),
							'additionalProperties' => array( 'type' => array( 'string', 'number', 'boolean', 'null' ) ),
						),
					),
				),
			)
		);
	}

	/**
	 * Sends the email.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create_item( $request ) {
		$check = $this->guard( (string) $request['verification'] );

		if ( is_wp_error( $check ) ) {
			return $check;
		}

		try {
			$fields = $this->fields ? $this->fields->clean( $request['fields'] ) : array();
			$cart   = $this->share->get( (string) $request['cart'] );
			$this->email->send( $cart, (string) $request['to'], (string) $request['subject'], $fields );
		} catch ( CartException $e ) {
			return $this->error( $e );
		}

		return $this->respond(
			array(
				'success' => true,
				'message' => __( 'Email sent successfully.', 'wcssc' ),
			)
		);
	}

	/**
	 * Captcha and rate limit checks, shared with the 2.x endpoint.
	 *
	 * @param string $verification Human verification token.
	 * @return true|WP_Error
	 */
	public function guard( string $verification ) {
		if ( $this->captcha->verifies_on_server() && ! $this->human->verify( $verification ) ) {
			return new WP_Error( 'wcssc_captcha_failed', __( 'Please confirm you are not a robot.', 'wcssc' ), array( 'status' => 403 ) );
		}

		$client = is_user_logged_in() ? 'user:' . get_current_user_id() : RateLimiter::client_key();

		if ( ! $this->limiter->attempt( 'email', $client, $this->settings->email_rate_limit(), HOUR_IN_SECONDS ) ) {
			return $this->rate_limited();
		}

		return true;
	}
}
