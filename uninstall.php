<?php
/**
 * Uninstall: tell Efekto the site is disconnected (best effort) and remove every option, transient and cron event.
 *
 * @package Efekto
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$efekto_token = (string) get_option( 'efekto_token', '' );
if ( preg_match( '/^efk_wp_[a-z0-9]{40}$/', $efekto_token ) ) {
	$efekto_base = defined( 'EFEKTO_API_BASE' ) ? EFEKTO_API_BASE : 'https://efekto.ai';
	wp_remote_post(
		rtrim( $efekto_base, '/' ) . '/api/wp/disconnect',
		array(
			'timeout'  => 5,
			'blocking' => false,
			'headers'  => array( 'Authorization' => 'Bearer ' . $efekto_token ),
		)
	);
}

foreach ( array( 'efekto_token', 'efekto_config', 'efekto_synced_at', 'efekto_other_pixel' ) as $efekto_opt ) {
	delete_option( $efekto_opt );
}
global $wpdb;
// One-time connection states (transients efekto_state_<user id>).
$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_efekto\\_state\\_%' OR option_name LIKE '\\_transient\\_timeout\\_efekto\\_state\\_%'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
wp_clear_scheduled_hook( 'efekto_daily_refresh' );
