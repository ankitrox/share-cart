<?php
/**
 * Service provider contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

use Ankit\WCSSC\Container;

defined( 'ABSPATH' ) || exit;

/**
 * Groups related services: register() binds them, boot() hooks them into WordPress.
 */
interface ServiceProvider {

	/**
	 * Binds services into the container. Must not add hooks.
	 *
	 * @param Container $container Container.
	 */
	public function register( Container $container ): void;

	/**
	 * Hooks services into WordPress. Runs after every provider has registered.
	 *
	 * @param Container $container Container.
	 */
	public function boot( Container $container ): void;
}
