<?php
/**
 * Something that happened to a cart.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * One row of the events table: a share, view, load, email, order, refund…
 * Immutable; build it with Event::create().
 */
final class Event {

	/**
	 * Row id, null until stored.
	 *
	 * @var int|null
	 */
	private $id;

	/**
	 * Fields.
	 *
	 * @var array{type: string, cart_id: int, channel: string, user_id: int, visitor_hash: string, order_id: int|null, amount: float|null, currency: string, utm_source: string, utm_medium: string, utm_campaign: string, meta: array<string, mixed>}
	 */
	private $data;

	/**
	 * When it happened (UTC).
	 *
	 * @var \DateTimeImmutable
	 */
	private $created_at;

	/**
	 * Constructor.
	 *
	 * @param int|null             $id         Row id.
	 * @param array<string, mixed> $data       Fields, see create().
	 * @param \DateTimeImmutable   $created_at When.
	 * @throws \InvalidArgumentException On an invalid type.
	 */
	private function __construct( ?int $id, array $data, \DateTimeImmutable $created_at ) {
		$type = (string) ( $data['type'] ?? '' );

		if ( ! EventType::is_valid( $type ) ) {
			throw new \InvalidArgumentException( 'Invalid event type.' );
		}

		$this->id         = $id;
		$this->created_at = $created_at->setTimezone( new \DateTimeZone( 'UTC' ) );
		$this->data       = array(
			'type'         => $type,
			'cart_id'      => max( 0, (int) ( $data['cart_id'] ?? 0 ) ),
			'channel'      => substr( (string) ( $data['channel'] ?? '' ), 0, 32 ),
			'user_id'      => max( 0, (int) ( $data['user_id'] ?? 0 ) ),
			'visitor_hash' => substr( (string) ( $data['visitor_hash'] ?? '' ), 0, 16 ),
			'order_id'     => isset( $data['order_id'] ) && $data['order_id'] ? (int) $data['order_id'] : null,
			'amount'       => isset( $data['amount'] ) && is_numeric( $data['amount'] ) ? round( (float) $data['amount'], 4 ) : null,
			'currency'     => strtoupper( substr( (string) ( $data['currency'] ?? '' ), 0, 3 ) ),
			'utm_source'   => substr( (string) ( $data['utm_source'] ?? '' ), 0, 100 ),
			'utm_medium'   => substr( (string) ( $data['utm_medium'] ?? '' ), 0, 100 ),
			'utm_campaign' => substr( (string) ( $data['utm_campaign'] ?? '' ), 0, 100 ),
			'meta'         => isset( $data['meta'] ) && is_array( $data['meta'] ) ? $data['meta'] : array(),
		);
	}

	/**
	 * A new event.
	 *
	 * @param string                  $type        Type, see EventType.
	 * @param int                     $cart_id     Cart id.
	 * @param array<string, mixed>    $fields      Optional fields: channel, user_id, visitor_hash, order_id, amount, currency, meta.
	 * @param Attribution|null        $attribution Channel and UTM tags; overrides fields.channel when set.
	 * @param \DateTimeImmutable|null $created_at  When; now by default.
	 */
	public static function create( string $type, int $cart_id, array $fields = array(), ?Attribution $attribution = null, ?\DateTimeImmutable $created_at = null ): self {
		if ( $attribution ) {
			if ( '' !== $attribution->channel() ) {
				$fields['channel'] = $attribution->channel();
			}
			$fields['utm_source']   = $attribution->utm( 'source' );
			$fields['utm_medium']   = $attribution->utm( 'medium' );
			$fields['utm_campaign'] = $attribution->utm( 'campaign' );
		}

		$fields['type']    = $type;
		$fields['cart_id'] = $cart_id;

		return new self( null, $fields, $created_at ? $created_at : new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) ) );
	}

	/**
	 * From a stored row.
	 *
	 * @param array<string, mixed> $row Row.
	 */
	public static function from_row( array $row ): self {
		$meta = isset( $row['meta'] ) && is_string( $row['meta'] ) && '' !== $row['meta'] ? json_decode( $row['meta'], true ) : array();

		$row['meta'] = is_array( $meta ) ? $meta : array();

		try {
			$created = new \DateTimeImmutable( (string) ( $row['created_at'] ?? 'now' ), new \DateTimeZone( 'UTC' ) );
		} catch ( \Exception $e ) {
			$created = new \DateTimeImmutable( 'now', new \DateTimeZone( 'UTC' ) );
		}

		$row['type'] = (string) ( $row['event_type'] ?? $row['type'] ?? '' );

		return new self( isset( $row['id'] ) ? (int) $row['id'] : null, $row, $created );
	}

	/**
	 * Copy with the id assigned by storage.
	 *
	 * @param int $id Id.
	 */
	public function with_id( int $id ): self {
		$copy     = clone $this;
		$copy->id = $id;
		return $copy;
	}

	/**
	 * Copy with one field changed.
	 *
	 * @param string $field Field name, as in create().
	 * @param mixed  $value Value.
	 */
	public function with( string $field, $value ): self {
		$data           = $this->data;
		$data[ $field ] = $value;

		return new self( $this->id, $data, $this->created_at );
	}

	/**
	 * Row for the events table (without id).
	 *
	 * @return array<string, mixed>
	 */
	public function to_row(): array {
		$row = $this->data;

		$row['event_type'] = $row['type'];
		$row['meta']       = $row['meta'] ? (string) wp_json_encode( $row['meta'] ) : null;
		$row['created_at'] = $this->created_at->format( 'Y-m-d H:i:s' );
		unset( $row['type'] );

		return $row;
	}

	/**
	 * Id.
	 */
	public function id(): ?int {
		return $this->id;
	}

	/**
	 * Type.
	 */
	public function type(): string {
		return $this->data['type'];
	}

	/**
	 * Cart id.
	 */
	public function cart_id(): int {
		return $this->data['cart_id'];
	}

	/**
	 * Channel.
	 */
	public function channel(): string {
		return $this->data['channel'];
	}

	/**
	 * User id, 0 for guests.
	 */
	public function user_id(): int {
		return $this->data['user_id'];
	}

	/**
	 * Anonymous visitor hash.
	 */
	public function visitor_hash(): string {
		return $this->data['visitor_hash'];
	}

	/**
	 * Order id.
	 */
	public function order_id(): ?int {
		return $this->data['order_id'];
	}

	/**
	 * Amount (orders and refunds).
	 */
	public function amount(): ?float {
		return $this->data['amount'];
	}

	/**
	 * Currency code.
	 */
	public function currency(): string {
		return $this->data['currency'];
	}

	/**
	 * A UTM tag: source, medium or campaign.
	 *
	 * @param string $tag Tag.
	 */
	public function utm( string $tag ): string {
		return (string) ( $this->data[ 'utm_' . $tag ] ?? '' );
	}

	/**
	 * Extra data.
	 *
	 * @return array<string, mixed>
	 */
	public function meta(): array {
		return $this->data['meta'];
	}

	/**
	 * When it happened (UTC).
	 */
	public function created_at(): \DateTimeImmutable {
		return $this->created_at;
	}
}
