<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Doupple_AVT_Firewall {

    const OPTION = 'doupple_avt_block_training';

    public static function init() {
        add_action( 'admin_init', [ __CLASS__, 'register_setting' ] );
        add_action( 'admin_menu', [ __CLASS__, 'add_menu' ] );
        add_filter( 'robots_txt', [ __CLASS__, 'robots_txt' ], 10, 2 );
        add_action( 'template_redirect', [ __CLASS__, 'maybe_block' ], 0 );
    }

    public static function is_enabled() {
        return (bool) get_option( self::OPTION, 0 );
    }

    // Training bots from the logger's list.
    public static function training_bots() {
        return array_keys( array_filter( Doupple_AVT_Bots::BOTS, function ( $class ) {
            return 'training' === $class;
        } ) );
    }

    // Adds Disallow rules to robots.txt (polite bots read this).
    public static function robots_txt( $output, $public ) {
        if ( ! self::is_enabled() ) {
            return $output;
        }
        $output .= "\n# Added by Doupple AI Visibility Tracker\n";
        foreach ( self::training_bots() as $bot ) {
            $output .= "User-agent: {$bot}\nDisallow: /\n\n";
        }
        return $output;
    }

    // Blocks training bots that ignore robots.txt (returns 403).
    public static function maybe_block() {
        if ( ! self::is_enabled() || empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
            return;
        }

        $ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

        foreach ( self::training_bots() as $bot ) {
            // Google-Extended is a robots.txt token, not a real crawler, so skip it here.
            if ( 'Google-Extended' === $bot ) {
                continue;
            }
            if ( stripos( $ua, $bot ) !== false ) {
                global $wpdb;
                // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Writes to a custom plugin table; WordPress has no API for this. Rows are append-only and pruned by the daily cron.
                $wpdb->insert(
                    $wpdb->prefix . 'doupple_avt_bot_hits',
                    [
                        'bot_name'     => $bot,
                        'bot_class'    => 'training',
                        'request_path' => substr( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '/' ) ), 0, 512 ),
                        'http_status'  => 403,
                        'was_blocked'  => 1,
                        'hit_at'       => current_time( 'mysql', true ),
                    ],
                    [ '%s', '%s', '%s', '%d', '%d', '%s' ]
                );
                status_header( 403 );
                nocache_headers();
                wp_die( 'Forbidden', 'Forbidden', [ 'response' => 403 ] );
            }
        }
    }

    public static function add_menu() {
        add_options_page(
            'Doupple AI Visibility Tracker',
            'Doupple AI Visibility Tracker',
            'manage_options',
            'doupple-avt',
            [ __CLASS__, 'render_page' ]
        );
    }

    public static function register_setting() {
        register_setting( 'doupple_avt', self::OPTION, [
            'type'              => 'boolean',
            'default'           => 0,
            'sanitize_callback' => 'rest_sanitize_boolean',
        ] );
        register_setting( 'doupple_avt', 'doupple_avt_referral_days', [
            'type'              => 'integer',
            'default'           => 14,
            'sanitize_callback' => [ __CLASS__, 'sanitize_referral_days' ],
        ] );
        register_setting( 'doupple_avt', 'doupple_avt_bot_days', [
            'type'              => 'integer',
            'default'           => 7,
            'sanitize_callback' => [ __CLASS__, 'sanitize_bot_days' ],
        ] );
    }

    public static function sanitize_referral_days( $value ) {
        $value = absint( $value );
        return in_array( $value, [ 7, 14, 30, 90 ], true ) ? $value : 14;
    }

    public static function sanitize_bot_days( $value ) {
        $value = absint( $value );
        return in_array( $value, [ 7, 14, 30, 90 ], true ) ? $value : 7;
    }

    public static function render_page() {
        $blocking_enabled = self::is_enabled();
        $referral_days    = self::sanitize_referral_days( get_option( 'doupple_avt_referral_days', 14 ) );
        $bot_days         = self::sanitize_bot_days( get_option( 'doupple_avt_bot_days', 7 ) );
        ?>
        <div class="wrap doupple-avt-settings">
            
            <div class="avt-settings-shell">
                <header class="avt-settings-header">

                    <div>
                        <p class="avt-settings-kicker"><?php echo esc_html( 'Privacy controls' ); ?></p>
                        <h1><?php echo esc_html( 'Doupple AI Visibility Tracker' ); ?></h1>
                        <p class="avt-settings-intro"><?php echo esc_html( 'Choose whether AI training crawlers can access your site. Search and answer bots remain allowed.' ); ?></p>
                    </div>
                </header>
                <form method="post" action="options.php">
                    <?php settings_fields( 'doupple_avt' ); ?>
                    <input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>" value="0">
                    <section class="avt-setting-card">
                        <div class="avt-setting-heading">
                            <div>
                                <h2><?php echo esc_html( 'Block AI training scrapers' ); ?></h2>
                                <p><?php echo esc_html( 'Training bots such as GPTBot, ClaudeBot, CCBot, and others will be asked not to crawl and blocked if they ignore the rule.' ); ?></p>
                            </div>
                            <span class="avt-setting-state <?php echo $blocking_enabled ? '' : esc_attr( 'is-off' ); ?>"><?php echo esc_html( $blocking_enabled ? 'Blocking on' : 'Blocking off' ); ?></span>
                        </div>
                        <label class="avt-setting-toggle">
                            <input type="checkbox" name="<?php echo esc_attr( self::OPTION ); ?>" value="1" <?php checked( $blocking_enabled ); ?>>
                            <span><?php echo esc_html( 'Block AI training scrapers (GPTBot, ClaudeBot, CCBot, and others)' ); ?></span>
                        </label>
                        <p class="avt-setting-note">
                            <svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10 1.5 18 4v5.2c0 4.5-3.1 7.8-8 9.3-4.9-1.5-8-4.8-8-9.3V4l8-2.5Zm-1 11 5-5-1.4-1.4L9 9.7 7.4 8.1 6 9.5l3 3Z"/></svg>
                            <span><?php echo esc_html( 'AI search and answer bots (OAI-SearchBot, PerplexityBot) stay allowed.' ); ?></span>
                        </p>
                    </section>
                    <section class="avt-setting-card avt-retention-card">
                        <div class="avt-setting-heading">
                            <div>
                                <h2><?php echo esc_html( 'Data retention' ); ?></h2>
                                <p><?php echo esc_html( 'Choose how long referral data and bot logs are kept before daily cleanup removes them.' ); ?></p>
                            </div>
                        </div>
                        <div class="avt-retention-grid">
                            <label for="doupple-avt-referral-days">
                                <span><?php echo esc_html( 'Keep AI referral data for' ); ?></span>
                                <select id="doupple-avt-referral-days" name="doupple_avt_referral_days">
                                    <?php foreach ( [ 7, 14, 30, 90 ] as $days ) : ?>
                                        <option value="<?php echo esc_attr( $days ); ?>" <?php selected( $referral_days, $days ); ?>><?php echo esc_html( $days . ' days' ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label for="doupple-avt-bot-days">
                                <span><?php echo esc_html( 'Keep AI bot logs for' ); ?></span>
                                <select id="doupple-avt-bot-days" name="doupple_avt_bot_days">
                                    <?php foreach ( [ 7, 14, 30, 90 ] as $days ) : ?>
                                        <option value="<?php echo esc_attr( $days ); ?>" <?php selected( $bot_days, $days ); ?>><?php echo esc_html( $days . ' days' ); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                        </div>
                    </section>
                    <?php submit_button(); ?>
                </form>
            </div>
        </div>
        <?php
    }
}
