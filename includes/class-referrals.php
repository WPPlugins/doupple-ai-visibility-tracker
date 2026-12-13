<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Doupple_AVT_Referrals {

    const RATE_LIMIT = 30;

    // Host lists for each AI engine. Matched on the host only, never the full URL.
    const ENGINES = [
        'chatgpt'    => [ 'chatgpt.com', 'chat.openai.com' ],
        'perplexity' => [ 'perplexity.ai' ],
        'gemini'     => [ 'gemini.google.com' ],
        'claude'     => [ 'claude.ai' ],
    ];

    public static function init() {
        add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_beacon' ] );
        add_action( 'rest_api_init', [ __CLASS__, 'register_route' ] );
    }

    /**
     * Find which AI engine (if any) a referrer host belongs to.
     */
    public static function detect_engine( $host ) {
        $host = strtolower( $host );
        foreach ( self::ENGINES as $engine => $hosts ) {
            foreach ( $hosts as $allowed ) {
                if ( $host === $allowed || substr( $host, -strlen( '.' . $allowed ) ) === '.' . $allowed ) {
                    return $engine;
                }
            }
        }
        return null;
    }

    public static function enqueue_beacon() {
        if ( is_admin() ) {
            return;
        }
        wp_enqueue_script(
            'doupple-avt-beacon',
            DOUPPLE_AVT_URL . 'assets/beacon.js',
            [],
            DOUPPLE_AVT_VERSION,
            true
        );
        wp_localize_script( 'doupple-avt-beacon', 'doupppleAvt', [
            'endpoint' => esc_url_raw( rest_url( 'doupple-avt/v1/referral' ) ),
        ] );
    }

    public static function register_route() {
        register_rest_route( 'doupple-avt/v1', '/referral', [
            'methods'             => 'POST',
            'callback'            => [ __CLASS__, 'record_referral' ],
            'permission_callback' => '__return_true',
        ] );
    }

    /**
     * Receives the beacon from the browser and saves an AI referral row.
     */
    public static function record_referral( WP_REST_Request $request ) {
        $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        if ( '' === $ip ) {
            return new WP_REST_Response( [ 'ok' => false ], 429 );
        }

        $key   = 'doupple_avt_rl_' . md5( wp_hash( $ip ) );
        $count = (int) get_transient( $key );
        if ( $count >= self::RATE_LIMIT ) {
            return new WP_REST_Response( [ 'ok' => false ], 429 );
        }
        set_transient( $key, $count + 1, MINUTE_IN_SECONDS );

        $referrer_input = (string) $request->get_param( 'referrer' );
        $path_input     = (string) $request->get_param( 'path' );
        if ( strlen( $referrer_input ) > 2048 || strlen( $path_input ) > 512 ) {
            return new WP_REST_Response( [ 'ok' => false ], 400 );
        }

        $referrer = esc_url_raw( $referrer_input );
        $path     = sanitize_text_field( $path_input );
        $post_id  = absint( $request->get_param( 'post_id' ) );

        $host = wp_parse_url( $referrer, PHP_URL_HOST );
        if ( empty( $host ) ) {
            return new WP_REST_Response( [ 'ok' => false ], 200 );
        }

        $engine = self::detect_engine( $host );
        if ( null === $engine ) {
            return new WP_REST_Response( [ 'ok' => false ], 200 );
        }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to a custom plugin table; WordPress has no API for this. Rows are append-only and pruned by the daily cron.
        $wpdb->insert(
            $wpdb->prefix . 'doupple_avt_referrals',
            [
                'engine'        => $engine,
                'landing_path'  => substr( $path, 0, 512 ),
                'post_id'       => $post_id ?: null,
                'referrer_host' => substr( $host, 0, 191 ),
                'visited_at'    => current_time( 'mysql', true ),
            ],
            [ '%s', '%s', '%d', '%s', '%s' ]
        );

        return new WP_REST_Response( [ 'ok' => true ], 200 );
    }
}
