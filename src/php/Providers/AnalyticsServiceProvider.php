<?php
/**
 * Cart activity.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Application\Analytics\EventRecorder;
use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Http\StatsController;
use Ankit\WCSSC\Infrastructure\Database\TableEventStore;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Infrastructure\VisitorHasher;
use Ankit\WCSSC\Maintenance\EventsPruner;
use Ankit\WCSSC\Maintenance\StatsRollup;

defined( 'ABSPATH' ) || exit;

/**
 * Events table, recording, daily totals and the stats route.
 */
final class AnalyticsServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set( EventStore::class, static fn() => new TableEventStore() );
		$c->set( VisitorHasher::class, static fn() => new VisitorHasher() );
		$c->set(
			EventRecorder::class,
			static fn( Container $c ) => new EventRecorder(
				$c->get( EventStore::class ),
				$c->get( SettingsRepository::class ),
				$c->get( VisitorHasher::class )
			)
		);
		$c->set( StatsService::class, static fn( Container $c ) => new StatsService( $c->get( EventStore::class ) ) );
		$c->set( StatsController::class, static fn( Container $c ) => new StatsController( $c->get( StatsService::class ) ) );
		$c->set( StatsRollup::class, static fn( Container $c ) => new StatsRollup( $c->get( EventStore::class ) ) );
		$c->set(
			EventsPruner::class,
			static fn( Container $c ) => new EventsPruner( $c->get( EventStore::class ), $c->get( SettingsRepository::class ) )
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		$c->get( EventRecorder::class )->register();
		$c->get( StatsController::class )->register();
		$c->get( StatsRollup::class )->register();
		$c->get( EventsPruner::class )->register();
	}
}
