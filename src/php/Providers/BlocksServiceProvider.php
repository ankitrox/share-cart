<?php
/**
 * Placements, including the Cart/Checkout blocks.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Providers;

use Ankit\WCSSC\Blocks\BlocksIntegration;
use Ankit\WCSSC\Container;
use Ankit\WCSSC\Contracts\ServiceProvider;
use Ankit\WCSSC\Frontend\Assets;
use Ankit\WCSSC\Frontend\MountPoint;
use Ankit\WCSSC\Infrastructure\SettingsRepository;
use Ankit\WCSSC\Placements\CartBlockPlacement;
use Ankit\WCSSC\Placements\ClassicCartPlacement;
use Ankit\WCSSC\Placements\ClassicCheckoutPlacement;
use Ankit\WCSSC\Placements\MiniCartPlacement;
use Ankit\WCSSC\Placements\PlacementRegistry;

defined( 'ABSPATH' ) || exit;

/**
 * Registers every placement and the enabled ones' hooks.
 */
final class BlocksServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 */
	public function register( Container $c ): void {
		$c->set( BlocksIntegration::class, static fn( Container $c ) => new BlocksIntegration( $c->get( Assets::class ) ) );
		$c->set(
			PlacementRegistry::class,
			static function ( Container $c ) {
				$registry = new PlacementRegistry();
				$registry->add( new ClassicCartPlacement( $c->get( MountPoint::class ), $c->get( SettingsRepository::class ) ) );
				$registry->add( new CartBlockPlacement( $c->get( BlocksIntegration::class ), 'cart' ) );
				$registry->add( new MiniCartPlacement( $c->get( MountPoint::class ) ) );
				$registry->add( new ClassicCheckoutPlacement( $c->get( MountPoint::class ) ) );
				$registry->add( new CartBlockPlacement( $c->get( BlocksIntegration::class ), 'checkout' ) );

				return $registry;
			}
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot( Container $c ): void {
		$c->get( PlacementRegistry::class )->register_enabled( $c->get( SettingsRepository::class ) );
		add_action( 'init', array( $this, 'register_inner_block' ) );
	}

	/**
	 * Registers the Cart/Checkout inner block on the server, so saved markup is recognised.
	 */
	public function register_inner_block(): void {
		register_block_type( WCSSC_PATH . 'blocks/cart-share-button' );
	}
}
