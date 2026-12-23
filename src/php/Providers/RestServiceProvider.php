<?php
/**
 * REST API.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Application\EmailCartService;
use Ankit\WCSSC\Application\EmailFields;
use Ankit\WCSSC\Application\HumanVerification;
use Ankit\WCSSC\Application\SavedCartsService;
use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Http\CartsController;
use Ankit\WCSSC\Http\EmailController;
use Ankit\WCSSC\Http\SeenController;
use Ankit\WCSSC\Http\ShareController;
use Ankit\WCSSC\Infrastructure\RateLimiter;
use Ankit\WCSSC\Infrastructure\SettingsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * The wcssc/v2 routes.
 */
final class RestServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set(
			ShareController::class,
			static fn( Container $c ) => new ShareController(
				$c->get( ShareCartService::class ),
				$c->get( CaptchaVerifier::class ),
				$c->get( HumanVerification::class ),
				$c->get( RateLimiter::class )
			)
		);
		$c->set(
			CartsController::class,
			static fn( Container $c ) => new CartsController(
				$c->get( ShareCartService::class ),
				$c->get( SavedCartsService::class )
			)
		);
		$c->set( SeenController::class, static fn( Container $c ) => new SeenController( $c->get( SeenTracker::class ) ) );
		$c->set(
			EmailController::class,
			static fn( Container $c ) => new EmailController(
				$c->get( ShareCartService::class ),
				$c->get( EmailCartService::class ),
				$c->get( CaptchaVerifier::class ),
				$c->get( HumanVerification::class ),
				$c->get( RateLimiter::class ),
				$c->get( SettingsRepository::class ),
				$c->get( EmailFields::class )
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		$c->get( ShareController::class )->register();
		$c->get( CartsController::class )->register();
		$c->get( EmailController::class )->register();
		$c->get( SeenController::class )->register();
	}
}
