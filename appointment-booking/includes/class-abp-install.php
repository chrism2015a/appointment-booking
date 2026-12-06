<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Database schema installation and upgrades.
 */
class ABP_Install {

	public static function activate() {
		self::create_tables();
		update_option( 'abp_db_version', ABP_DB_VERSION );
		flush_rewrite_rules();
	}

	public static function deactivate() {
		flush_rewrite_rules();
	}

	public static function maybe_upgrade() {
		if ( get_option( 'abp_db_version' ) !== ABP_DB_VERSION ) {
			self::create_tables();
			update_option( 'abp_db_version', ABP_DB_VERSION );
		}
	}

	private static function create_tables() {
		global $wpdb;

		$charset = $wpdb->get_charset_collate();
		$p       = $wpdb->prefix;

		$sql = array();

		$sql[] = "CREATE TABLE {$p}abp_appointments (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			customer_name VARCHAR(190) NOT NULL,
			customer_email VARCHAR(190) NOT NULL,
			customer_phone VARCHAR(64) DEFAULT '',
			service VARCHAR(190) DEFAULT '',
			appointment_date DATE NOT NULL,
			appointment_time VARCHAR(10) NOT NULL,
			duration_minutes INT(11) UNSIGNED NOT NULL DEFAULT 30,
			status VARCHAR(20) NOT NULL DEFAULT 'pending',
			address_line1 VARCHAR(190) DEFAULT '',
			address_line2 VARCHAR(190) DEFAULT '',
			city VARCHAR(100) DEFAULT '',
			state VARCHAR(100) DEFAULT '',
			postal_code VARCHAR(32) DEFAULT '',
			country VARCHAR(100) DEFAULT '',
			message TEXT,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY appointment_date (appointment_date),
			KEY status (status),
			KEY customer_email (customer_email)
		) $charset;";

		$sql[] = "CREATE TABLE {$p}abp_notes (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			appointment_id BIGINT(20) UNSIGNED NOT NULL,
			author_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			author_label VARCHAR(190) DEFAULT '',
			note TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY appointment_id (appointment_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$p}abp_photos (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			appointment_id BIGINT(20) UNSIGNED NOT NULL,
			attachment_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			file_url VARCHAR(255) NOT NULL,
			file_name VARCHAR(190) DEFAULT '',
			caption VARCHAR(255) DEFAULT '',
			uploaded_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY appointment_id (appointment_id)
		) $charset;";

		$sql[] = "CREATE TABLE {$p}abp_contacts (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			email VARCHAR(190) NOT NULL,
			name VARCHAR(190) DEFAULT '',
			phone VARCHAR(64) DEFAULT '',
			address_line1 VARCHAR(190) DEFAULT '',
			address_line2 VARCHAR(190) DEFAULT '',
			city VARCHAR(100) DEFAULT '',
			state VARCHAR(100) DEFAULT '',
			postal_code VARCHAR(32) DEFAULT '',
			country VARCHAR(100) DEFAULT '',
			notes TEXT,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
		) $charset;";

		foreach ( $sql as $statement ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( $statement );
		}
	}
}