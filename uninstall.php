<?php
// Runs only when the plugin is deleted from the Plugins page.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Remove our tables.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removes this plugin's own custom table on uninstall. Runs once, so caching is not appropriate.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removes this plugin's own custom table on uninstall. Runs once, when the user deletes the plugin.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}doupple_avt_referrals" );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removes this plugin's own custom table on uninstall. Runs once, so caching is not appropriate.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removes this plugin's own custom table on uninstall. Runs once, when the user deletes the plugin.
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}doupple_avt_bot_hits" );

// Remove our saved options.
delete_option( 'doupple_avt_db_version' );
delete_option( 'doupple_avt_block_training' );
delete_option( 'doupple_avt_referral_days' );
delete_option( 'doupple_avt_bot_days' );

// Remove the scheduled cleanup job.
wp_clear_scheduled_hook( 'doupple_avt_prune_daily' );
