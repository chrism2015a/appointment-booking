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
	 * Services
	 * ------------------------------------------------------------------- */

	/**
	 * Return configured services as arrays of name + duration_minutes.
	 *
	 * Supports "Name", "Name, 90" and "Name - 90" line formats; falls back
	 * to the default duration option when none is given.
	 */
	public static function get_services() {
		$default = (int) get_option( 'abp_default_duration', 30 );
		$raw     = get_option( 'abp_services', array() );
		$services = array();

		foreach ( (array) $raw as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line ) {
				continue;
			}

			$name      = $line;
			$duration  = $default;

			if ( preg_match( '/^(.*?)[,\-–]\s*(\d+)\s*(?:min(?:ute)?s?)?$/i', $line, $m ) ) {
				$name     = trim( $m[1] );
				$duration = max( 5, min( 480, (int) $m[2] ) );
			}

			if ( '' === $name ) {
				continue;
			}

			$services[] = array(
				'name'             => $name,
				'duration_minutes' => $duration,
			);
		}

		return $services;
	}

	public static function get_service( $name ) {
		foreach ( self::get_services() as $service ) {
			if ( 0 === strcasecmp( $service['name'], (string) $name ) ) {
				return $service;
			}
		}
		return null;
	}

	/* ---------------------------------------------------------------------
	 * Appointments
	 * ------------------------------------------------------------------- */

	public static function is_slot_available( $date, $time, $duration_minutes = 30, $exclude_id = 0 ) {
		if ( self::is_holiday( $date ) || ! self::day_is_open( $date ) ) {
			return false;
		}

		$hours = self::get_business_hours();
		$start = strtotime( $date . ' ' . $time );

		if ( ! $start ) {
			return false;
		}

		$day_start = strtotime( $date . ' ' . $hours['start'] );
		$day_end   = strtotime( $date . ' ' . $hours['end'] );

		if ( $start < $day_start || $start + ( $duration_minutes * MINUTE_IN_SECONDS ) > $day_end ) {
			return false;
		}

		global $wpdb;
		$exclude_id = absint( $exclude_id );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$busy = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT appointment_time, duration_minutes FROM {$wpdb->prefix}abp_appointments WHERE appointment_date = %s AND status IN ('pending','confirmed') AND id != %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$date,
				$exclude_id
			)
		);

		$n_start = $start;
		$n_end   = $start + ( absint( $duration_minutes ) * MINUTE_IN_SECONDS );

		foreach ( $busy as $row ) {
			$b_start = strtotime( $row->appointment_time );
			$b_end   = $b_start + ( absint( $row->duration_minutes ) * MINUTE_IN_SECONDS );

			if ( $n_start < $b_end && $n_end > $b_start ) {
				return false;
			}
		}

		return true;
	}

	public static function create_appointment( $data, $status = 'pending' ) {
		global $wpdb;

		if ( ! in_array( $status, self::STATUSES, true ) ) {
			$status = 'pending';
		}

		$now = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'abp_appointments',
			array(
				'customer_name'    => sanitize_text_field( $data['customer_name'] ),
				'customer_email'   => sanitize_email( $data['customer_email'] ),
				'customer_phone'   => sanitize_text_field( $data['customer_phone'] ?? '' ),
				'service'          => sanitize_text_field( $data['service'] ?? '' ),
				'staff_id'         => absint( $data['staff_id'] ?? 0 ),
				'appointment_date' => sanitize_text_field( $data['appointment_date'] ),
				'appointment_time' => sanitize_text_field( $data['appointment_time'] ),
				'duration_minutes' => absint( $data['duration_minutes'] ?? 30 ),
				'status'           => $status,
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
			'country', 'message', 'payment_status', 'payment_order_id', 'staff_id',
		);

		$data   = array();
		$format = array();

		foreach ( $allowed as $field ) {
			if ( ! isset( $fields[ $field ] ) ) {
				continue;
			}

			if ( in_array( $field, array( 'duration_minutes', 'staff_id' ), true ) ) {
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

		// If date/time/status changed, re-check conflicts against other appointments.
		$schedule_changed = isset( $data['appointment_date'] ) || isset( $data['appointment_time'] ) || isset( $data['duration_minutes'] );
		$becomes_active   = ( isset( $data['status'] ) && in_array( $data['status'], array( 'pending', 'confirmed' ), true ) );

		if ( $schedule_changed || $becomes_active ) {
			$current = self::get_appointment( $id );
			if ( $current ) {
				$new_date     = $data['appointment_date'] ?? $current->appointment_date;
				$new_time     = $data['appointment_time'] ?? $current->appointment_time;
				$new_duration = $data['duration_minutes'] ?? $current->duration_minutes;
				$new_status   = $data['status'] ?? $current->status;

				if ( in_array( $new_status, array( 'pending', 'confirmed' ), true )
					&& ! self::is_slot_available( $new_date, $new_time, $new_duration, $id ) ) {
					return new WP_Error( 'abp_slot_conflict', __( 'That time slot conflicts with another appointment.', 'appointment-booking' ) );
				}
			}
		}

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
	 * Availability
	 * ------------------------------------------------------------------- */

	public static function get_business_hours() {
		$defaults = array(
			'start'       => '09:00',
			'end'         => '17:00',
			'days'        => array( 1, 2, 3, 4, 5 ),
			'slot_minutes' => 30,
		);

		$saved = get_option( 'abp_business_hours', array() );
		$hours = wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );

		$hours['days']         = array_map( 'intval', (array) $hours['days'] );
		$hours['slot_minutes'] = max( 5, min( 240, absint( $hours['slot_minutes'] ) ) );

		return $hours;
	}

	public static function day_is_open( $date_string ) {
		$hours = self::get_business_hours();
		$dow   = (int) mysql2date( 'w', $date_string . ' 12:00:00' );
		return in_array( $dow, $hours['days'], true );
	}

	public static function get_booked_slots( $date_string ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT appointment_time, duration_minutes FROM {$wpdb->prefix}abp_appointments WHERE appointment_date = %s AND status IN ('pending','confirmed')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$date_string
			)
		);

		$busy = array();
		foreach ( $rows as $row ) {
			$start = strtotime( $row->appointment_time );
			if ( ! $start ) {
				continue;
			}
			$end = $start + ( absint( $row->duration_minutes ) * MINUTE_IN_SECONDS );
			for ( $t = $start; $t < $end; $t += MINUTE_IN_SECONDS ) {
				$busy[ gmdate( 'H:i', $t ) ] = true;
			}
		}

		return $busy;
	}

	public static function get_available_slots( $date_string, $duration_minutes = 0 ) {
		if ( ! self::day_is_open( $date_string ) ) {
			return array();
		}

		$duration_minutes = absint( $duration_minutes );
		$hours            = self::get_business_hours();

		$start = strtotime( $date_string . ' ' . $hours['start'] );
		$end   = strtotime( $date_string . ' ' . $hours['end'] );

		if ( ! $start || ! $end || $end <= $start ) {
			return array();
		}

		$busy      = self::get_booked_slots( $date_string );
		$slot_step = $hours['slot_minutes'] * MINUTE_IN_SECONDS;
		$need      = $duration_minutes * MINUTE_IN_SECONDS;
		$now       = current_time( 'timestamp' );
		$is_today  = ( $date_string === current_time( 'Y-m-d' ) );
		$slots     = array();

		for ( $t = $start; $t < $end; $t += $slot_step ) {
			$time = gmdate( 'H:i', $t );

			if ( isset( $busy[ $time ] ) ) {
				continue;
			}
			if ( $is_today && $t <= $now ) {
				continue;
			}
			// The whole service duration must fit before closing.
			if ( $t + $need > $end ) {
				continue;
			}
			// And every minute of it must be free.
			if ( $need > 0 ) {
				$conflict = false;
				for ( $c = $t; $c < $t + $need; $c += MINUTE_IN_SECONDS ) {
					if ( isset( $busy[ gmdate( 'H:i', $c ) ] ) ) {
						$conflict = true;
						break;
					}
				}
				if ( $conflict ) {
					continue;
				}
			}

			$slots[] = $time;
		}

		return $slots;
	}

	public static function get_month_availability( $year, $month, $duration_minutes = 0, $staff_id = 0 ) {
		$year  = max( 1970, absint( $year ) );
		$month = max( 1, min( 12, absint( $month ) ) );

		$days_in_month = (int) gmdate( 't', mktime( 12, 0, 0, $month, 1, $year ) );
		$availability  = array();
		$today         = current_time( 'Y-m-d' );

		for ( $day = 1; $day <= $days_in_month; $day++ ) {
			$date = sprintf( '%04d-%02d-%02d', $year, $month, $day );
			if ( $date < $today || ! self::day_is_open_for( $date, $staff_id ) ) {
				$availability[ $date ] = 0;
				continue;
			}
			$availability[ $date ] = count( self::get_available_slots_for( $date, $duration_minutes, $staff_id ) );
		}

		return $availability;
	}

	/* ---------------------------------------------------------------------
	 * Customer notes (attached to a customer, not a single appointment)
	 * ------------------------------------------------------------------- */

	public static function add_note( $customer_email, $note, $author_id = 0, $author_label = '' ) {
		global $wpdb;

		$customer_email = sanitize_email( $customer_email );

		if ( '' === trim( (string) $note ) || ! $customer_email ) {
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
				'customer_email' => $customer_email,
				'author_id'      => absint( $author_id ),
				'author_label'   => sanitize_text_field( $author_label ),
				'note'           => sanitize_textarea_field( $note ),
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	public static function get_notes( $customer_email ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}abp_notes WHERE customer_email = %s ORDER BY created_at ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				sanitize_email( $customer_email )
			)
		);
	}

	public static function update_note( $note_id, $note ) {
		global $wpdb;

		$note = sanitize_textarea_field( (string) $note );
		if ( '' === trim( $note ) ) {
			return false;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->update(
			$wpdb->prefix . 'abp_notes',
			array( 'note' => $note ),
			array( 'id' => absint( $note_id ) ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function get_note( $note_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}abp_notes WHERE id = %d", absint( $note_id ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	public static function delete_note( $note_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->delete( $wpdb->prefix . 'abp_notes', array( 'id' => absint( $note_id ) ), array( '%d' ) );
	}

	public static function delete_notes_for_customer( $customer_email ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->delete(
			$wpdb->prefix . 'abp_notes',
			array( 'customer_email' => sanitize_email( $customer_email ) ),
			array( '%s' )
		);
	}

	/* ---------------------------------------------------------------------
	 * Photos
	 * ------------------------------------------------------------------- */

	public static function add_photo( $customer_email, $attachment_id, $caption = '' ) {
		global $wpdb;

		$attachment_id = absint( $attachment_id );
		$customer_email = sanitize_email( $customer_email );
		$url           = wp_get_attachment_url( $attachment_id );

		if ( ! $url || ! $customer_email ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$wpdb->prefix . 'abp_photos',
			array(
				'customer_email' => $customer_email,
				'attachment_id'  => $attachment_id,
				'file_url'       => esc_url_raw( $url ),
				'file_name'      => basename( get_attached_file( $attachment_id ) ?: '' ),
				'caption'        => sanitize_text_field( $caption ),
				'uploaded_by'    => get_current_user_id(),
				'created_at'     => current_time( 'mysql' ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%d', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	public static function get_photos( $customer_email ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}abp_photos WHERE customer_email = %s ORDER BY created_at ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				sanitize_email( $customer_email )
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

	public static function delete_photos_for_customer( $customer_email ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->delete(
			$wpdb->prefix . 'abp_photos',
			array( 'customer_email' => sanitize_email( $customer_email ) ),
			array( '%s' )
		);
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

	public static function get_contact_by_email( $email ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}abp_contacts WHERE email = %s", sanitize_email( $email ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	public static function get_contact_by_token( $token ) {
		global $wpdb;

		$token = preg_replace( '/[^a-f0-9]/', '', (string) $token );
		if ( strlen( $token ) !== 32 ) {
			return null;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}abp_contacts WHERE view_token = %s", $token ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	public static function ensure_view_token( $email ) {
		$contact = self::get_contact_by_email( $email );
		if ( ! $contact ) {
			return '';
		}
		if ( ! empty( $contact->view_token ) ) {
			return $contact->view_token;
		}

		global $wpdb;

		// Deterministic per-contact key; concurrent requests converge on the same value.
		$token = substr( wp_hash( 'abp-contact:' . $contact->email . ':' . $contact->id ), 0, 32 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			$wpdb->prefix . 'abp_contacts',
			array( 'view_token' => $token ),
			array( 'id' => (int) $contact->id ),
			array( '%s' ),
			array( '%d' )
		);

		return $token;
	}

	public static function get_appointments_for_email( $email ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}abp_appointments WHERE customer_email = %s ORDER BY appointment_date DESC, appointment_time DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				sanitize_email( $email )
			)
		);
	}

	/**
	 * Appointments starting within the given window that have no reminder sent
	 * on the given channel, and are still relevant (not completed/cancelled).
	 */
	public static function get_due_reminders( $channel, $window_start, $window_end ) {
		global $wpdb;

		$col = 'sms' === $channel ? 'reminder_sms_sent' : 'reminder_email_sent';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}abp_appointments
				 WHERE status = 'confirmed'
				 AND {$col} IS NULL
				 AND CONCAT(appointment_date, ' ', appointment_time) >= %s
				 AND CONCAT(appointment_date, ' ', appointment_time) <= %s
				 ORDER BY appointment_date ASC, appointment_time ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$window_start,
				$window_end
			)
		);
	}

	public static function mark_reminder_sent( $appointment_id, $channel ) {
		global $wpdb;

		$col = 'sms' === $channel ? 'reminder_sms_sent' : 'reminder_email_sent';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->update(
			$wpdb->prefix . 'abp_appointments',
			array( $col => current_time( 'mysql' ) ),
			array( 'id' => absint( $appointment_id ) ),
			array( '%s' ),
			array( '%d' )
		);
	}

	public static function status_label( $status ) {
		$labels = array(
			'pending'   => __( 'Pending', 'appointment-booking' ),
			'confirmed' => __( 'Confirmed', 'appointment-booking' ),
			'completed' => __( 'Completed', 'appointment-booking' ),
			'cancelled' => __( 'Cancelled', 'appointment-booking' ),
			'no_show'   => __( 'No-show', 'appointment-booking' ),
		);
		return $labels[ $status ] ?? $status;
	}

	public static function get_contact( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $wpdb->get_row(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}abp_contacts WHERE id = %d", absint( $id ) ) // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	public static function delete_contact( $id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->delete( $wpdb->prefix . 'abp_contacts', array( 'id' => absint( $id ) ), array( '%d' ) );
	}

	/* ---------------------------------------------------------------------
	 * Staff & holidays (v1.9.0)
	 * ------------------------------------------------------------------- */

	public static function get_staff( $active_only = true ) {
		global $wpdb;

		$table = $wpdb->prefix . 'abp_staff';
		$where = $active_only ? 'WHERE active = 1' : '';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results( "SELECT * FROM {$table} {$where} ORDER BY sort_order ASC, name ASC" );

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Booking modes the plugin can serve.
	 *
	 * - appointments: services delivered by staff (salons, clinics, barbers…)
	 * - rooms: hotel rooms, B&B guest rooms
	 * - meeting: meeting rooms and conference spaces
	 * - equipment: equipment hire
	 */
	public const MODES = array( 'appointments', 'rooms', 'meeting', 'equipment' );

	/**
	 * Current booking mode.
	 */
	public static function get_mode() {
		$mode = get_option( 'abp_mode', 'appointments' );
		return in_array( $mode, self::MODES, true ) ? $mode : 'appointments';
	}

	/**
	 * Human label for the bookable entity in the current mode
	 * (e.g. "Room", "Meeting room", "Item").
	 */
	public static function entity_label() {
		switch ( self::get_mode() ) {
			case 'rooms':
				return __( 'Room', 'appointment-booking' );
			case 'meeting':
				return __( 'Meeting room', 'appointment-booking' );
			case 'equipment':
				return __( 'Item', 'appointment-booking' );
			default:
				return __( 'Service', 'appointment-booking' );
		}
	}

	/**
	 * Plural label for the bookable entity list heading.
	 */
	public static function entity_label_plural() {
		switch ( self::get_mode() ) {
			case 'rooms':
				return __( 'Rooms', 'appointment-booking' );
			case 'meeting':
				return __( 'Meeting rooms', 'appointment-booking' );
			case 'equipment':
				return __( 'Items', 'appointment-booking' );
			default:
				return __( 'Services', 'appointment-booking' );
		}
	}

	/**
	 * Label for the booking itself in emails/messages
	 * (e.g. "Appointment", "Room booking", "Hire request").
	 */
	public static function entity_request_label() {
		switch ( self::get_mode() ) {
			case 'rooms':
				return __( 'Room booking', 'appointment-booking' );
			case 'meeting':
				return __( 'Meeting room booking', 'appointment-booking' );
			case 'equipment':
				return __( 'Hire request', 'appointment-booking' );
			default:
				return __( 'Appointment', 'appointment-booking' );
		}
	}

	/**
	 * Example list for the settings textarea placeholder.
	 */
	public static function services_placeholder() {
		switch ( self::get_mode() ) {
			case 'rooms':
				return __( "One room per line with its booking length, e.g.\nDouble Room, 1440\nTwin Room, 1440\nSuite - 1440", 'appointment-booking' );
			case 'meeting':
				return __( "One room per line with its booking length, e.g.\nBoardroom, 60\nSmall Meeting Room, 30\nTraining Room - 120", 'appointment-booking' );
			case 'equipment':
				return __( "One item per line with its hire length, e.g.\nProjector, 60\nPA System, 240\nDrill - 60", 'appointment-booking' );
			default:
				return __( "One service per line with its duration, e.g.\nHaircut, 30\nFull Head Colour, 90\nBeard Trim - 15", 'appointment-booking' );
		}
	}

	/**
	 * Description under the services textarea.
	 */
	public static function services_description() {
		$label = self::entity_label();
		return sprintf(
			/* translators: %s: entity label (Service, Room, Meeting room, Item) */
			__( 'Format: "%1$s name, minutes" (e.g. "%1$s, 30"). Lines without a duration use the default duration above. These are offered as the first step of the booking form.', 'appointment-booking' ),
			$label
		);
	}

	/**
	 * Question shown above the entity selection cards on the front end.
	 */
	public static function entity_question() {
		switch ( self::get_mode() ) {
			case 'rooms':
				return __( 'Which room would you like to book?', 'appointment-booking' );
			case 'meeting':
				return __( 'Which meeting room would you like to book?', 'appointment-booking' );
			case 'equipment':
				return __( 'What would you like to hire?', 'appointment-booking' );
			default:
				return __( 'What would you like to book?', 'appointment-booking' );
		}
	}

	/**
	 * Deterministic accent colour for a staff member (for calendar chips).
	 */
	public static function staff_color( $staff_id ) {
		$palette = array( '#2271b1', '#d63638', '#00a32a', '#986b44', '#8224e3', '#b32d2e', '#0073aa', '#dba617' );
		return $palette[ absint( $staff_id ) % count( $palette ) ];
	}

	public static function get_staff_member( $id ) {
		global $wpdb;

		$table = $wpdb->prefix . 'abp_staff';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", absint( $id ) ) );

		return $row ? $row : null;
	}

	public static function save_staff_member( $fields ) {
		global $wpdb;

		$table = $wpdb->prefix . 'abp_staff';
		$data  = array(
			'name'         => sanitize_text_field( $fields['name'] ?? '' ),
			'email'        => sanitize_email( $fields['email'] ?? '' ),
			'phone'        => sanitize_text_field( $fields['phone'] ?? '' ),
			'role'         => sanitize_text_field( $fields['role'] ?? '' ),
			'hours_start'  => preg_match( '/^\d{2}:\d{2}$/', $fields['hours_start'] ?? '' ) ? $fields['hours_start'] : '09:00',
			'hours_end'    => preg_match( '/^\d{2}:\d{2}$/', $fields['hours_end'] ?? '' ) ? $fields['hours_end'] : '17:00',
			'work_days'    => implode( ',', array_map( 'intval', (array) ( $fields['work_days'] ?? array() ) ) ),
			'active'       => empty( $fields['active'] ) ? 0 : 1,
		);

		if ( $data['name'] === '' ) {
			return 0;
		}

		if ( ! empty( $fields['id'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $table, $data, array( 'id' => absint( $fields['id'] ) ) );
			return absint( $fields['id'] );
		}

		$data['created_at'] = current_time( 'mysql' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert( $table, $data );

		return (int) $wpdb->insert_id;
	}

	public static function delete_staff_member( $id ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->delete( $wpdb->prefix . 'abp_staff', array( 'id' => absint( $id ) ) );
	}

	public static function staff_work_days( $member ) {
		$raw = trim( (string) ( $member->work_days ?? '' ) );
		if ( '' === $raw ) {
			return array();
		}

		return array_values( array_filter( array_map( 'intval', explode( ',', $raw ) ), function ( $d ) { return $d >= 0 && $d <= 6; } ) );
	}

	/* ----- Holidays ----- */

	public static function get_holidays() {
		$h = get_option( 'abp_holidays', array() );
		return is_array( $h ) ? $h : array();
	}

	public static function is_holiday( $date_string ) {
		foreach ( self::get_holidays() as $holiday ) {
			$start = $holiday['start'] ?? '';
			$end   = $holiday['end'] ?? $start;
			if ( '' === $start ) {
				continue;
			}
			if ( $date_string >= $start && $date_string <= $end ) {
				return true;
			}
		}
		return false;
	}

	public static function add_holiday( $label, $start, $end = '' ) {
		$start = sanitize_text_field( $start );
		$end   = $end ? sanitize_text_field( $end ) : $start;
		$label = sanitize_text_field( $label );

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $end ) ) {
			return false;
		}

		$holidays = self::get_holidays();
		$holidays[] = array(
			'label' => $label,
			'start' => $start,
			'end'   => $end,
		);

		update_option( 'abp_holidays', $holidays );
		return true;
	}

	public static function remove_holiday( $index ) {
		$holidays = self::get_holidays();
		$index    = absint( $index );
		if ( ! isset( $holidays[ $index ] ) ) {
			return false;
		}
		array_splice( $holidays, $index, 1 );
		update_option( 'abp_holidays', array_values( $holidays ) );
		return true;
	}

	/* ----- Availability with staff + holidays ----- */

	/**
	 * Working hours for a given staff member (falls back to business hours).
	 */
	public static function get_hours_for( $staff_id = 0 ) {
		$member = $staff_id ? self::get_staff_member( $staff_id ) : null;

		$hours = self::get_business_hours();

		if ( $member ) {
			$hours['start'] = $member->hours_start;
			$hours['end']   = $member->hours_end;
			$hours['days']  = self::staff_work_days( $member );
		}

		return $hours;
	}

	public static function day_is_open_for( $date_string, $staff_id = 0 ) {
		if ( self::is_holiday( $date_string ) ) {
			return false;
		}

		$hours = self::get_hours_for( $staff_id );
		$dow   = (int) mysql2date( 'w', $date_string . ' 12:00:00' );

		return in_array( $dow, (array) $hours['days'], true );
	}

	public static function get_available_slots_for( $date_string, $duration_minutes = 0, $staff_id = 0 ) {
		if ( ! self::day_is_open_for( $date_string, $staff_id ) ) {
			return array();
		}

		$duration_minutes = absint( $duration_minutes );
		$hours            = self::get_hours_for( $staff_id );

		$start = strtotime( $date_string . ' ' . $hours['start'] );
		$end   = strtotime( $date_string . ' ' . $hours['end'] );

		if ( ! $start || ! $end || $end <= $start ) {
			return array();
		}

		global $wpdb;
		$table = $wpdb->prefix . 'abp_appointments';

		// Busy minutes for the specific staff member (or company-wide when 0).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT appointment_time, duration_minutes FROM {$table} WHERE appointment_date = %s AND staff_id = %d AND status IN ('pending','confirmed')", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$date_string,
				absint( $staff_id )
			)
		);

		$busy = array();
		foreach ( (array) $rows as $row ) {
			$start_t = strtotime( $row->appointment_time );
			if ( ! $start_t ) {
				continue;
			}
			$end_t = $start_t + ( absint( $row->duration_minutes ) * MINUTE_IN_SECONDS );
			for ( $t = $start_t; $t < $end_t; $t += MINUTE_IN_SECONDS ) {
				$busy[ gmdate( 'H:i', $t ) ] = true;
			}
		}

		$slot_step = $hours['slot_minutes'] * MINUTE_IN_SECONDS;
		$need      = $duration_minutes * MINUTE_IN_SECONDS;
		$now       = current_time( 'timestamp' );
		$is_today  = ( $date_string === current_time( 'Y-m-d' ) );
		$slots     = array();

		for ( $t = $start; $t < $end; $t += $slot_step ) {
			$time = gmdate( 'H:i', $t );

			if ( isset( $busy[ $time ] ) ) {
				continue;
			}
			if ( $is_today && $t <= $now ) {
				continue;
			}
			if ( $t + $need > $end ) {
				continue;
			}
			if ( $need > 0 ) {
				$conflict = false;
				for ( $c = $t; $c < $t + $need; $c += MINUTE_IN_SECONDS ) {
					if ( isset( $busy[ gmdate( 'H:i', $c ) ] ) ) {
						$conflict = true;
						break;
					}
				}
				if ( $conflict ) {
					continue;
				}
			}

			$slots[] = $time;
		}

		return $slots;
	}

	/**
	 * Next N open days for the front-end calendar (business hours, staff-aware).
	 */
	public static function get_open_days( $staff_id = 0, $limit = 14 ) {
		$days  = array();
		$ts    = strtotime( current_time( 'Y-m-d' ) );
		$guard = 0;

		while ( count( $days ) < absint( $limit ) && $guard < 60 ) {
			$guard++;
			$date = gmdate( 'Y-m-d', $ts );
			if ( self::day_is_open_for( $date, $staff_id ) ) {
				$days[] = $date;
			}
			$ts = strtotime( '+1 day', $ts );
		}

		return $days;
	}
}
