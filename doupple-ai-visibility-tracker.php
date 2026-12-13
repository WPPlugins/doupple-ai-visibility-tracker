<?php
/**
 * Plugin Name:       Doupple AI Visibility Tracker
 * Description:       Track AI referral traffic and AI bot activity. Companion to your SEO plugin.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Team Doupple
 * License:           GPL-2.0-or-later
 * Text Domain:       doupple-ai-visibility-tracker
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'DOUPPLE_AVT_VERSION', '1.0.0' );
define( 'DOUPPLE_AVT_DB_VERSION', '1' );
define( 'DOUPPLE_AVT_PATH', plugin_dir_path( __FILE__ ) );
define( 'DOUPPLE_AVT_URL', plugin_dir_url( __FILE__ ) );

require_once DOUPPLE_AVT_PATH . 'includes/class-installer.php';
require_once DOUPPLE_AVT_PATH . 'includes/class-referrals.php';
require_once DOUPPLE_AVT_PATH . 'includes/class-bots.php';
require_once DOUPPLE_AVT_PATH . 'includes/class-pruner.php';
require_once DOUPPLE_AVT_PATH . 'includes/class-firewall.php';
require_once DOUPPLE_AVT_PATH . 'includes/class-dashboard.php';

register_activation_hook( __FILE__, [ 'Doupple_AVT_Installer', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'Doupple_AVT_Pruner', 'unschedule' ] );

add_action( 'plugins_loaded', function () {
    Doupple_AVT_Referrals::init();
    Doupple_AVT_Bots::init();
    Doupple_AVT_Pruner::init();
    Doupple_AVT_Firewall::init();
    Doupple_AVT_Dashboard::init();
} );
