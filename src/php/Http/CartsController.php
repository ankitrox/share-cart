<?php
/**
 * Routes under wcssc/v2/carts.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Http;

use Ankit\WCSSC\Application\SavedCartsService;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Domain\CartException;
use Ankit\WCSSC\Domain\SharedCart;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Saved carts of the logged-in customer: list, create from the current cart, delete.
 * Cookie authentication with the wp_rest nonce applies, as for any REST route.
 */
final class CartsController extends AbstractController {

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'carts';

	/**
	 * Saved carts service.
	 *
	 * @var SavedCartsService
	 */
	private $saved;

	/**
	 * Constructor.
	 *
	 * @param ShareCartService  $share Share service.
	 * @param SavedCartsService $saved Saved carts service.
	 */
	public function __construct( ShareCartService $share, SavedCartsService $saved ) {
		parent::__construct( $share );
		$this->saved = $saved;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'logged_in' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_item' ),
					'permission_callback' => array( $this, 'logged_in' ),
					'args'                => array(
						'title'       => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
						'description' => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_textarea_field',
						),
					),
				),
				'schema' => array( $this, 'get_public_item_schema' ),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<id>\d+)',
			array(
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete_item' ),
					'permission_callback' => array( $this, 'logged_in' ),
					'args'                => array(
						'id' => array(
							'type'              => 'integer',
							'required'          => true,
							'sanitize_callback' => 'absint',
						),
					),
				),
			)
		);
	}

	/**
	 * Permission: logged-in customers only.
	 *
	 * @return true|WP_Error
	 */
	public function logged_in() {
		if ( is_user_logged_in() ) {
			return true;
		}

		return new WP_Error( 'wcssc_login_required', __( 'Please log in to manage saved carts.', 'wcssc' ), array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Lists saved carts.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		return $this->respond(
			array_map(
				function ( SharedCart $cart ) {
					return $this->cart_payload( $cart );
				},
				$this->saved->for_user( get_current_user_id() )
			)
		);
	}

	/**
	 * Saves the current cart.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create_item( $request ) {
		try {
			$cart = $this->saved->save_current_cart( get_current_user_id(), (string) $request['title'], (string) $request['description'] );
		} catch ( CartException $e ) {
			return $this->error( $e );
		}

		return $this->respond( $this->cart_payload( $cart ), 201 );
	}

	/**
	 * Deletes a saved cart.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete_item( $request ) {
		try {
			$this->saved->delete( get_current_user_id(), (int) $request['id'] );
		} catch ( CartException $e ) {
			return $this->error( $e );
		}

		return $this->respond( array( 'deleted' => true ) );
	}
}
