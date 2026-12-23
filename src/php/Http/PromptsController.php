<?php
/**
 * Route wcssc/v2/prompts/<id>/dismiss.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Http;

use Ankit\WCSSC\Application\Prompts\PromptActions;
use Ankit\WCSSC\Contracts\Hookable;
use Ankit\WCSSC\Domain\Prompts\Dismissal;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

/**
 * POST wcssc/v2/prompts/<id>/dismiss with { action: close|snooze|forever|undo, days }:
 * closes an admin prompt for the current user. Users only change their own state.
 */
final class PromptsController extends \WP_REST_Controller implements Hookable {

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
	protected $rest_base = 'prompts';

	/**
	 * Actions.
	 *
	 * @var PromptActions
	 */
	private $actions;

	/**
	 * Constructor.
	 *
	 * @param PromptActions $actions Actions.
	 */
	public function __construct( PromptActions $actions ) {
		$this->actions = $actions;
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
			'/' . $this->rest_base . '/(?P<id>[a-z0-9_-]{1,' . Dismissal::MAX_ID_LENGTH . '})/dismiss',
			array(
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'dismiss' ),
					'permission_callback' => array( $this, 'dismiss_permissions_check' ),
					'args'                => array(
						'action' => array(
							'type'    => 'string',
							'enum'    => PromptActions::ACTIONS,
							'default' => PromptActions::CLOSE,
						),
						'days'   => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => PromptActions::MAX_SNOOZE_DAYS,
						),
					),
				),
			)
		);
	}

	/**
	 * Any logged-in user may close prompts shown to them.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function dismiss_permissions_check( $request ) {
		if ( ! is_user_logged_in() || ! current_user_can( 'read' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Sorry, you are not allowed to do that.', 'wcssc' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * Runs the action.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function dismiss( $request ) {
		$id     = (string) $request['id'];
		$action = (string) $request['action'];
		$days   = (int) ( $request['days'] ?? 0 );

		if ( ! $this->actions->is_valid( $id, $action, $days ) ) {
			return new WP_Error( 'wcssc_invalid_prompt_action', __( 'This prompt action is not valid.', 'wcssc' ), array( 'status' => 400 ) );
		}

		$dismissal = $this->actions->run( get_current_user_id(), $id, $action, $days );

		$response = new WP_REST_Response( self::payload( $id, $dismissal ) );
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}

	/**
	 * Response data.
	 *
	 * @param string         $id        Prompt id.
	 * @param Dismissal|null $dismissal Stored dismissal, null if the prompt shows.
	 * @return array{id: string, hidden: bool, permanent: bool, expires_at: int|null, count: int}
	 */
	public static function payload( string $id, ?Dismissal $dismissal ): array {
		return array(
			'id'         => $id,
			'hidden'     => null !== $dismissal,
			'permanent'  => null !== $dismissal && $dismissal->is_permanent(),
			'expires_at' => null !== $dismissal && ! $dismissal->is_permanent() ? $dismissal->expires_at() : null,
			'count'      => null !== $dismissal ? $dismissal->count() : 0,
		);
	}
}
