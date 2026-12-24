<?php
/**
 * Admin.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Admin\ActivityFormatter;
use Ankit\WCSSC\Admin\AdminHooks;
use Ankit\WCSSC\Admin\AdminMenu;
use Ankit\WCSSC\Admin\AdminTabs;
use Ankit\WCSSC\Admin\CartBoxes;
use Ankit\WCSSC\Admin\CartEditScreen;
use Ankit\WCSSC\Admin\CartMetaBoxes;
use Ankit\WCSSC\Admin\OpenGraphImageField;
use Ankit\WCSSC\Admin\OverviewPage;
use Ankit\WCSSC\Application\Analytics\StatsService;
use Ankit\WCSSC\Application\Preview\CartPreviewBuilder;
use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Admin\SettingsSchema;
use Ankit\WCSSC\Channels\ChannelRegistry;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\EventStore;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Placements\PlacementRegistry;
use Ankit\WCSSC\Privacy\PrivacyHandler;

defined( 'ABSPATH' ) || exit;

/**
 * Share Cart page, settings, notices, list columns, cart edit screen and privacy tools.
 */
final class AdminServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set(
			SettingsSchema::class,
			static fn( Container $c ) => new SettingsSchema(
				$c->get( ChannelRegistry::class ),
				$c->get( PlacementRegistry::class )
			)
		);
		$c->set(
			AdminHooks::class,
			static fn( Container $c ) => new AdminHooks(
				$c->get( SettingsSchema::class ),
				$c->get( CaptchaVerifier::class ),
				$c->get( CartRepository::class )
			)
		);
		$c->set( AdminTabs::class, static fn( Container $c ) => new AdminTabs( $c->get( SeenTracker::class ) ) );
		$c->set( OpenGraphImageField::class, static fn() => new OpenGraphImageField() );
		$c->set( ActivityFormatter::class, static fn( Container $c ) => new ActivityFormatter( $c->get( CartRepository::class ) ) );
		$c->set(
			OverviewPage::class,
			static fn( Container $c ) => new OverviewPage(
				$c->get( StatsService::class ),
				$c->get( ActivityFormatter::class ),
				$c->get( SettingsRepository::class )
			)
		);
		$c->set( AdminMenu::class, static fn( Container $c ) => new AdminMenu( $c->get( AdminTabs::class ), $c->get( OverviewPage::class ), $c->get( SeenTracker::class ) ) );
		$c->set( CartBoxes::class, static fn() => new CartBoxes() );
		$c->set( CartEditScreen::class, static fn( Container $c ) => new CartEditScreen( $c->get( CartBoxes::class ), $c->get( CartRepository::class ) ) );
		$c->set(
			CartMetaBoxes::class,
			static fn( Container $c ) => new CartMetaBoxes(
				$c->get( CartBoxes::class ),
				$c->get( CartRepository::class ),
				$c->get( CartPreviewBuilder::class ),
				$c->get( StatsService::class ),
				$c->get( ActivityFormatter::class )
			)
		);
		$c->set( PrivacyHandler::class, static fn( Container $c ) => new PrivacyHandler( $c->get( CartRepository::class ), $c->get( EventStore::class ) ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		$c->get( PrivacyHandler::class )->register();

		if ( is_admin() ) {
			$c->get( AdminHooks::class )->register();
			$c->get( OpenGraphImageField::class )->register();
			$c->get( AdminMenu::class )->register();
			$c->get( CartMetaBoxes::class )->register();
			$c->get( CartEditScreen::class )->register();
		}
	}
}
