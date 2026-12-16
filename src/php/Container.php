<?php
/**
 * Minimal dependency injection container.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC;

defined( 'ABSPATH' ) || exit;

/**
 * Lazily builds and caches shared service instances.
 */
final class Container {

	/**
	 * Service factories keyed by id.
	 *
	 * @var array<string, callable>
	 */
	private $factories = array();

	/**
	 * Built services keyed by id.
	 *
	 * @var array<string, mixed>
	 */
	private $instances = array();

	/**
	 * Registers a factory. The factory receives the container and is called once.
	 *
	 * @param string   $id      Service id, usually a class name.
	 * @param callable $factory Factory.
	 */
	public function set( string $id, callable $factory ): void {
		$this->factories[ $id ] = $factory;
		unset( $this->instances[ $id ] );
	}

	/**
	 * Whether a service is registered.
	 *
	 * @param string $id Service id.
	 */
	public function has( string $id ): bool {
		return isset( $this->factories[ $id ] ) || isset( $this->instances[ $id ] );
	}

	/**
	 * Returns a service, building it on first use.
	 *
	 * @param string $id Service id.
	 * @return mixed
	 * @throws \InvalidArgumentException When the service is unknown.
	 */
	public function get( string $id ) {
		if ( array_key_exists( $id, $this->instances ) ) {
			return $this->instances[ $id ];
		}

		if ( ! isset( $this->factories[ $id ] ) ) {
			throw new \InvalidArgumentException( sprintf( 'Unknown service "%s".', $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		$this->instances[ $id ] = ( $this->factories[ $id ] )( $this );

		return $this->instances[ $id ];
	}
}
