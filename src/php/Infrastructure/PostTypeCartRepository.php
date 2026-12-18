<?php
/**
 * Stores carts as wcssc-cart posts.
 *
 * @package Ankit\WCSSC
 */

namespace Ankit\WCSSC\Infrastructure;

use Ankit\WCSSC\Contracts\CartRepository;
use Ankit\WCSSC\Domain\SharedCart;

defined( 'ABSPATH' ) || exit;

/**
 * Post-based repository. This is the only class that knows carts are posts, so the
 * storage can move to a custom table later without touching the services.
 */
final class PostTypeCartRepository implements CartRepository {

	const META_ITEMS       = 'wcssc_cart_data';
	const META_SCHEMA      = 'wcssc_schema';
	const META_FINGERPRINT = 'wcssc_cart_fingerprint';
	const META_LEGACY_HASH = 'wcssc_cart_hash';
	const META_STAT_PREFIX = 'wcssc_stat_';
	const META_ATTRIBUTES  = 'wcssc_attributes';

	const STATS = array( 'views', 'loads', 'orders' );

	/**
	 * Normalizer.
	 *
	 * @var LegacyCartNormalizer
	 */
	private $normalizer;

	/**
	 * Constructor.
	 *
	 * @param LegacyCartNormalizer $normalizer Normalizer.
	 */
	public function __construct( LegacyCartNormalizer $normalizer ) {
		$this->normalizer = $normalizer;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find( int $id ): ?SharedCart {
		$post = get_post( $id );

		return $this->is_cart_post( $post ) ? $this->hydrate( $post ) : null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_by_token( string $token ): ?SharedCart {
		$token = strtolower( preg_replace( '/[^A-Za-z0-9\-]/', '', $token ) );

		if ( '' === $token ) {
			return null;
		}

		$posts = get_posts(
			array(
				'post_type'        => PostType::NAME,
				'post_status'      => $this->statuses(),
				'name'             => $token,
				'numberposts'      => 1,
				'suppress_filters' => true,
			)
		);

		if ( ! $posts ) {
			// 2.x carts whose slug was changed by WordPress still carry the original hash.
			$posts = get_posts(
				array(
					'post_type'        => PostType::NAME,
					'post_status'      => $this->statuses(),
					'numberposts'      => 1,
					'suppress_filters' => true,
					'meta_key'         => self::META_LEGACY_HASH, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'       => $token, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
		}

		return $posts ? $this->hydrate( $posts[0] ) : null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_shared_by_fingerprint( string $fingerprint, int $author_id ): ?SharedCart {
		$posts = get_posts(
			array(
				'post_type'        => PostType::NAME,
				'post_status'      => SharedCart::STATUS_SHARED,
				'author'           => $author_id,
				'numberposts'      => 1,
				'suppress_filters' => true,
				'meta_key'         => self::META_FINGERPRINT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'       => $fingerprint, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);

		return $posts ? $this->hydrate( $posts[0] ) : null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_saved_by_author( int $author_id, int $limit = 100 ): array {
		if ( $author_id <= 0 ) {
			return array();
		}

		$posts = get_posts(
			array(
				'post_type'        => PostType::NAME,
				'post_status'      => SharedCart::STATUS_SAVED,
				'author'           => $author_id,
				'numberposts'      => $limit,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'suppress_filters' => true,
			)
		);

		return array_map( array( $this, 'hydrate' ), $posts );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @throws \RuntimeException When WordPress cannot store the post.
	 */
	public function save( SharedCart $cart ): SharedCart {
		$postarr = array(
			'post_type'    => PostType::NAME,
			'post_status'  => $cart->status(),
			'post_author'  => $cart->author_id(),
			'post_title'   => $cart->title(),
			'post_content' => $cart->description(),
			'meta_input'   => array(
				self::META_ITEMS       => $this->normalizer->denormalize( $cart->items() ),
				self::META_SCHEMA      => LegacyCartNormalizer::SCHEMA_VERSION,
				self::META_FINGERPRINT => $cart->contents_fingerprint(),
			),
		);

		if ( null === $cart->id() ) {
			$postarr['post_name'] = $cart->token();
			$id                   = wp_insert_post( wp_slash( $postarr ), true );
		} else {
			$postarr['ID'] = $cart->id();
			$id            = wp_update_post( wp_slash( $postarr ), true );
		}

		if ( is_wp_error( $id ) ) {
			throw new \RuntimeException( $id->get_error_message() ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped
		}

		if ( $cart->attributes() ) {
			update_post_meta( (int) $id, self::META_ATTRIBUTES, wp_slash( $cart->attributes() ) );
		} else {
			delete_post_meta( (int) $id, self::META_ATTRIBUTES );
		}

		return $cart->with_identity( (int) $id, (string) get_post_field( 'post_name', $id ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function delete( int $id ): bool {
		if ( ! $this->is_cart_post( get_post( $id ) ) ) {
			return false;
		}

		return (bool) wp_delete_post( $id, true );
	}

	/**
	 * {@inheritDoc}
	 */
	public function increment_stat( int $id, string $stat ): void {
		if ( ! in_array( $stat, self::STATS, true ) ) {
			return;
		}

		$key = self::META_STAT_PREFIX . $stat;
		update_post_meta( $id, $key, (int) get_post_meta( $id, $key, true ) + 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_expired_shared_ids( \DateTimeImmutable $before, int $limit, int $offset = 0 ): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'        => PostType::NAME,
					'post_status'      => SharedCart::STATUS_SHARED,
					'numberposts'      => $limit,
					'offset'           => max( 0, $offset ),
					'orderby'          => 'ID',
					'order'            => 'ASC',
					'fields'           => 'ids',
					'suppress_filters' => true,
					'date_query'       => array(
						array(
							'column' => 'post_date_gmt',
							'before' => $before->format( 'Y-m-d H:i:s' ),
						),
					),
				)
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function find_legacy_ids( int $limit ): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'        => PostType::NAME,
					'post_status'      => $this->statuses(),
					'numberposts'      => $limit,
					'fields'           => 'ids',
					'suppress_filters' => true,
					'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
						array(
							'key'     => self::META_SCHEMA,
							'compare' => 'NOT EXISTS',
						),
					),
				)
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function url( SharedCart $cart ): string {
		return $cart->id() ? (string) get_permalink( $cart->id() ) : '';
	}

	/**
	 * Converts a 2.x cart to the current schema in place.
	 *
	 * @param int $id Cart id.
	 * @return bool Whether the cart was converted.
	 */
	public function migrate( int $id ): bool {
		$post = get_post( $id );

		if ( ! $this->is_cart_post( $post ) ) {
			return false;
		}

		$this->hydrate( $post );

		return true;
	}

	/**
	 * Builds an entity from a post, upgrading 2.x data on the fly.
	 *
	 * @param \WP_Post $post Post.
	 */
	private function hydrate( \WP_Post $post ): SharedCart {
		$raw    = get_post_meta( $post->ID, self::META_ITEMS, true );
		$schema = (int) get_post_meta( $post->ID, self::META_SCHEMA, true );
		$items  = $this->normalizer->normalize( $raw );

		if ( $this->normalizer->is_legacy( $schema ) ) {
			update_post_meta( $post->ID, self::META_ITEMS, wp_slash( $this->normalizer->denormalize( $items ) ) );
			update_post_meta( $post->ID, self::META_SCHEMA, LegacyCartNormalizer::SCHEMA_VERSION );
			update_post_meta( $post->ID, self::META_FINGERPRINT, SharedCart::fingerprint( $items ) );
		}

		$stats = array();
		foreach ( self::STATS as $stat ) {
			$stats[ $stat ] = (int) get_post_meta( $post->ID, self::META_STAT_PREFIX . $stat, true );
		}

		$attributes = get_post_meta( $post->ID, self::META_ATTRIBUTES, true );

		try {
			$created = new \DateTimeImmutable( $post->post_date_gmt, new \DateTimeZone( 'UTC' ) );
		} catch ( \Exception $e ) {
			$created = null;
		}

		return new SharedCart(
			(int) $post->ID,
			(string) $post->post_name,
			SharedCart::STATUS_SAVED === $post->post_status ? SharedCart::STATUS_SAVED : SharedCart::STATUS_SHARED,
			(int) $post->post_author,
			(string) $post->post_title,
			(string) $post->post_content,
			$items,
			$created,
			$stats,
			is_array( $attributes ) ? $attributes : array()
		);
	}

	/**
	 * Whether a post is a stored cart.
	 *
	 * @param mixed $post Post.
	 */
	private function is_cart_post( $post ): bool {
		return $post instanceof \WP_Post
			&& PostType::NAME === $post->post_type
			&& in_array( $post->post_status, $this->statuses(), true );
	}

	/**
	 * Statuses of live carts.
	 *
	 * @return string[]
	 */
	private function statuses(): array {
		return array( SharedCart::STATUS_SHARED, SharedCart::STATUS_SAVED );
	}
}
