<?php
/**
 * Plugin Name:       Efekto
 * Description:       Connects your WordPress site to Efekto: adds your brand's Meta Pixel tracking code and automatic events - sent forms, phone and email taps, bookings and WooCommerce purchases - without copying any code.
 * Version:           1.2.1
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Efekto
 * Author URI:        https://efekto.ai
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       efekto
 *
 * @package Efekto
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EFEKTO_VERSION', '1.2.1' );
define( 'EFEKTO_FILE', __FILE__ );
define( 'EFEKTO_DIR', plugin_dir_path( __FILE__ ) );
define( 'EFEKTO_URL', plugin_dir_url( __FILE__ ) );

/*
 * Server address for API calls (config, ping) and the address the browser is sent to when connecting.
 * Both can be overridden in wp-config.php for testing, e.g. a local Efekto:
 *   define( 'EFEKTO_API_BASE', 'http://host.docker.internal:3100' );
 *   define( 'EFEKTO_APP_BASE', 'http://localhost:3100' );
 */
if ( ! defined( 'EFEKTO_API_BASE' ) ) {
	define( 'EFEKTO_API_BASE', 'https://efekto.ai' );
}
if ( ! defined( 'EFEKTO_APP_BASE' ) ) {
	define( 'EFEKTO_APP_BASE', EFEKTO_API_BASE );
}

require_once EFEKTO_DIR . 'includes/strings.php';
require_once EFEKTO_DIR . 'includes/class-efekto-api.php';
require_once EFEKTO_DIR . 'includes/class-efekto-admin.php';
require_once EFEKTO_DIR . 'includes/class-efekto-frontend.php';
require_once EFEKTO_DIR . 'includes/class-efekto-woo.php';
require_once EFEKTO_DIR . 'includes/class-efekto-rest.php';

register_activation_hook( __FILE__, array( 'Efekto_Api', 'schedule' ) );
register_deactivation_hook( __FILE__, array( 'Efekto_Api', 'unschedule' ) );

add_action( 'efekto_daily_refresh', array( 'Efekto_Api', 'refresh' ) );
add_action( 'plugins_loaded', array( 'Efekto_Admin', 'init' ) );
add_action( 'plugins_loaded', array( 'Efekto_Frontend', 'init' ) );
add_action( 'plugins_loaded', array( 'Efekto_Woo', 'init' ) );
add_action( 'plugins_loaded', array( 'Efekto_Rest', 'init' ) );
