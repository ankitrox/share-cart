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

// Guest user that owned anonymous shared carts. Only a user the plugin created
// (marked, or the 2.x user: "wcssc_user" without an email), never a person's account.
$wcssc_user  = (int) get_option( 'wcssc_user' );
$wcssc_guest = $wcssc_user ? get_userdata( $wcssc_user ) : false;
if (
	$wcssc_guest
	&& '' === trim( (string) $wcssc_guest->user_email )
	&& ( get_user_meta( $wcssc_user, '_wcssc_guest_account', true ) || 'wcssc_user' === $wcssc_guest->user_login )
) {
	require_once ABSPATH . 'wp-admin/includes/user.php';
	wp_delete_user( $wcssc_user );
}

// Activity tables.
$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i, %i', $wpdb->prefix . 'wcssc_events', $wpdb->prefix . 'wcssc_stats_daily' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SchemaChange

// Prompts users closed, and what they have seen.
delete_metadata( 'user', 0, 'wcssc_dismissed_prompts', '', true );
delete_metadata( 'user', 0, 'wcssc_seen', '', true );

// Options (2.x and 3.x).
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'wcssc\_%' OR option_name = 'wc_wcssc_button_pos' OR option_name LIKE '\_transient\_wcssc\_%' OR option_name LIKE '\_transient\_timeout\_wcssc\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( '', array(), 'wcssc' );
}
