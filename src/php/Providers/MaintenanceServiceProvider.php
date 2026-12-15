<?php
/**
 * Background jobs.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Maintenance\ExpiredCartsCleaner;
use Ankit\WCSSC\Maintenance\LegacyCartMigrator;

defined( 'ABSPATH' ) || exit;

/**
 * Action Scheduler jobs.
 */
final class MaintenanceServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set(
			ExpiredCartsCleaner::class,
			static fn( Container $c ) => new ExpiredCartsCleaner( $c->get( CartRepository::class ), $c->get( SettingsRepository::class ) )
		);
		$c->set( LegacyCartMigrator::class, static fn( Container $c ) => new LegacyCartMigrator( $c->get( CartRepository::class ) ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		$c->get( ExpiredCartsCleaner::class )->register();
		$c->get( LegacyCartMigrator::class )->register();
	}
}
