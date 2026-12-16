<?php
/**
 * Base REST controller.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Http;

use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Domain\SharedCart;
use WP_Error;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Shared helpers for the wcssc/v2 controllers.
 */
abstract class AbstractController extends \WP_REST_Controller implements Hookable {

	/**
	 * Route namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'wcssc/v2';

	/**
	 * Share service, used to build cart payloads.
	 *
	 * @var ShareCartService
	 */
	protected $share;

	/**
	 * Constructor.
	 *
	 * @param ShareCartService $share Share service.
	 */
	public function __construct( ShareCartService $share ) {
		$this->share = $share;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Converts a domain error into a REST error.
	 *
	 * @param CartException $e Error.
	 */
	protected function error( CartException $e ): WP_Error {
		return new WP_Error( $e->error_code(), $e->getMessage(), array( 'status' => $e->status() ) );
	}

	/**
	 * Generic "too many requests" error.
	 */
	protected function rate_limited(): WP_Error {
		return new WP_Error( 'wcssc_rate_limited', __( 'Too many requests. Please wait a moment and try again.', 'wcssc' ), array( 'status' => 429 ) );
	}

	/**
	 * Public representation of a cart.
	 *
	 * @param SharedCart $cart Cart.
	 * @return array<string, mixed>
	 */
	protected function cart_payload( SharedCart $cart ): array {
		$created = $cart->created_at();

		$payload = array(
			'id'          => $cart->is_saved() ? $cart->id() : null,
			'token'       => $cart->token(),
			'title'       => $this->share->display_title( $cart ),
			'description' => $cart->description(),
			'url'         => $this->share->url( $cart ),
			'load_url'    => $this->share->load_url( $cart ),
			'item_count'  => $cart->item_count(),
			'line_count'  => count( $cart->items() ),
			'created'     => $created ? $created->format( DATE_ATOM ) : null,
		);

		/**
		 * Filters a cart in wcssc/v2 responses, e.g. to add a short link or QR code URL.
		 *
		 * @since 3.0.0
		 *
		 * @param array<string, mixed> $payload Response data.
		 * @param SharedCart           $cart    Cart.
		 */
		return (array) apply_filters( 'wcssc_rest_cart_response', $payload, $cart );
	}

	/**
	 * Schema of a cart payload.
	 *
	 * @return array<string, mixed>
	 */
	public function get_item_schema() {
		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'wcssc_cart',
			'type'       => 'object',
			'properties' => array(
				'id'          => array( 'type' => array( 'integer', 'null' ) ),
				'token'       => array( 'type' => 'string' ),
				'title'       => array( 'type' => 'string' ),
				'description' => array( 'type' => 'string' ),
				'url'         => array(
					'type'   => 'string',
					'format' => 'uri',
				),
				'load_url'    => array(
					'type'   => 'string',
					'format' => 'uri',
				),
				'item_count'  => array( 'type' => 'integer' ),
				'line_count'  => array( 'type' => 'integer' ),
				'created'     => array( 'type' => array( 'string', 'null' ) ),
			),
		);
	}

	/**
	 * JSON response.
	 *
	 * @param mixed $data   Data.
	 * @param int   $status Status.
	 */
	protected function respond( $data, int $status = 200 ): WP_REST_Response {
		$response = new WP_REST_Response( $data, $status );
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}
}
