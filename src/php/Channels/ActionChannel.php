<?php
/**
 * Channel handled inside the share dialog.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Channels;

use Ankit\WCSSC\Contracts\Channel;

defined( 'ABSPATH' ) || exit;

/**
 * Email, copy, save and the device's native share sheet.
 */
class ActionChannel implements Channel {

	/**
	 * Id.
	 *
	 * @var string
	 */
	protected $id;

	/**
	 * Label.
	 *
	 * @var string
	 */
	protected $label;

	/**
	 * Option name.
	 *
	 * @var string
	 */
	protected $option;

	/**
	 * Enabled by default.
	 *
	 * @var bool
	 */
	protected $default;

	/**
	 * Logged-in users only.
	 *
	 * @var bool
	 */
	protected $requires_login;

	/**
	 * Constructor.
	 *
	 * @param string $id             Id; the front end maps it to a behaviour.
	 * @param string $label          Label.
	 * @param string $option         Option name.
	 * @param bool   $enabled_by_default Enabled by default.
	 * @param bool   $requires_login Logged-in users only.
	 */
	public function __construct( string $id, string $label, string $option, bool $enabled_by_default = true, bool $requires_login = false ) {
		$this->id             = $id;
		$this->label          = $label;
		$this->option         = $option;
		$this->default        = $enabled_by_default;
		$this->requires_login = $requires_login;
	}

	/**
	 * {@inheritDoc}
	 */
	public function id(): string {
		return $this->id;
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return $this->label;
	}

	/**
	 * {@inheritDoc}
	 */
	public function option_name(): string {
		return $this->option;
	}

	/**
	 * {@inheritDoc}
	 */
	public function enabled_by_default(): bool {
		return $this->default;
	}

	/**
	 * {@inheritDoc}
	 */
	public function requires_login(): bool {
		return $this->requires_login;
	}

	/**
	 * {@inheritDoc}
	 */
	public function to_client_config(): array {
		return array(
			'id'    => $this->id,
			'label' => $this->label,
			'type'  => 'action',
		);
	}
}
