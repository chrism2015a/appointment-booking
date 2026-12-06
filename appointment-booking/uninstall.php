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