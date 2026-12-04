<?php
/**
 * Plugin Name: Gliffen Newsletter Popup
 * Plugin URI: https://github.com/Gliffen-Designs/Gliffen-Newsletter-Popup-Plugin
 * Description: A lightweight popup modal that displays a dedicated widget area. Drop any signup form (or other content) into the "Newsletter Popup" widget area.
 * Version: 1.0.1
 * Update URI: https://github.com/Gliffen-Designs/Gliffen-Newsletter-Popup-Plugin
 * Author: Gliffen
 * Author URI: https://gliffen.com
 * Requires at least: 5.0
 * Requires PHP: 7.2
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: gliffen-newsletter-popup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GNP_PLUGIN_FILE', __FILE__ );
define( 'GNP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GNP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GNP_VERSION', '1.0.1' );

require_once GNP_PLUGIN_DIR . 'inc/class-settings.php';
require_once GNP_PLUGIN_DIR . 'inc/class-widget-area.php';
require_once GNP_PLUGIN_DIR . 'inc/class-frontend.php';
require_once GNP_PLUGIN_DIR . 'inc/class-update-checker.php';

/**
 * Initialize the plugin
 */
function gnp_init() {
	GNP_Settings::init();
	GNP_Widget_Area::init();

	if ( ! is_admin() ) {
		GNP_Frontend::init();
	}

	// GitHub update checker
	GNP_Update_Checker::init();
}
add_action( 'plugins_loaded', 'gnp_init' );

/**
 * Add a Settings link on the Plugins screen
 */
function gnp_add_action_links( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . GNP_Settings::PAGE_SLUG ) ) . '">Settings</a>';
	array_unshift( $links, $settings_link );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'gnp_add_action_links' );

/**
 * Activation: store default settings
 */
function gnp_activate() {
	if ( false === get_option( GNP_Settings::OPTION_NAME ) ) {
		add_option( GNP_Settings::OPTION_NAME, GNP_Settings::defaults() );
	}
}
register_activation_hook( __FILE__, 'gnp_activate' );
