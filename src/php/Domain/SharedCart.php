<?php
/**
 * Shared or saved cart entity.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Domain;

defined( 'ABSPATH' ) || exit;

/**
 * A snapshot of a cart that can be opened from a link and loaded into another cart.
 *
 * "Shared" carts are anonymous links created when someone presses Share.
 * "Saved" carts are named by a logged-in customer and listed in My Account.
 * The status values are the post statuses used since 2.x.
 */
final class SharedCart {

	const STATUS_SHARED = 'formed';
	const STATUS_SAVED  = 'publish';

	/**
	 * Attribute that marks a cart as restricted: nobody may view or load it unless
	 * a wcssc_cart_access callback grants access. If the extension that restricted
	 * the cart is turned off, the cart stays closed instead of becoming public.
	 */
	const ATTRIBUTE_RESTRICTED = 'wcssc.restricted';

	/**
	 * Id, null until stored.
	 *
	 * @var int|null
	 */
	private $id;

	/**
	 * Public token (URL slug).
	 *
	 * @var string
	 */
	private $token;

	/**
	 * Status, one of the STATUS_* constants.
	 *
	 * @var string
	 */
	private $status;

	/**
	 * Owner user id.
	 *
	 * @var int
	 */
	private $author_id;

	/**
	 * Title.
	 *
	 * @var string
	 */
	private $title;

	/**
	 * Description.
	 *
	 * @var string
	 */
	private $description;

	/**
	 * Lines.
	 *
	 * @var CartItem[]
	 */
	private $items;

	/**
	 * Creation date.
	 *
	 * @var \DateTimeImmutable|null
	 */
	private $created_at;

	/**
	 * Counters such as views, loads and orders.
	 *
	 * @var array<string, int>
	 */
	private $stats;

	/**
	 * Extra data stored with the cart by extensions, keyed by namespaced names
	 * such as "myaddon.expires_at". Values must be scalars or arrays.
	 *
	 * @var array<string, mixed>
	 */
	private $attributes;

	/**
	 * Constructor. Use the named constructors for new carts.
	 *
	 * @param int|null                $id          Id.
	 * @param string                  $token       Token.
	 * @param string                  $status      Status.
	 * @param int                     $author_id   Author.
	 * @param string                  $title       Title.
	 * @param string                  $description Description.
	 * @param CartItem[]              $items       Lines.
	 * @param \DateTimeImmutable|null $created_at  Creation date.
	 * @param array<string, int>      $stats       Counters.
	 * @param array<string, mixed>    $attributes  Extra data, see attribute().
	 * @throws \InvalidArgumentException On an invalid status.
	 */
	public function __construct( ?int $id, string $token, string $status, int $author_id, string $title, string $description, array $items, ?\DateTimeImmutable $created_at = null, array $stats = array(), array $attributes = array() ) {
		if ( ! in_array( $status, array( self::STATUS_SHARED, self::STATUS_SAVED ), true ) ) {
			throw new \InvalidArgumentException( 'Unknown cart status.' );
		}

		$this->id          = $id;
		$this->token       = $token;
		$this->status      = $status;
		$this->author_id   = $author_id;
		$this->title       = $title;
		$this->description = $description;
		$this->items       = array_values(
			array_filter(
				$items,
				static function ( $item ) {
					return $item instanceof CartItem;
				}
			)
		);
		$this->created_at  = $created_at;
		$this->stats       = $stats;
		$this->attributes  = $attributes;
	}

	/**
	 * A new anonymous shared cart.
	 *
	 * @param CartItem[] $items     Lines.
	 * @param int        $author_id Author (the guest user for visitors).
	 * @param string     $title     Title.
	 * @param string     $token     Token.
	 */
	public static function new_shared( array $items, int $author_id, string $title, string $token ): self {
		return new self( null, $token, self::STATUS_SHARED, $author_id, $title, '', $items );
	}

	/**
	 * A new cart saved by a customer.
	 *
	 * @param CartItem[] $items       Lines.
	 * @param int        $author_id   Customer.
	 * @param string     $title       Title.
	 * @param string     $description Description.
	 * @param string     $token       Token.
	 */
	public static function new_saved( array $items, int $author_id, string $title, string $description, string $token ): self {
		return new self( null, $token, self::STATUS_SAVED, $author_id, $title, $description, $items );
	}

	/**
	 * Fingerprint of a list of lines, independent of line order.
	 *
	 * @param CartItem[] $items Lines.
	 */
	public static function fingerprint( array $items ): string {
		$lines = array_map(
			static function ( CartItem $item ) {
				$data = $item->to_array();
				ksort( $data['variation'] );
				return wp_json_encode( $data );
			},
			$items
		);
		sort( $lines );

		return md5( implode( '|', $lines ) );
	}

	/**
	 * Copy with the id and token assigned by storage.
	 *
	 * @param int    $id    Id.
	 * @param string $token Token.
	 */
	public function with_identity( int $id, string $token ): self {
		$copy        = clone $this;
		$copy->id    = $id;
		$copy->token = $token;
		return $copy;
	}

	/**
	 * Id.
	 */
	public function id(): ?int {
		return $this->id;
	}

	/**
	 * Token.
	 */
	public function token(): string {
		return $this->token;
	}

	/**
	 * Status.
	 */
	public function status(): string {
		return $this->status;
	}

	/**
	 * Whether a customer saved the cart.
	 */
	public function is_saved(): bool {
		return self::STATUS_SAVED === $this->status;
	}

	/**
	 * Author.
	 */
	public function author_id(): int {
		return $this->author_id;
	}

	/**
	 * Title.
	 */
	public function title(): string {
		return $this->title;
	}

	/**
	 * Description.
	 */
	public function description(): string {
		return $this->description;
	}

	/**
	 * Lines.
	 *
	 * @return CartItem[]
	 */
	public function items(): array {
		return $this->items;
	}

	/**
	 * Total quantity of all lines.
	 */
	public function item_count(): int {
		return array_sum(
			array_map(
				static function ( CartItem $item ) {
					return $item->quantity();
				},
				$this->items
			)
		);
	}

	/**
	 * Fingerprint of this cart's lines.
	 */
	public function contents_fingerprint(): string {
		return self::fingerprint( $this->items );
	}

	/**
	 * Creation date.
	 */
	public function created_at(): ?\DateTimeImmutable {
		return $this->created_at;
	}

	/**
	 * A counter value.
	 *
	 * @param string $stat Counter name.
	 */
	public function stat( string $stat ): int {
		return isset( $this->stats[ $stat ] ) ? (int) $this->stats[ $stat ] : 0;
	}

	/**
	 * Extra data stored by an extension.
	 *
	 * @param string $key      Name, prefixed with the extension's namespace.
	 * @param mixed  $fallback Value when it is not set.
	 * @return mixed
	 */
	public function attribute( string $key, $fallback = null ) {
		return array_key_exists( $key, $this->attributes ) ? $this->attributes[ $key ] : $fallback;
	}

	/**
	 * Whether access needs an explicit grant, see ATTRIBUTE_RESTRICTED.
	 */
	public function is_restricted(): bool {
		return (bool) $this->attribute( self::ATTRIBUTE_RESTRICTED, false );
	}

	/**
	 * All extra data.
	 *
	 * @return array<string, mixed>
	 */
	public function attributes(): array {
		return $this->attributes;
	}

	/**
	 * Copy with an attribute set, or removed when $value is null. Save the copy
	 * through the repository to store it.
	 *
	 * @param string $key   Name.
	 * @param mixed  $value Scalar or array, null to remove.
	 * @throws \InvalidArgumentException When the value cannot be stored.
	 */
	public function with_attribute( string $key, $value ): self {
		if ( '' === $key || ( null !== $value && ! is_scalar( $value ) && ! is_array( $value ) ) ) {
			throw new \InvalidArgumentException( 'Attributes need a name and a scalar or array value.' );
		}

		$copy = clone $this;

		if ( null === $value ) {
			unset( $copy->attributes[ $key ] );
		} else {
			$copy->attributes[ $key ] = $value;
		}

		return $copy;
	}
}
