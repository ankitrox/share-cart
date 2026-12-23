<?php
/**
 * Core services.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Application\Captcha\CaptchaFactory;
use Ankit\WCSSC\Application\EmailCartService;
use Ankit\WCSSC\Application\EmailFields;
use Ankit\WCSSC\Application\HumanVerification;
use Ankit\WCSSC\Application\LoadCartService;
use Ankit\WCSSC\Application\OrderAttribution;
use Ankit\WCSSC\Application\Preview\CartPreviewBuilder;
use Ankit\WCSSC\Application\SavedCartsService;
use Ankit\WCSSC\Application\Seen\SeenTracker;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Channels\ChannelRegistry;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\Clock;
use Ankit\WCSSC\Contracts\ProductCatalog;
use Ankit\WCSSC\Contracts\SeenStore;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Infrastructure\GuestAccount;
use Ankit\WCSSC\Infrastructure\LegacyCartNormalizer;
use Ankit\WCSSC\Infrastructure\PostType;
use Ankit\WCSSC\Infrastructure\PostTypeCartRepository;
use Ankit\WCSSC\Infrastructure\RateLimiter;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Infrastructure\SystemClock;
use Ankit\WCSSC\Infrastructure\TokenGenerator;
use Ankit\WCSSC\Infrastructure\UserMetaSeenStore;
use Ankit\WCSSC\Infrastructure\WooCartGateway;
use Ankit\WCSSC\Infrastructure\WooProductCatalog;
use Ankit\WCSSC\Install\Upgrader;

defined( 'ABSPATH' ) || exit;

/**
 * Domain, storage and application services.
 */
final class CoreServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set( SettingsRepository::class, static fn() => new SettingsRepository() );
		$c->set( Clock::class, static fn() => new SystemClock() );
		$c->set( SeenStore::class, static fn() => new UserMetaSeenStore() );
		$c->set( SeenTracker::class, static fn( Container $c ) => new SeenTracker( $c->get( SeenStore::class ), $c->get( Clock::class ) ) );
		$c->set( LegacyCartNormalizer::class, static fn() => new LegacyCartNormalizer() );
		$c->set( CartRepository::class, static fn( Container $c ) => new PostTypeCartRepository( $c->get( LegacyCartNormalizer::class ) ) );
		$c->set( WooCartGateway::class, static fn() => new WooCartGateway() );
		$c->set( ProductCatalog::class, static fn() => new WooProductCatalog() );
		$c->set( CartPreviewBuilder::class, static fn( Container $c ) => new CartPreviewBuilder( $c->get( ProductCatalog::class ) ) );
		$c->set( TokenGenerator::class, static fn() => new TokenGenerator() );
		$c->set( RateLimiter::class, static fn() => new RateLimiter() );
		$c->set( HumanVerification::class, static fn() => new HumanVerification() );
		$c->set( ChannelRegistry::class, static fn() => new ChannelRegistry() );
		$c->set( CaptchaVerifier::class, static fn( Container $c ) => CaptchaFactory::from_settings( $c->get( SettingsRepository::class ) ) );
		$c->set( PostType::class, static fn() => new PostType() );
		$c->set( GuestAccount::class, static fn() => new GuestAccount() );
		$c->set( Upgrader::class, static fn( Container $c ) => new Upgrader( $c->get( CartRepository::class ) ) );

		$c->set(
			ShareCartService::class,
			static fn( Container $c ) => new ShareCartService(
				$c->get( CartRepository::class ),
				$c->get( WooCartGateway::class ),
				$c->get( SettingsRepository::class ),
				$c->get( TokenGenerator::class )
			)
		);
		$c->set(
			SavedCartsService::class,
			static fn( Container $c ) => new SavedCartsService(
				$c->get( CartRepository::class ),
				$c->get( WooCartGateway::class ),
				$c->get( TokenGenerator::class )
			)
		);
		$c->set(
			LoadCartService::class,
			static fn( Container $c ) => new LoadCartService(
				$c->get( CartRepository::class ),
				$c->get( WooCartGateway::class ),
				$c->get( SettingsRepository::class )
			)
		);
		$c->set( EmailFields::class, static fn() => new EmailFields() );
		$c->set(
			EmailCartService::class,
			static fn( Container $c ) => new EmailCartService(
				$c->get( CartRepository::class ),
				$c->get( SettingsRepository::class )
			)
		);
		$c->set(
			OrderAttribution::class,
			static fn( Container $c ) => new OrderAttribution(
				$c->get( CartRepository::class ),
				$c->get( WooCartGateway::class )
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		add_action( 'init', array( $this, 'load_textdomain' ), 1 );

		$c->get( PostType::class )->register();
		$c->get( GuestAccount::class )->register();
		$c->get( Upgrader::class )->register();
		$c->get( OrderAttribution::class )->register();
	}

	/**
	 * Loads translations from languages/ (and the 2.x languages/<locale>/ folders).
	 */
	public function load_textdomain(): void {
		$locale = determine_locale();
		$legacy = WCSSC_PATH . 'languages/' . $locale . '/wcssc-' . $locale . '.mo';

		if ( file_exists( $legacy ) ) {
			load_textdomain( 'wcssc', $legacy );
		}

		load_plugin_textdomain( 'wcssc', false, dirname( plugin_basename( WCSSC_BASE_FILE ) ) . '/languages' );
	}
}
