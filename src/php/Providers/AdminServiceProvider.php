<?php
/**
 * Admin.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Admin\AdminHooks;
use Ankit\WCSSC\Admin\SettingsSchema;
use Ankit\WCSSC\Channels\ChannelRegistry;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\CaptchaVerifier;
use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Placements\PlacementRegistry;
use Ankit\WCSSC\Privacy\PrivacyHandler;

defined( 'ABSPATH' ) || exit;

/**
 * Settings, notices, list columns and privacy tools.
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
		$c->set( PrivacyHandler::class, static fn( Container $c ) => new PrivacyHandler( $c->get( CartRepository::class ) ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		$c->get( PrivacyHandler::class )->register();

		if ( is_admin() ) {
			$c->get( AdminHooks::class )->register();
		}
	}
}
