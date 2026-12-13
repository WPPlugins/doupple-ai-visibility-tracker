<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Doupple_AVT_Bots {

    // Bot name => class. Longer names are listed first so short names can't shadow them.
    const BOTS = [
        'Claude-SearchBot'   => 'search',
        'Claude-User'        => 'user_fetch',
        'ClaudeBot'          => 'training',
        'ChatGPT-User'       => 'user_fetch',
        'OAI-SearchBot'      => 'search',
        'GPTBot'             => 'training',
        'PerplexityBot'      => 'search',
        'Perplexity-User'    => 'user_fetch',
        'Google-Extended'    => 'training',
        'Meta-ExternalAgent' => 'training',
        'Bytespider'         => 'training',
        'CCBot'              => 'training',
    ];

    public static function init() {
        add_action( 'template_redirect', [ __CLASS__, 'log_hit' ], 1 );
    }

    /**
     * Checks the visitor's User-Agent. If it matches a known AI bot, save a row.
     */
    public static function log_hit() {
        if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
            return;
        }

        $ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

        foreach ( self::BOTS as $name => $class ) {
            if ( stripos( $ua, $name ) !== false ) {
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to a custom plugin table; WordPress has no API for this. Rows are append-only and pruned by the daily cron.
                $wpdb->insert(
                    $wpdb->prefix . 'doupple_avt_bot_hits',
                    [
                        'bot_name'     => $name,
                        'bot_class'    => $class,
                        'request_path' => substr( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), 0, 512 ),
                        'http_status'  => 200,
                        'was_blocked'  => 0,
                        'hit_at'       => current_time( 'mysql', true ),
                    ],
                    [ '%s', '%s', '%s', '%d', '%d', '%s' ]
                );
                return;
            }
        }
    }
}
