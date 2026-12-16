<?php
/**
 * Placement contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * A place where the share button can appear (classic cart, Cart block, mini cart...).
 */
interface Placement {

	/**
	 * Stable id stored in the wcssc_placements option.
	 */
	public function id(): string;

	/**
	 * Label for the admin settings.
	 */
	public function label(): string;

	/**
	 * Hooks the placement into WordPress. Only called when the placement is enabled.
	 */
	public function register(): void;
}
