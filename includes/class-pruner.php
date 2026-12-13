<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Doupple_AVT_Pruner {

    const HOOK = 'doupple_avt_prune_daily';

    public static function init() {
        add_action( self::HOOK, [ __CLASS__, 'prune' ] );

        // Schedule the daily job once. WordPress remembers it after that.
        if ( ! wp_next_scheduled( self::HOOK ) ) {
            wp_schedule_event( time(), 'daily', self::HOOK );
        }
    }

    /**
     * Deletes referral and bot rows older than their configured retention periods.
     */
    public static function prune() {
        global $wpdb;
        $now           = current_time( 'mysql', true );
        $referral_days = absint( get_option( 'doupple_avt_referral_days', 14 ) );
        $bot_days      = absint( get_option( 'doupple_avt_bot_days', 7 ) );

        if ( ! in_array( $referral_days, [ 7, 14, 30, 90 ], true ) ) {
            $referral_days = 14;
        }
        if ( ! in_array( $bot_days, [ 7, 14, 30, 90 ], true ) ) {
            $bot_days = 7;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Deletes expired rows from a custom plugin table. Must run live, so caching is not appropriate.
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}doupple_avt_referrals WHERE visited_at < DATE_SUB( %s, INTERVAL %d DAY )",
            $now,
            $referral_days
        ) );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Deletes expired rows from a custom plugin table. Must run live, so caching is not appropriate.
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}doupple_avt_bot_hits WHERE hit_at < DATE_SUB( %s, INTERVAL %d DAY )",
            $now,
            $bot_days
        ) );
    }

    public static function unschedule() {
        wp_clear_scheduled_hook( self::HOOK );
    }
}
