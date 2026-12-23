<?php
/**
 * Route wcssc/v2/seen/<key>.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Http;

use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\Identifier;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * POST wcssc/v2/seen/<key>: records that the current user has seen something
 * (for "new" markers on parts of a screen that open without a page load, such as
 * a popover). Users only change their own record.
 */
final class SeenController extends \WP_REST_Controller implements Hookable {

	/**
	 * Route namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'wcssc/v2';

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'seen';

	/**
	 * Tracker.
	 *
	 * @var SeenTracker
	 */
	private $seen;

	/**
	 * Constructor.
	 *
	 * @param SeenTracker $seen Tracker.
	 */
	public function __construct( SeenTracker $seen ) {
		$this->seen = $seen;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/(?P<key>' . Identifier::PATTERN . ')',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'mark' ),
					'permission_callback' => array( $this, 'mark_permissions_check' ),
				),
			)
		);
	}

	/**
	 * Any logged-in user may record what they have seen.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function mark_permissions_check( $request ) {
		if ( ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'wcssc' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * Records the key.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function mark( $request ): WP_REST_Response {
		$key   = (string) $request['key'];
		$user  = get_current_user_id();
		$first = $this->seen->mark_seen( $user, $key );

		$response = new WP_REST_Response(
			array(
				'key'     => $key,
				'first'   => $first,
				'seen_at' => $this->seen->seen_at( $user, $key ),
			)
		);
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}
}
