<?php
/**
 * The user has seen something.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain\Prompts\Conditions;

use Ankit\WCSSC\Contracts\PromptCondition;
use Ankit\WCSSC\Domain\Prompts\PromptContext;

defined( 'ABSPATH' ) || exit;

/**
 * The current user has seen a key (Application\Seen\SeenTracker). Wrap it in Not
 * for "until the user has seen it".
 */
final class HasSeen implements PromptCondition {

	/**
	 * Seen key.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Constructor.
	 *
	 * @param string $key Seen key.
	 */
	public function __construct( string $key ) {
		$this->key = $key;
	}

	/**
	 * {@inheritDoc}
	 */
	public function passes( PromptContext $context ): bool {
		return $context->has_seen( $this->key );
	}
}
