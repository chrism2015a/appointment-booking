<?php
/**
 * Uninstall handler: removes plugin data when the plugin is deleted.
 *
 * @package appointment-booking
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}abp_appointments" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}abp_notes" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}abp_photos" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}abp_contacts" );

delete_option( 'abp_db_version' );
delete_option( 'abp_services' );
delete_option( 'abp_default_duration' );
delete_option( 'abp_notify_email' );
delete_option( 'abp_shortcode' );
delete_option( 'abp_mode' );
delete_option( 'abp_license' );
delete_option( 'abp_reminders' );
delete_option( 'abp_payments' );
delete_option( 'abp_business_hours' );
delete_option( 'abp_holidays' );
delete_option( 'abp_staff' );
delete_option( 'abp_service_products' );
wp_clear_scheduled_hook( 'abp_license_recheck' );