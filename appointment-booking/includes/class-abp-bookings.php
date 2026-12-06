<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Core booking data operations.
 */
class ABP_Bookings {

	const STATUSES = array( 'pending', 'confirmed', 'completed', 'cancelled', 'no_show' );

	public static function init() {
		// No global hooks needed; class is used by AJAX + admin layers.
	}

	/* ---------------------------------------------------------------------
	 * Appointments
	 * ------------------------------------------------------------------- */

	public static function create_appointment( $data ) {
		global $wpdb;

		$now = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'abp_appointments',
			array(
				'customer_name'    => sanitize_text_field( $data['customer_name'] ),
				'customer_email'   => sanitize_email( $data['customer_email'] ),
				'customer_phone'   => sanitize_text_field( $data['customer_phone'] ?? '' ),
				'service'          => sanitize_text_field( $data['service'] ?? '' ),
				'appointment_date' => sanitize_text_field( $data['appointment_date'] ),
				'appointment_time' => sanitize_text_field( $data['appointment_time'] ),
				'duration_minutes' => absint( $data['duration_minutes'] ?? 30 ),
				'status'           => 'pending',
				'address_line1'    => sanitize_text_field( $data['address_line1'] ?? '' ),
				'address_line2'    => sanitize_text_field( $data['address_line2'] ?? '' ),
				'city'             => sanitize_text_field( $data['city'] ?? '' ),
				'state'            => sanitize_text_field( $data['state'] ?? '' ),
				'postal_code'      => sanitize_text_field( $data['postal_code'] ?? '' ),
				'country'          => sanitize_text_field( $data['country'] ?? '' ),
				'message'          => sanitize_textarea_field( $data['message'] ?? '' ),
				'created_at'       => $now,
				'updated_at'       => $now,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		$id = (int) $wpdb->insert_id;

		if ( $id ) {
			self::upsert_contact(
				$data['customer_email'],
				$data['customer_name'],
				$data['customer_phone'] ?? '',
				array(
					'address_line1' => $data['address_line1'] ?? '',
					'address_line2' => $data['address_line2'] ?? '',
					'city'          => $data['city'] ?? '',
					'state'         => $data['state'] ?? '',
					'postal_code'   => $data['postal_code'] ?? '',
					'country'       => $data['country'] ?? '',
				)
			);
		}

		return $id;
	}

	public static function get_appointment( $id ) {
		global $wpdb;
		$id = absint( $id );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}abp_appointments WHERE id = %d", $id ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	public static function update_appointment( $id, $fields ) {
		global $wpdb;

		$allowed = array(
			'customer_name', 'customer_email', 'customer_phone', 'service',
			'appointment_date', 'appointment_time', 'duration_minutes', 'status',
			'address_line1', 'address_line2', 'city', 'state', 'postal_code',
			'country', 'message',
		);

		$data   = array();
		$format = array();

		foreach ( $allowed as $field ) {
			if ( ! isset( $fields[ $field ] ) ) {
				continue;
			}

			if ( 'duration_minutes' === $field ) {
				$data[ $field ] = absint( $fields[ $field ] );
				$format[]       = '%d';
			} elseif ( 'status' === $field && in_array( $fields[ $field ], self::STATUSES, true ) ) {
				$data[ $field ] = $fields[ $field ];
				$format[]       = '%s';
			} else {
				$data[ $field ] = sanitize_text_field( wp_unslash( $fields[ $field ] ) );
				$format[]       = '%s';
			}
		}

		if ( empty( $data ) ) {
			return false;
		}

		$data['updated_at'] = current_time( 'mysql' );
		$format[]            = '%s';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return false !== $wpdb->update(
			$wpdb->prefix . 'abp_appointments',
			$data,
			array( 'id' => absint( $id ) ),
			$format,
			array( '%d' )
		);
	}

	public static function delete_appointment( $id ) {
		global $wpdb;

		$id = absint( $id );
		self::delete_notes( $id );
		self::delete_photos( $id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->delete( $wpdb->prefix . 'abp_appointments', array( 'id' => $id ), array( '%d' ) );
	}

	public static function query_appointments( $args = array() ) {
		global $wpdb;

		$defaults = array(
			'search'   => '',
			'status'   => '',
			'date'     => '',
			'page'     => 1,
			'per_page' => 20,
		);
		$args = wp_parse_args( $args, $defaults );

		$where  = array( '1=1' );
		$params = array();

		if ( '' !== $args['search'] ) {
			$like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[]  = '(customer_name LIKE %s OR customer_email LIKE %s OR customer_phone LIKE %s OR service LIKE %s)';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}

		if ( '' !== $args['status'] && in_array( $args['status'], self::STATUSES, true ) ) {
			$where[]  = 'status = %s';
			$params[] = $args['status'];
		}

		if ( '' !== $args['date'] ) {
			$where[]  = 'appointment_date = %s';
			$params[] = $args['date'];
		}

		$where_sql = implode( ' AND ', $where );

		$per_page = max( 1, absint( $args['per_page'] ) );
		$page     = max( 1, absint( $args['page'] ) );
		$offset   = ( $page - 1 ) * $per_page;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		$total = (int) $wpdb->get_var(
			$params
				? $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}abp_appointments WHERE $where_sql", $params ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				: "SELECT COUNT(*) FROM {$wpdb->prefix}abp_appointments"
		);

		$rows = $wpdb->get_results(
			$params
				? $wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}abp_appointments WHERE $where_sql ORDER BY appointment_date DESC, appointment_time DESC LIMIT %d OFFSET %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					array_merge( $params, array( $per_page, $offset ) )
				)
				: "SELECT * FROM {$wpdb->prefix}abp_appointments ORDER BY appointment_date DESC, appointment_time DESC LIMIT $per_page OFFSET $offset"
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery

		return array(
			'items' => $rows ? $rows : array(),
			'total' => $total,
			'pages' => (int) ceil( $total / $per_page ),
		);
	}

	/* ---------------------------------------------------------------------
	 * Notes
	 * ------------------------------------------------------------------- */

	public static function add_note( $appointment_id, $note, $author_id = 0, $author_label = '' ) {
		global $wpdb;

		if ( '' === trim( (string) $note ) ) {
			return 0;
		}

		if ( '' === $author_label ) {
			$user = $author_id ? get_userdata( $author_id ) : false;
			$author_label = $user ? $user->display_name : __( 'System', 'appointment-booking' );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'abp_notes',
			array(
				'appointment_id' => absint( $appointment_id ),
				'author_id'      => absint( $author_id ),
				'author_label'   => sanitize_text_field( $author_label ),
				'note'           => sanitize_textarea_field( $note ),
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	public static function get_notes( $appointment_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}abp_notes WHERE appointment_id = %d ORDER BY created_at ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				absint( $appointment_id )
			)
		);
	}

	public static function delete_note( $note_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->delete( $wpdb->prefix . 'abp_notes', array( 'id' => absint( $note_id ) ), array( '%d' ) );
	}

	private static function delete_notes( $appointment_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( $wpdb->prefix . 'abp_notes', array( 'appointment_id' => absint( $appointment_id ) ), array( '%d' ) );
	}

	/* ---------------------------------------------------------------------
	 * Photos
	 * ------------------------------------------------------------------- */

	public static function add_photo( $appointment_id, $attachment_id, $caption = '' ) {
		global $wpdb;

		$attachment_id = absint( $attachment_id );
		$url           = wp_get_attachment_url( $attachment_id );

		if ( ! $url ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'abp_photos',
			array(
				'appointment_id' => absint( $appointment_id ),
				'attachment_id'  => $attachment_id,
				'file_url'       => esc_url_raw( $url ),
				'file_name'      => basename( get_attached_file( $attachment_id ) ?: '' ),
				'caption'        => sanitize_text_field( $caption ),
				'uploaded_by'    => get_current_user_id(),
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s', '%s', '%d', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	public static function get_photos( $appointment_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}abp_photos WHERE appointment_id = %d ORDER BY created_at ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				absint( $appointment_id )
			)
		);
	}

	public static function delete_photo( $photo_id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$photo = $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}abp_photos WHERE id = %d", absint( $photo_id ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);

		if ( ! $photo ) {
			return false;
		}

		if ( $photo->attachment_id ) {
			wp_delete_attachment( $photo->attachment_id, true );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->delete( $wpdb->prefix . 'abp_photos', array( 'id' => absint( $photo_id ) ), array( '%d' ) );
	}

	private static function delete_photos( $appointment_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( $wpdb->prefix . 'abp_photos', array( 'appointment_id' => absint( $appointment_id ) ), array( '%d' ) );
	}

	/* ---------------------------------------------------------------------
	 * Contacts
	 * ------------------------------------------------------------------- */

	public static function upsert_contact( $email, $name, $phone, $address = array() ) {
		global $wpdb;

		$email = sanitize_email( $email );
		if ( ! $email || ! is_email( $email ) ) {
			return 0;
		}

		$now   = current_time( 'mysql' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$existing = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->prefix}abp_contacts WHERE email = %s", $email ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		$data = array(
			'name'          => sanitize_text_field( $name ),
			'phone'         => sanitize_text_field( $phone ),
			'address_line1' => sanitize_text_field( $address['address_line1'] ?? '' ),
			'address_line2' => sanitize_text_field( $address['address_line2'] ?? '' ),
			'city'          => sanitize_text_field( $address['city'] ?? '' ),
			'state'         => sanitize_text_field( $address['state'] ?? '' ),
			'postal_code'   => sanitize_text_field( $address['postal_code'] ?? '' ),
			'country'       => sanitize_text_field( $address['country'] ?? '' ),
			'updated_at'    => $now,
		);

		$format = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' );

		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $wpdb->prefix . 'abp_contacts', $data, array( 'id' => (int) $existing ), $format, array( '%d' ) );
			return (int) $existing;
		}

		$data['email']      = $email;
		$data['created_at'] = $now;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'abp_contacts',
			$data,
			array_merge( array( '%s' ), $format, array( '%s' ) )
		);

		return (int) $wpdb->insert_id;
	}

	public static function get_contacts( $search = '' ) {
		global $wpdb;

		if ( '' !== $search ) {
			$like = '%' . $wpdb->esc_like( $search ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$wpdb->prefix}abp_contacts WHERE name LIKE %s OR email LIKE %s OR phone LIKE %s ORDER BY name ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$like, $like, $like
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results( "SELECT * FROM {$wpdb->prefix}abp_contacts ORDER BY name ASC" );
	}

	public static function delete_contact( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->delete( $wpdb->prefix . 'abp_contacts', array( 'id' => absint( $id ) ), array( '%d' ) );
	}
}