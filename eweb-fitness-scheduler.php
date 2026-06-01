<?php
/**
 * Plugin Name:       EWEB - Fitness Fit & Fun Scheduler
 * Plugin URI:        https://github.com/Yisus-Develop/eweb-fitness-scheduler
 * Description:       Weekly gym schedule manager for Fit & Fun Fitness Camping. Native PHP rendering with PDF export.
 * Version:           2.0.10
 * Requires at least: 6.0
 * Requires PHP:      8.1
 * Author:            enlaweb
 * Author URI:        https://enlaweb.pt
 * License:           GPL-2.0-or-later
 * Text Domain:       eweb-fitness-scheduler
 */

defined( 'ABSPATH' ) || exit;

define( 'EWEB_FITNESS_VERSION', '2.0.10' );
define( 'EWEB_FITNESS_PATH', plugin_dir_path( __FILE__ ) );
define( 'EWEB_FITNESS_URL', plugin_dir_url( __FILE__ ) );

add_action( 'plugins_loaded', function() {
	load_plugin_textdomain( 'eweb-fitness-scheduler', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
} );

require_once EWEB_FITNESS_PATH . 'includes/class-eweb-fitness-db.php';
require_once EWEB_FITNESS_PATH . 'includes/class-eweb-fitness-settings.php';
require_once EWEB_FITNESS_PATH . 'includes/class-eweb-fitness-renderer.php';
require_once EWEB_FITNESS_PATH . 'includes/class-eweb-fitness-api.php';
require_once EWEB_FITNESS_PATH . 'includes/class-eweb-fitness-admin.php';
require_once EWEB_FITNESS_PATH . 'includes/class-eweb-github-updater.php';
require_once EWEB_FITNESS_PATH . 'includes/class-eweb-membership-settings.php';
require_once EWEB_FITNESS_PATH . 'includes/class-eweb-membership-shortcodes.php';
require_once EWEB_FITNESS_PATH . 'includes/class-eweb-membership-leads.php';

// Initialize the Elite Auto-Updater via GitHub Releases.
new EWEB_GitHub_Updater( __FILE__, 'Yisus-Develop', 'eweb-fitness-scheduler' );

function eweb_fitness_init(): void {
	Eweb_Fitness_Renderer::register();
	Eweb_Fitness_Api::register();
	Eweb_Membership_Shortcodes::register();
	if ( is_admin() ) {
		Eweb_Fitness_Admin::register();
		Eweb_Fitness_Settings::register();
		Eweb_Membership_Settings::register();
		Eweb_Membership_Leads::register();
	}
}
add_action( 'plugins_loaded', 'eweb_fitness_init' );

register_activation_hook( __FILE__, function (): void {
	Eweb_Fitness_Db::install();
	Eweb_Fitness_Db::seed();
} );
