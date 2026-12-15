<?php
/**
 * Result of loading a cart.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Application;

defined( 'ABSPATH' ) || exit;

/**
 * How many lines were added and skipped.
 */
final class LoadResult {

	/**
	 * Lines added.
	 *
	 * @var int
	 */
	public $added;

	/**
	 * Lines skipped (deleted, out of stock, no longer purchasable).
	 *
	 * @var int
	 */
	public $skipped;

	/**
	 * Constructor.
	 *
	 * @param int $added   Lines added.
	 * @param int $skipped Lines skipped.
	 */
	public function __construct( int $added, int $skipped ) {
		$this->added   = $added;
		$this->skipped = $skipped;
	}
}
