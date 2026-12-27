<?php
/**
 * Plugin Name:       Appointment Booking
 * Plugin URI:        https://github.com/chrism2015a/appointment-booking
 * Description:       Customer-facing appointment booking with an admin panel for managing appointments, notes, photos, and contact details. Licensed per site by Mottershead IT Services.
 * Version:           1.12.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Mottershead IT Services
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ABP_VERSION', '1.12.1' );
define( 'ABP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'ABP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'ABP_DB_VERSION', '1.9.0' );

require_once ABP_PLUGIN_DIR . 'includes/class-abp-install.php';
require_once ABP_PLUGIN_DIR . 'includes/class-abp-license.php';
require_once ABP_PLUGIN_DIR . 'includes/class-abp-reminders.php';
require_once ABP_PLUGIN_DIR . 'includes/class-abp-bookings.php';
require_once ABP_PLUGIN_DIR . 'includes/class-abp-admin.php';
require_once ABP_PLUGIN_DIR . 'includes/class-abp-shortcode.php';
require_once ABP_PLUGIN_DIR . 'includes/class-abp-ajax.php';
require_once ABP_PLUGIN_DIR . 'includes/class-abp-payments.php';

register_activation_hook( __FILE__, array( 'ABP_Install', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'ABP_Install', 'deactivate' ) );

add_action( 'plugins_loaded', function () {
	ABP_Install::maybe_upgrade();
	ABP_License::init_cron();
	ABP_Bookings::init();
	ABP_Shortcode::init();
	ABP_Ajax::init();
	ABP_Reminders::init();
	ABP_Payments::init_hooks();
	if ( is_admin() ) {
		ABP_Admin::init();
	}
} );