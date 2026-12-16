<?php
/**
 * Route wcssc/v2/stats.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Http;

use Ankit\WCSSC\Admin\Capability;
use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\Event;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * Activity summary for store managers: GET wcssc/v2/stats?days=30, and the
 * latest events with GET wcssc/v2/stats/events?cart_id=&limit=.
 */
final class StatsController extends \WP_REST_Controller implements Hookable {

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
	protected $rest_base = 'stats';

	/**
	 * Stats.
	 *
	 * @var StatsService
	 */
	private $stats;

	/**
	 * Constructor.
	 *
	 * @param StatsService $stats Stats.
	 */
	public function __construct( StatsService $stats ) {
		$this->stats = $stats;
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
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => array(
						'days' => array(
							'type'    => 'integer',
							'default' => 30,
							'minimum' => 1,
							'maximum' => 366,
						),
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/events',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_events' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => array(
						'cart_id' => array(
							'type'    => 'integer',
							'default' => 0,
							'minimum' => 0,
						),
						'limit'   => array(
							'type'    => 'integer',
							'default' => 20,
							'minimum' => 1,
							'maximum' => 100,
						),
					),
				),
			)
		);
	}

	/**
	 * Store managers only.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		if ( Capability::current_user_can() ) {
			return true;
		}

		return new WP_Error( 'wcssc_forbidden', __( 'Sorry, you are not allowed to view cart activity.', 'wcssc' ), array( 'status' => rest_authorization_required_code() ) );
	}

	/**
	 * Summary.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function get_items( $request ) {
		return new WP_REST_Response( $this->stats->overview( (int) $request['days'] ) );
	}

	/**
	 * Latest events.
	 *
	 * @param WP_REST_Request $request Request.
	 */
	public function get_events( $request ): WP_REST_Response {
		return new WP_REST_Response(
			array_map(
				static function ( Event $event ): array {
					return array(
						'id'           => $event->id(),
						'type'         => $event->type(),
						'label'        => StatsService::label( $event->type() ),
						'cart_id'      => $event->cart_id(),
						'channel'      => $event->channel(),
						'order_id'     => $event->order_id(),
						'amount'       => $event->amount(),
						'currency'     => $event->currency(),
						'utm_source'   => $event->utm( 'source' ),
						'utm_medium'   => $event->utm( 'medium' ),
						'utm_campaign' => $event->utm( 'campaign' ),
						'created'      => $event->created_at()->format( DATE_ATOM ),
					);
				},
				$this->stats->recent( (int) $request['limit'], (int) $request['cart_id'] )
			)
		);
	}
}
