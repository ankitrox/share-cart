<?php
/**
 * Front end.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Application\EmailFields;
use Ankit\WCSSC\Application\LinkPreviewText;
use Ankit\WCSSC\Application\LoadCartService;
use Ankit\WCSSC\Application\Preview\CartPreviewBuilder;
use Ankit\WCSSC\Application\ShareCartService;
use Ankit\WCSSC\Application\StructuredData\CartSchemaBuilder;
use Ankit\WCSSC\Channels\ChannelRegistry;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Frontend\AccountPage;
use Ankit\WCSSC\Frontend\Assets;
use Ankit\WCSSC\Frontend\CartQueryGuard;
use Ankit\WCSSC\Frontend\ClientConfig;
use Ankit\WCSSC\Frontend\LoadCartHandler;
use Ankit\WCSSC\Frontend\MountPoint;
use Ankit\WCSSC\Frontend\SharedCartPage;
use Ankit\WCSSC\Frontend\Shortcode;
use Ankit\WCSSC\Frontend\StructuredData;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Infrastructure\WooCartGateway;

defined( 'ABSPATH' ) || exit;

/**
 * Assets, mount points, shared cart pages and My Account.
 */
final class FrontendServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set(
			ClientConfig::class,
			static fn( Container $c ) => new ClientConfig(
				$c->get( SettingsRepository::class ),
				$c->get( ChannelRegistry::class ),
				$c->get( CaptchaVerifier::class ),
				$c->get( EmailFields::class )
			)
		);
		$c->set( Assets::class, static fn( Container $c ) => new Assets( $c->get( ClientConfig::class ) ) );
		$c->set( MountPoint::class, static fn( Container $c ) => new MountPoint( $c->get( Assets::class ) ) );
		$c->set(
			SharedCartPage::class,
			static fn( Container $c ) => new SharedCartPage(
				$c->get( CartRepository::class ),
				$c->get( ShareCartService::class ),
				$c->get( SettingsRepository::class ),
				$c->get( LinkPreviewText::class ),
				$c->get( CartPreviewBuilder::class )
			)
		);
		$c->set( CartSchemaBuilder::class, static fn() => new CartSchemaBuilder() );
		$c->set(
			StructuredData::class,
			static fn( Container $c ) => new StructuredData(
				$c->get( SharedCartPage::class ),
				$c->get( ShareCartService::class ),
				$c->get( SettingsRepository::class ),
				$c->get( LinkPreviewText::class ),
				$c->get( CartPreviewBuilder::class ),
				$c->get( CartSchemaBuilder::class )
			)
		);
		$c->set( LinkPreviewText::class, static fn( Container $c ) => new LinkPreviewText( $c->get( SettingsRepository::class ) ) );
		$c->set(
			LoadCartHandler::class,
			static fn( Container $c ) => new LoadCartHandler(
				$c->get( CartRepository::class ),
				$c->get( LoadCartService::class ),
				$c->get( WooCartGateway::class ),
				$c->get( ShareCartService::class )
			)
		);
		$c->set(
			AccountPage::class,
			static fn( Container $c ) => new AccountPage(
				$c->get( SettingsRepository::class ),
				$c->get( CartRepository::class ),
				$c->get( Assets::class )
			)
		);
		$c->set( Shortcode::class, static fn( Container $c ) => new Shortcode( $c->get( MountPoint::class ) ) );
		$c->set( CartQueryGuard::class, static fn() => new CartQueryGuard() );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		$c->get( Assets::class )->register();
		$c->get( SharedCartPage::class )->register();
		$c->get( StructuredData::class )->register();
		$c->get( LoadCartHandler::class )->register();
		$c->get( AccountPage::class )->register();
		$c->get( Shortcode::class )->register();
		$c->get( CartQueryGuard::class )->register();
	}
}
