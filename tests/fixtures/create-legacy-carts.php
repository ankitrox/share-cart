<?php
/**
 * Creates carts exactly the way version 2.x of the plugin stored them.
 *
 * Used to test the 2.x -> 3.x upgrade path against realistic data
 * (raw WooCommerce cart_contents, including serialized WC_Product objects).
 *
 * Usage: wp eval-file tests/fixtures/create-legacy-carts.php [product_id] [author_login]
 *
 * @package Ankit\WCSSC
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$product_id   = isset( $args[0] ) ? absint( $args[0] ) : 0;
$author_login = isset( $args[1] ) ? $args[1] : 'admin';

if ( ! $product_id ) {
	$ids        = wc_get_products(
		array(
			'limit'  => 1,
			'status' => 'publish',
			'return' => 'ids',
		)
	);
	$product_id = $ids ? (int) $ids[0] : 0;
}

if ( ! $product_id ) {
	WP_CLI::error( 'No published product found.' );
}

WC()->frontend_includes();
wc_load_cart();
WC()->cart->empty_cart();
WC()->cart->add_to_cart( $product_id, 2 );

$contents  = WC()->cart->cart_contents;
$cart_hash = md5( wp_json_encode( WC()->cart->get_cart_for_session() ) . 'legacy' );
$guest     = (int) get_option( 'wcssc_user' );
$author    = get_user_by( 'login', $author_login );

// 1. A shared ("formed") cart, as created by the 2.x get-link endpoint for a guest.
$shared_id = wp_insert_post(
	array(
		'post_title'  => 'Shared cart - ' . $cart_hash,
		'post_name'   => $cart_hash,
		'meta_input'  => array(
			'wcssc_cart_data' => $contents,
			'wcssc_cart_hash' => $cart_hash,
		),
		'post_author' => $guest,
		'post_status' => 'formed',
		'post_type'   => 'wcssc-cart',
	)
);

// 2. A saved ("publish") cart, as created by the 2.x save-cart endpoint for a logged-in user.
$saved_hash = md5( $cart_hash . 'saved' );
$saved_id   = wp_insert_post(
	array(
		'post_title'   => 'Legacy saved cart',
		'post_content' => 'Saved with version 2.x',
		'post_name'    => $saved_hash,
		'meta_input'   => array(
			'wcssc_cart_data' => $contents,
			'wcssc_cart_hash' => $saved_hash,
		),
		'post_author'  => $author ? $author->ID : 1,
		'post_status'  => 'publish',
		'post_type'    => 'wcssc-cart',
	)
);

WC()->cart->empty_cart();

WP_CLI::success( sprintf( 'Legacy shared cart #%d (%s), legacy saved cart #%d.', $shared_id, get_permalink( $shared_id ), $saved_id ) );
