<?php
/**
 * Backward compatibility with 2.x.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Application\EmailCartService;
use Ankit\WCSSC\Application\SavedCartsService;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Compat\LegacyRestRoutes;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Http\EmailController;

defined( 'ABSPATH' ) || exit;

/**
 * Everything that exists only to keep 2.x integrations working lives here.
 */
final class CompatServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set(
			LegacyRestRoutes::class,
			static fn( Container $c ) => new LegacyRestRoutes(
				$c->get( ShareCartService::class ),
				$c->get( SavedCartsService::class ),
				$c->get( EmailCartService::class ),
				$c->get( EmailController::class )
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		/**
		 * Filters whether the deprecated wcssc/v1 REST routes are registered.
		 *
		 * @since 3.0.0
		 */
		if ( apply_filters( 'wcssc_enable_legacy_rest_routes', true ) ) {
			$c->get( LegacyRestRoutes::class )->register();
		}
	}
}
