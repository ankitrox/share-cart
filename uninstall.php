<?php
/**
 * Uninstall: removes carts, activity and settings when the merchant opted in.
 *
 * @package Ankit\WCSSC
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'wcssc_delete_data_on_uninstall' ) ) {
	return;
}

global $wpdb;

// Carts (posts and their meta).
$wcssc_ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = %s", 'wcssc-cart' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
foreach ( $wcssc_ids as $wcssc_id ) {
	wp_delete_post( (int) $wcssc_id, true );
}

// Guest user that owned anonymous shared carts.
$wcssc_user = (int) get_option( 'wcssc_user' );
if ( $wcssc_user ) {
	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_delete_user( $wcssc_user );
}

// Activity tables.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i, %i', $wpdb->prefix . 'wcssc_events', $wpdb->prefix . 'wcssc_stats_daily' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SchemaChange

// Options (2.x and 3.x).
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wcssc\_%' OR option_name = 'wc_wcssc_button_pos' OR option_name LIKE '\_transient\_wcssc\_%' OR option_name LIKE '\_transient\_timeout\_wcssc\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( '', array(), 'wcssc' );
}
