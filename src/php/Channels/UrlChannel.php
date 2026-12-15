<?php
/**
 * Channel that opens a share URL.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Channels;

use Ankit\WCSSC\Contracts\Channel;

defined( 'ABSPATH' ) || exit;

/**
 * Social networks: the front end replaces {url} and {text} in the template and
 * opens the result in a new window.
 */
class UrlChannel implements Channel {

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
	 * Share URL template.
	 *
	 * @var string
	 */
	protected $template;

	/**
	 * Enabled by default.
	 *
	 * @var bool
	 */
	protected $default;

	/**
	 * Constructor.
	 *
	 * @param string $id       Id.
	 * @param string $label    Label.
	 * @param string $option   Option name.
	 * @param string $template URL template with {url} and {text}.
	 * @param bool   $enabled_by_default Enabled by default.
	 */
	public function __construct( string $id, string $label, string $option, string $template, bool $enabled_by_default = false ) {
		$this->id       = $id;
		$this->label    = $label;
		$this->option   = $option;
		$this->template = $template;
		$this->default  = $enabled_by_default;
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
		return false;
	}

	/**
	 * {@inheritDoc}
	 */
	public function to_client_config(): array {
		return array(
			'id'    => $this->id,
			'label' => $this->label,
			'type'  => 'url',
			'url'   => $this->template,
		);
	}
}
