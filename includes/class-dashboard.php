<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Doupple_AVT_Dashboard {

    const ENGINE_LABELS = [
        'chatgpt'    => 'ChatGPT',
        'perplexity' => 'Perplexity',
        'gemini'     => 'Gemini',
        'claude'     => 'Claude',
    ];

    public static function init() {
        add_action( 'admin_menu', [ __CLASS__, 'add_menu' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_assets' ] );
    }

    public static function enqueue_assets( $hook_suffix ) {
        $stats_hook    = 'tools_page_doupple-avt-stats';
        $settings_hook = 'settings_page_doupple-avt';

        if ( ! in_array( $hook_suffix, [ $stats_hook, $settings_hook ], true ) ) {
            return;
        }

        wp_enqueue_style(
            'doupple-avt-admin',
            DOUPPLE_AVT_URL . 'assets/admin.css',
            [],
            DOUPPLE_AVT_VERSION
        );

        if ( $stats_hook !== $hook_suffix ) {
            return;
        }

        wp_enqueue_script(
            'doupple-avt-stats',
            DOUPPLE_AVT_URL . 'assets/stats.js',
            [],
            DOUPPLE_AVT_VERSION,
            true
        );
    }

    public static function add_menu() {
        add_management_page(
            'AI Visibility Stats',
            'AI Visibility',
            'manage_options',
            'doupple-avt-stats',
            [ __CLASS__, 'render_page' ]
        );
    }

    public static function render_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }


        global $wpdb;
        $now       = current_time( 'mysql', true );
        $ref_table = $wpdb->prefix . 'doupple_avt_referrals';
        $bot_table = $wpdb->prefix . 'doupple_avt_bot_hits';
        $referral_days = absint( get_option( 'doupple_avt_referral_days', 14 ) );
        $bot_days      = absint( get_option( 'doupple_avt_bot_days', 7 ) );

        if ( ! in_array( $referral_days, [ 7, 14, 30, 90 ], true ) ) {
            $referral_days = 14;
        }
        if ( ! in_array( $bot_days, [ 7, 14, 30, 90 ], true ) ) {
            $bot_days = 7;
        }

        $engines = [];
        $pages   = [];
        $bots    = [];

        // %i is a WordPress placeholder for table and column names (WordPress 6.2+).
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live stats must not be cached.
        $engines = $wpdb->get_results( $wpdb->prepare(
            "SELECT engine, COUNT(*) AS hits FROM %i
             WHERE visited_at >= DATE_SUB( %s, INTERVAL %d DAY )
             GROUP BY engine ORDER BY hits DESC",
            $ref_table,
            $now,
            $referral_days
        ) );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live stats must not be cached.
        $pages = $wpdb->get_results( $wpdb->prepare(
            "SELECT landing_path, COUNT(*) AS hits FROM %i
             WHERE visited_at >= DATE_SUB( %s, INTERVAL %d DAY )
             GROUP BY landing_path ORDER BY hits DESC LIMIT 5",
            $ref_table,
            $now,
            $referral_days
        ) );

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Live stats must not be cached.
        $bots = $wpdb->get_results( $wpdb->prepare(
            "SELECT bot_name, bot_class, COUNT(*) AS hits, SUM(was_blocked) AS blocked
             FROM %i
             WHERE hit_at >= DATE_SUB( %s, INTERVAL %d DAY )
             GROUP BY bot_name, bot_class ORDER BY hits DESC",
            $bot_table,
            $now,
            $bot_days
        ) );

        $referral_total = 0;
        foreach ( $engines as $row ) {
            $referral_total += (int) $row->hits;
        }
        $top_engine = ! empty( $engines ) ? ( self::ENGINE_LABELS[ $engines[0]->engine ] ?? ucfirst( $engines[0]->engine ) ) : 'None yet';
        $bot_total = 0;
        $blocked_total = 0;
        foreach ( $bots as $row ) {
            $bot_total += (int) $row->hits;
            $blocked_total += (int) $row->blocked;
        }
        $max_engine_hits = 0;
        foreach ( $engines as $row ) {
            $max_engine_hits = max( $max_engine_hits, (int) $row->hits );
        }
        $max_bot_hits = 0;
        foreach ( $bots as $row ) {
            $max_bot_hits = max( $max_bot_hits, (int) $row->hits );
        }
        $blocking_enabled = Doupple_AVT_Firewall::is_enabled();
        $settings_url      = admin_url( 'options-general.php?page=doupple-avt' );
        $overview_url      = admin_url( 'tools.php?page=doupple-avt-stats' );


        ?>
        <div class="wrap doupple-avt-dashboard" data-theme="light">
            
            <div class="avt-layout">
                <aside class="avt-sidebar" aria-label="AI Visibility Tracker navigation">
                    <div class="avt-brand">
                        
                        <span><?php echo esc_html( 'Doupple AI Visibility Tracker' ); ?></span>
                    </div>
                    <nav class="avt-nav" aria-label="Plugin menu">
                        <a class="avt-nav-item is-active" href="<?php echo esc_url( $overview_url ); ?>" aria-current="page">
                            <svg class="avt-nav-icon" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><rect x="2" y="2" width="7" height="7" rx="1" fill="currentColor"/><rect x="11" y="2" width="7" height="7" rx="1" fill="currentColor"/><rect x="2" y="11" width="7" height="7" rx="1" fill="currentColor"/><rect x="11" y="11" width="7" height="7" rx="1" fill="currentColor"/></svg>
                            <span><?php echo esc_html( 'Overview' ); ?></span>
                        </a>
                        <a class="avt-nav-item" href="<?php echo esc_url( $settings_url ); ?>">
                            <svg class="avt-nav-icon" viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M8.7 2h2.6l.5 2a6.3 6.3 0 0 1 1.4.8l1.9-.7 1.3 2.2-1.5 1.4a6 6 0 0 1 0 1.6l1.5 1.4-1.3 2.2-1.9-.7a6.3 6.3 0 0 1-1.4.8l-.5 2H8.7l-.5-2a6.3 6.3 0 0 1-1.4-.8l-1.9.7-1.3-2.2 1.5-1.4a6 6 0 0 1 0-1.6L3.6 6.3l1.3-2.2 1.9.7a6.3 6.3 0 0 1 1.4-.8l.5-2ZM10 7a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z"/></svg>
                            <span><?php echo esc_html( 'Settings' ); ?></span>
                        </a>

                    </nav>
                </aside>

                <main class="avt-content">
                    <header class="avt-content-header">
                        <h1><?php echo esc_html( 'AI Visibility Stats' ); ?></h1>
                        <div class="avt-theme-switcher" role="group" aria-label="Theme">
                            <button type="button" data-theme-choice="light" aria-pressed="true"><?php echo esc_html( 'Light' ); ?></button>
                            <button type="button" data-theme-choice="dark" aria-pressed="false"><?php echo esc_html( 'Dark' ); ?></button>
                            <button type="button" data-theme-choice="mono" aria-pressed="false"><?php echo esc_html( 'Mono' ); ?></button>
                        </div>
                    </header>

                    <div class="avt-cards">
                        <section class="avt-card">
                            <p class="avt-card-label">
                                <svg class="avt-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><defs><linearGradient id="avt-gradient-referrals" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#3b82f6"/><stop offset="100%" stop-color="#8b5cf6"/></linearGradient></defs><path class="avt-icon-fill" fill="url(#avt-gradient-referrals)" d="M3 12a9 9 0 0 1 15.4-6.4L21 3v7h-7l2.3-2.3A6 6 0 1 0 18 12h3A9 9 0 1 1 3 12Z"/></svg>
                                <span><?php echo esc_html( 'AI referral visits (' . $referral_days . ' days)' ); ?></span>
                            </p>
                            <p class="avt-card-value"><?php echo esc_html( $referral_total ); ?></p>
                            <?php if ( empty( $engines ) ) : ?>
                                <p class="avt-card-note"><?php echo esc_html( 'No visits from AI engines yet. Note: some AI apps hide the referrer, so these numbers are a minimum.' ); ?></p>
                            <?php else : ?>
                                <p class="avt-card-note"><?php echo esc_html( 'Some AI apps hide the referrer, so these numbers are a minimum.' ); ?></p>
                            <?php endif; ?>
                        </section>
                        <section class="avt-card">
                            <p class="avt-card-label">
                                <svg class="avt-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><defs><linearGradient id="avt-gradient-engine" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#22c55e"/><stop offset="100%" stop-color="#14b8a6"/></linearGradient></defs><path class="avt-icon-fill" fill="url(#avt-gradient-engine)" d="M12 2 14.5 9.5 22 12l-7.5 2.5L12 22l-2.5-7.5L2 12l7.5-2.5L12 2Z"/></svg>
                                <span><?php echo esc_html( 'Top AI engine' ); ?></span>
                            </p>
                            <p class="avt-card-value"><?php echo esc_html( $top_engine ); ?></p>
                        </section>
                        <section class="avt-card">
                            <p class="avt-card-label">
                                <svg class="avt-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><defs><linearGradient id="avt-gradient-bots" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#f97316"/><stop offset="100%" stop-color="#f59e0b"/></linearGradient></defs><path class="avt-icon-fill" fill="url(#avt-gradient-bots)" d="M12 2a2 2 0 0 1 2 2v1.1a7 7 0 0 1 5 6.7V18a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-6.2a7 7 0 0 1 5-6.7V4a2 2 0 0 1 2-2Zm-3 9a1.4 1.4 0 1 0 0 2.8A1.4 1.4 0 0 0 9 11Zm6 0a1.4 1.4 0 1 0 0 2.8A1.4 1.4 0 0 0 15 11Z"/></svg>
                                <span><?php echo esc_html( 'AI bot visits (' . $bot_days . ' days)' ); ?></span>
                            </p>
                            <p class="avt-card-value"><?php echo esc_html( $bot_total ); ?></p>
                            <p class="avt-card-note"><?php echo esc_html( 'Bots served from a cache plugin or CDN may not be counted.' ); ?></p>
                        </section>
                        <section class="avt-card">
                            <p class="avt-card-label">
                                <svg class="avt-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><defs><linearGradient id="avt-gradient-blocked" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#ef4444"/><stop offset="100%" stop-color="#ec4899"/></linearGradient></defs><path class="avt-icon-fill" fill="url(#avt-gradient-blocked)" d="M12 2 21 6v5c0 5.5-3.8 9.5-9 11-5.2-1.5-9-5.5-9-11V6l9-4Zm-1 5v6h2V7h-2Zm0 8v2h2v-2h-2Z"/></svg>
                                <span><?php echo esc_html( 'Training bots blocked (' . $bot_days . ' days)' ); ?></span>
                            </p>
                            <p class="avt-card-value"><?php echo esc_html( $blocked_total ); ?></p>
                        </section>
                    </div>

                    <div class="avt-charts">
                        <section class="avt-chart-panel">
                            <h2><?php echo esc_html( 'AI referral visits by engine' ); ?></h2>
                            <?php if ( empty( $engines ) ) : ?>
                                <p class="avt-chart-empty"><?php echo esc_html( 'No AI referral visits to chart yet.' ); ?></p>
                            <?php else : ?>
                                <?php foreach ( $engines as $row ) : ?>
                                    <?php $bar_width = $max_engine_hits > 0 ? (int) round( ( (int) $row->hits / $max_engine_hits ) * 100 ) : 0; ?>
                                    <div class="avt-chart-row">
                                        <div class="avt-chart-labels">
                                            <span><?php echo esc_html( self::ENGINE_LABELS[ $row->engine ] ?? ucfirst( $row->engine ) ); ?></span>
                                            <strong><?php echo esc_html( $row->hits ); ?></strong>
                                        </div>
                                        <progress class="avt-chart-track" max="100" value="<?php echo esc_attr( $bar_width ); ?>" aria-label="<?php echo esc_attr( ( self::ENGINE_LABELS[ $row->engine ] ?? ucfirst( $row->engine ) ) . ' referral visits' ); ?>"><?php echo esc_html( $bar_width . '%' ); ?></progress>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </section>
                        <section class="avt-chart-panel">
                            <h2><?php echo esc_html( 'AI bot visits by bot' ); ?></h2>
                            <?php if ( empty( $bots ) ) : ?>
                                <p class="avt-chart-empty"><?php echo esc_html( 'No AI bot visits to chart yet.' ); ?></p>
                            <?php else : ?>
                                <?php foreach ( $bots as $row ) : ?>
                                    <?php $bar_width = $max_bot_hits > 0 ? (int) round( ( (int) $row->hits / $max_bot_hits ) * 100 ) : 0; ?>
                                    <div class="avt-chart-row">
                                        <div class="avt-chart-labels">
                                            <span><?php echo esc_html( $row->bot_name ); ?></span>
                                            <strong><?php echo esc_html( $row->hits ); ?></strong>
                                        </div>
                                        <progress class="avt-chart-track" max="100" value="<?php echo esc_attr( $bar_width ); ?>" aria-label="<?php echo esc_attr( ( self::ENGINE_LABELS[ $row->engine ] ?? ucfirst( $row->engine ) ) . ' referral visits' ); ?>"><?php echo esc_html( $bar_width . '%' ); ?></progress>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </section>
                    </div>
                    <?php if ( $blocking_enabled ) : ?>
                        <p class="avt-status avt-status-on"><?php echo esc_html( 'Training bot blocking is ON' ); ?></p>
                    <?php else : ?>
                        <p class="avt-status avt-status-off"><?php echo esc_html( 'Training bot blocking is OFF.' ); ?> <a href="<?php echo esc_url( $settings_url ); ?>"><?php echo esc_html( 'Configure it in Settings > AI Visibility Tracker' ); ?></a></p>
                    <?php endif; ?>

                    <div class="avt-panels">
                        <section class="avt-panel">
                            <h2><?php echo esc_html( 'Top landing pages from AI' ); ?></h2>
                            <?php if ( empty( $pages ) ) : ?>
                                <p><?php echo esc_html( 'No landing pages yet.' ); ?></p>
                            <?php else : ?>
                                <ul class="avt-list">
                                    <?php foreach ( $pages as $row ) : ?>
                                        <li>
                                            <span class="avt-page-path"><?php echo esc_html( $row->landing_path ); ?></span>
                                            <strong><?php echo esc_html( $row->hits ); ?> <?php echo esc_html( 'visits' ); ?></strong>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </section>

                        <section class="avt-panel">
                            <h2><?php echo esc_html( 'AI bot activity' ); ?></h2>
                            <?php if ( empty( $bots ) ) : ?>
                                <p><?php echo esc_html( 'No AI bot visits yet. Bots served from a cache plugin or Cloudflare are not counted.' ); ?></p>
                            <?php else : ?>
                                <ul class="avt-list">
                                    <?php foreach ( $bots as $row ) : ?>
                                        <li>
                                            <span class="avt-bot-details">
                                                <strong><?php echo esc_html( $row->bot_name ); ?></strong>
                                                <span class="avt-badge avt-badge-<?php echo esc_attr( sanitize_html_class( $row->bot_class ) ); ?>"><?php echo esc_html( $row->bot_class ); ?></span>
                                            </span>
                                            <span class="avt-bot-counts"><?php echo esc_html( $row->hits ); ?> <?php echo esc_html( 'visits' ); ?> · <?php echo esc_html( $row->blocked ); ?> <?php echo esc_html( 'blocked' ); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </section>
                    </div>

                </main>
            </div>
        </div>
        <?php
    }
}