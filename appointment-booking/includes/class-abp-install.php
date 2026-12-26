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
		if ( class_exists( 'ABP_Reminders' ) ) {
			ABP_Reminders::unschedule();
		}
		if ( class_exists( 'ABP_License' ) ) {
			wp_clear_scheduled_hook( ABP_License::CRON_HOOK );
		}
	}

	public static function maybe_upgrade() {
		$installed = get_option( 'abp_db_version', '0' );

		if ( $installed !== ABP_DB_VERSION ) {
			self::create_tables();
			update_option( 'abp_db_version', ABP_DB_VERSION );
		}

		if ( version_compare( $installed, '1.4.0', '<' ) ) {
			self::upgrade_notes_to_customer();
		}

		if ( version_compare( $installed, '1.5.0', '<' ) ) {
			self::upgrade_photos_to_customer();
		}

		if ( version_compare( $installed, '1.6.0', '<' ) ) {
			self::upgrade_v160();
		}

		if ( version_compare( $installed, '1.7.0', '<' ) ) {
			self::upgrade_v170();
		}

		if ( version_compare( $installed, '1.9.0', '<' ) ) {
			self::upgrade_v190();
		}
	}

	/**
	 * v1.9.0: staff_id column on appointments.
	 */
	private static function upgrade_v190() {
		global $wpdb;

		$p   = $wpdb->prefix;
		$col = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM ' . $p . 'abp_appointments LIKE %s', 'staff_id' ) );
		if ( ! $col ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "ALTER TABLE {$p}abp_appointments ADD staff_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0 AFTER service" );
		}
	}

	/**
	 * v1.7.0: payment tracking columns on appointments.
	 */
	private static function upgrade_v170() {
		global $wpdb;

		$p = $wpdb->prefix;

		foreach ( array( 'payment_status' => "VARCHAR(20) DEFAULT ''", 'payment_order_id' => 'BIGINT(20) UNSIGNED DEFAULT 0' ) as $col_name => $col_def ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$col = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM ' . $p . 'abp_appointments LIKE %s', $col_name ) );
			if ( ! $col ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->query( "ALTER TABLE {$p}abp_appointments ADD {$col_name} {$col_def}" );
			}
		}
	}

	/**
	 * v1.6.0: add reminder tracking to appointments and a
	 * view_token column to contacts (used by the front-end
	 * "My Appointments" shortcode).
	 */
	private static function upgrade_v160() {
		global $wpdb;

		$p = $wpdb->prefix;

		foreach ( array( 'reminder_email_sent' => 'DATETIME NULL', 'reminder_sms_sent' => 'DATETIME NULL' ) as $col_name => $col_def ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$col = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM ' . $p . 'abp_appointments LIKE %s', $col_name ) );
			if ( ! $col ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->query( "ALTER TABLE {$p}abp_appointments ADD {$col_name} {$col_def}" );
			}
		}

		$col = $wpdb->get_var(
			$wpdb->prepare( 'SHOW COLUMNS FROM ' . $p . 'abp_contacts LIKE %s', 'view_token' ) // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		);
		if ( ! $col ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "ALTER TABLE {$p}abp_contacts ADD view_token VARCHAR(64) DEFAULT ''" );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( "UPDATE {$p}abp_contacts SET view_token = '' WHERE view_token IS NULL" );
		}
	}

	/**
	 * Migrate photos from appointment-specific to customer-specific.
	 *
	 * Same approach as the notes migration: rebuild the table keyed by
	 * customer email, copying existing rows via the appointment lookup.
	 */
	private static function upgrade_photos_to_customer() {
		global $wpdb;

		$p       = $wpdb->prefix;
		$old     = $wpdb->prefix . 'abp_photos';
		$new     = $wpdb->prefix . 'abp_photos_new';
		$charset = $wpdb->get_charset_collate();

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$has_customer_col = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM ' . $old . ' LIKE %s', 'customer_email' ) );

		if ( $has_customer_col ) {
			// Already migrated shape; just make sure the key exists.
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$keyed = $wpdb->get_var( $wpdb->prepare( 'SHOW KEYS FROM ' . $old . ' WHERE Key_name = %s', 'customer_email' ) );
			if ( ! $keyed ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->query( "ALTER TABLE {$old} ADD KEY customer_email (customer_email)" );
			}
			return;
		}

		// Old schema: build replacement table and copy via appointment lookup.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "CREATE TABLE {$new} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			customer_email VARCHAR(190) NOT NULL,
			attachment_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			file_url VARCHAR(255) NOT NULL,
			file_name VARCHAR(190) DEFAULT '',
			caption VARCHAR(255) DEFAULT '',
			uploaded_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY customer_email (customer_email)
		) $charset;" );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			"INSERT INTO {$new} (customer_email, attachment_id, file_url, file_name, caption, uploaded_by, created_at)
			 SELECT a.customer_email, ph.attachment_id, ph.file_url, ph.file_name, ph.caption, ph.uploaded_by, ph.created_at
			 FROM {$old} ph
			 INNER JOIN {$p}abp_appointments a ON a.id = ph.appointment_id"
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DROP TABLE {$old}" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "RENAME TABLE {$new} TO {$old}" );
	}

	/**
	 * Migrate notes from appointment-specific to customer-specific.
	 *
	 * Rebuilds the notes table keyed by customer email and copies existing
	 * notes over by looking up each appointment's customer email.
	 */
	private static function upgrade_notes_to_customer() {
		global $wpdb;

		$p       = $wpdb->prefix;
		$old     = $wpdb->prefix . 'abp_notes';
		$new     = $wpdb->prefix . 'abp_notes_new';
		$charset = $wpdb->get_charset_collate();

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( ! $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$has_customer_col = $wpdb->get_var( $wpdb->prepare( 'SHOW COLUMNS FROM ' . $old . ' LIKE %s', 'customer_email' ) );

		if ( $has_customer_col ) {
			// Already migrated shape; just make sure the key exists.
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$keyed = $wpdb->get_var( $wpdb->prepare( 'SHOW KEYS FROM ' . $old . ' WHERE Key_name = %s', 'customer_email' ) );
			if ( ! $keyed ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->query( "ALTER TABLE {$old} ADD KEY customer_email (customer_email)" );
			}
			return;
		}

		// Old schema: build replacement table and copy via appointment lookup.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "CREATE TABLE {$new} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			customer_email VARCHAR(190) NOT NULL,
			author_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			author_label VARCHAR(190) DEFAULT '',
			note TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY customer_email (customer_email)
		) $charset;" );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			"INSERT INTO {$new} (customer_email, author_id, author_label, note, created_at)
			 SELECT a.customer_email, n.author_id, n.author_label, n.note, n.created_at
			 FROM {$old} n
			 INNER JOIN {$p}abp_appointments a ON a.id = n.appointment_id"
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "DROP TABLE {$old}" );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query( "RENAME TABLE {$new} TO {$old}" );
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
			staff_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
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
			payment_status VARCHAR(20) DEFAULT '',
			payment_order_id BIGINT(20) UNSIGNED DEFAULT 0,
			reminder_email_sent DATETIME NULL,
			reminder_sms_sent DATETIME NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY appointment_date (appointment_date),
			KEY status (status),
			KEY customer_email (customer_email)
		) $charset;";

		$sql[] = "CREATE TABLE {$p}abp_notes (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			customer_email VARCHAR(190) NOT NULL,
			author_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			author_label VARCHAR(190) DEFAULT '',
			note TEXT NOT NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY customer_email (customer_email)
		) $charset;";

		$sql[] = "CREATE TABLE {$p}abp_photos (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			customer_email VARCHAR(190) NOT NULL,
			attachment_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			file_url VARCHAR(255) NOT NULL,
			file_name VARCHAR(190) DEFAULT '',
			caption VARCHAR(255) DEFAULT '',
			uploaded_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY customer_email (customer_email)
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
			view_token VARCHAR(64) DEFAULT '',
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email)
		) $charset;";

		$sql[] = "CREATE TABLE {$p}abp_staff (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			name VARCHAR(190) NOT NULL,
			email VARCHAR(190) DEFAULT '',
			phone VARCHAR(64) DEFAULT '',
			role VARCHAR(190) DEFAULT '',
			hours_start VARCHAR(10) DEFAULT '09:00',
			hours_end VARCHAR(10) DEFAULT '17:00',
			work_days VARCHAR(40) DEFAULT '1,2,3,4,5',
			sort_order INT(11) UNSIGNED NOT NULL DEFAULT 0,
			active TINYINT(1) NOT NULL DEFAULT 1,
			created_at DATETIME NOT NULL,
			PRIMARY KEY  (id),
			KEY active (active)
		) $charset;";

		foreach ( $sql as $statement ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query( $statement );
		}
	}
}