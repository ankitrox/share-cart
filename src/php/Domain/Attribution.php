<?php
/**
 * Where a visit came from.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * The share channel (?via=) and UTM tags of the link a visitor opened.
 */
final class Attribution {

	const FIELDS = array( 'via', 'utm_source', 'utm_medium', 'utm_campaign' );

	/**
	 * Channel id, e.g. whatsapp.
	 *
	 * @var string
	 */
	private $channel;

	/**
	 * UTM tags: source, medium, campaign.
	 *
	 * @var array<string, string>
	 */
	private $utm;

	/**
	 * Constructor.
	 *
	 * @param string $channel  Channel.
	 * @param string $source   UTM source.
	 * @param string $medium   UTM medium.
	 * @param string $campaign UTM campaign.
	 */
	public function __construct( string $channel = '', string $source = '', string $medium = '', string $campaign = '' ) {
		$this->channel = self::clean( $channel, 32 );
		$this->utm     = array(
			'source'   => self::clean( $source, 100 ),
			'medium'   => self::clean( $medium, 100 ),
			'campaign' => self::clean( $campaign, 100 ),
		);
	}

	/**
	 * From query arguments (?via=…&utm_source=…).
	 *
	 * @param array<string, mixed> $query Query arguments, unslashed.
	 */
	public static function from_query( array $query ): self {
		$get = static function ( string $key ) use ( $query ): string {
			return isset( $query[ $key ] ) && is_scalar( $query[ $key ] ) ? (string) $query[ $key ] : '';
		};

		return new self( $get( 'via' ), $get( 'utm_source' ), $get( 'utm_medium' ), $get( 'utm_campaign' ) );
	}

	/**
	 * From the array form.
	 *
	 * @param mixed $data Data from to_array().
	 */
	public static function from_array( $data ): self {
		if ( ! is_array( $data ) ) {
			return new self();
		}

		return new self(
			(string) ( $data['channel'] ?? '' ),
			(string) ( $data['utm_source'] ?? '' ),
			(string) ( $data['utm_medium'] ?? '' ),
			(string) ( $data['utm_campaign'] ?? '' )
		);
	}

	/**
	 * Array form, for sessions and order meta.
	 *
	 * @return array<string, string>
	 */
	public function to_array(): array {
		return array(
			'channel'      => $this->channel,
			'utm_source'   => $this->utm['source'],
			'utm_medium'   => $this->utm['medium'],
			'utm_campaign' => $this->utm['campaign'],
		);
	}

	/**
	 * Query arguments that carry this attribution to the next URL.
	 *
	 * @return array<string, string>
	 */
	public function to_query(): array {
		return array_filter(
			array(
				'via'          => $this->channel,
				'utm_source'   => $this->utm['source'],
				'utm_medium'   => $this->utm['medium'],
				'utm_campaign' => $this->utm['campaign'],
			),
			static function ( string $value ): bool {
				return '' !== $value;
			}
		);
	}

	/**
	 * Channel.
	 */
	public function channel(): string {
		return $this->channel;
	}

	/**
	 * A UTM tag: source, medium or campaign.
	 *
	 * @param string $tag Tag.
	 */
	public function utm( string $tag ): string {
		return $this->utm[ $tag ] ?? '';
	}

	/**
	 * Whether nothing is known.
	 */
	public function is_empty(): bool {
		return '' === $this->channel && '' === implode( '', $this->utm );
	}

	/**
	 * Keeps a short, safe token: letters, digits, spaces, dots, _ and -.
	 *
	 * @param string $value  Value.
	 * @param int    $length Maximum length.
	 */
	private static function clean( string $value, int $length ): string {
		$value = (string) preg_replace( '/[^A-Za-z0-9 _.\-]/', '', $value );

		return substr( strtolower( trim( $value ) ), 0, $length );
	}
}
