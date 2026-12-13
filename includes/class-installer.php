<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Doupple_AVT_Installer {

    public static function activate() {
        self::create_tables();
        update_option( 'doupple_avt_db_version', DOUPPLE_AVT_DB_VERSION );
    }

    public static function create_tables() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $charset_collate = $wpdb->get_charset_collate();
        $referrals_table = $wpdb->prefix . 'doupple_avt_referrals';
        $bots_table      = $wpdb->prefix . 'doupple_avt_bot_hits';

        $sql = "CREATE TABLE $referrals_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            engine VARCHAR(32) NOT NULL,
            landing_path VARCHAR(512) NOT NULL,
            post_id BIGINT(20) UNSIGNED NULL,
            referrer_host VARCHAR(191) NOT NULL,
            visited_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY visited_at (visited_at),
            KEY engine_visited (engine, visited_at),
            KEY post_id (post_id)
        ) $charset_collate;

        CREATE TABLE $bots_table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            bot_name VARCHAR(64) NOT NULL,
            bot_class VARCHAR(16) NOT NULL,
            request_path VARCHAR(512) NOT NULL,
            http_status SMALLINT(5) UNSIGNED NULL,
            was_blocked TINYINT(1) NOT NULL DEFAULT 0,
            hit_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY hit_at (hit_at),
            KEY bot_name_hit (bot_name, hit_at)
        ) $charset_collate;";

        dbDelta( $sql );
    }
}
