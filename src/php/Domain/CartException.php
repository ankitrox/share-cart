<?php
/**
 * Domain exception.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * A business rule was violated. The code is a machine-readable error id and the
 * message is safe to show to shoppers.
 */
class CartException extends \RuntimeException {

	/**
	 * Error id, e.g. "wcssc_empty_cart".
	 *
	 * @var string
	 */
	private $error_code;

	/**
	 * Suggested HTTP status.
	 *
	 * @var int
	 */
	private $status;

	/**
	 * Constructor.
	 *
	 * @param string $error_code Error id.
	 * @param string $message    Message for shoppers.
	 * @param int    $status     HTTP status.
	 */
	public function __construct( string $error_code, string $message, int $status = 400 ) {
		parent::__construct( $message );
		$this->error_code = $error_code;
		$this->status     = $status;
	}

	/**
	 * Error id.
	 */
	public function error_code(): string {
		return $this->error_code;
	}

	/**
	 * HTTP status.
	 */
	public function status(): int {
		return $this->status;
	}
}
