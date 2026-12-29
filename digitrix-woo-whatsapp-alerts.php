<?php
/**
 * Plugin Name:       Woo WhatsApp Order Alerts — Digitrix
 * Plugin URI:        https://digitrix.net
 * Description:       Send WooCommerce order alerts on WhatsApp with one tap using free wa.me links. No paid API required: links open WhatsApp with the message prefilled for the store owner or the customer.
 * Version:           1.0.0
 * Author:            Digitrix
 * Author URI:        https://digitrix.net
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       digitrix-woo-whatsapp-alerts
 * Domain Path:       /languages
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package DigitrixWooWhatsAppAlerts
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DWWA_VERSION', '1.0.0' );
define( 'DWWA_PLUGIN_FILE', __FILE__ );
define( 'DWWA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'DWWA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Load the plugin text domain for translations.
 *
 * @return void
 */
function dwwa_load_textdomain() {
	load_plugin_textdomain( 'digitrix-woo-whatsapp-alerts', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'dwwa_load_textdomain', 1 );

/**
 * Check whether WooCommerce is active.
 *
 * @return bool
 */
function dwwa_is_woocommerce_active() {
	return class_exists( 'WooCommerce' );
}

/**
 * Show an admin notice when WooCommerce is missing. Never fatal.
 *
 * @return void
 */
function dwwa_woocommerce_missing_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	?>
	<div class="notice notice-warning">
		<p>
			<?php
			echo esc_html__( 'Woo WhatsApp Order Alerts — Digitrix requires WooCommerce to be installed and active. The WhatsApp features are disabled until WooCommerce is active.', 'digitrix-woo-whatsapp-alerts' );
			?>
		</p>
	</div>
	<?php
}

/**
 * Bootstrap the plugin once all plugins are loaded.
 *
 * @return void
 */
function dwwa_bootstrap() {
	if ( ! dwwa_is_woocommerce_active() ) {
		add_action( 'admin_notices', 'dwwa_woocommerce_missing_notice' );
		return;
	}

	require_once DWWA_PLUGIN_DIR . 'includes/class-dwwa-settings.php';
	require_once DWWA_PLUGIN_DIR . 'includes/class-dwwa-messages.php';
	require_once DWWA_PLUGIN_DIR . 'includes/class-dwwa-admin.php';
	require_once DWWA_PLUGIN_DIR . 'includes/class-dwwa-frontend.php';

	DWWA_Settings::instance();
	DWWA_Admin::instance();
	DWWA_Frontend::instance();
}
add_action( 'plugins_loaded', 'dwwa_bootstrap', 20 );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage.
 *
 * @return void
 */
function dwwa_declare_hpos_compatibility() {
	if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
}
add_action( 'before_woocommerce_init', 'dwwa_declare_hpos_compatibility' );

/**
 * Activation hook: set sensible default options.
 *
 * @return void
 */
function dwwa_activate() {
	if ( ! class_exists( 'DWWA_Settings' ) ) {
		require_once DWWA_PLUGIN_DIR . 'includes/class-dwwa-settings.php';
	}
	if ( false === get_option( 'dwwa_settings', false ) ) {
		add_option( 'dwwa_settings', DWWA_Settings::defaults() );
	}
}
register_activation_hook( __FILE__, 'dwwa_activate' );
