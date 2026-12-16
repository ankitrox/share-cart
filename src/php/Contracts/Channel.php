<?php
/**
 * Share channel contract.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Contracts;

defined( 'ABSPATH' ) || exit;

/**
 * A way to share a cart link: a social network, email, clipboard, saving, etc.
 */
interface Channel {

	/**
	 * Stable id used by the front end, e.g. "facebook".
	 */
	public function id(): string;

	/**
	 * Label for the admin settings and the button.
	 */
	public function label(): string;

	/**
	 * Option name of the "enabled" checkbox.
	 */
	public function option_name(): string;

	/**
	 * Whether the channel is enabled when the option was never saved.
	 */
	public function enabled_by_default(): bool;

	/**
	 * Whether only logged-in users can use the channel.
	 */
	public function requires_login(): bool;

	/**
	 * Data the front end needs to render the channel.
	 *
	 * @return array<string, mixed>
	 */
	public function to_client_config(): array;
}
