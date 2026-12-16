<?php
/**
 * Event types.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * Names of the things recorded in the events table.
 */
final class EventType {

	const SHARE  = 'share';
	const SAVE   = 'save';
	const DELETE = 'delete';
	const VIEW   = 'view';
	const LOAD   = 'load';
	const EMAIL  = 'email';
	const ORDER  = 'order';
	const REFUND = 'refund';

	/**
	 * Types recorded by the free plugin.
	 *
	 * @return string[]
	 */
	public static function core(): array {
		return array( self::SHARE, self::SAVE, self::DELETE, self::VIEW, self::LOAD, self::EMAIL, self::ORDER, self::REFUND );
	}

	/**
	 * Whether a type name is well formed (lowercase letters, digits, _ and -, up to 32 characters).
	 *
	 * @param string $type Type.
	 */
	public static function is_valid( string $type ): bool {
		return (bool) preg_match( '/^[a-z0-9_\-]{1,32}$/', $type );
	}
}
