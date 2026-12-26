<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin panel: menu pages for appointments, contacts, and settings.
 */
class ABP_Admin {

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_abp_create_appointment', array( __CLASS__, 'handle_create_appointment' ) );
		add_action( 'admin_post_abp_save_appointment', array( __CLASS__, 'handle_save_appointment' ) );
		add_action( 'admin_post_abp_delete_appointment', array( __CLASS__, 'handle_delete_appointment' ) );
		add_action( 'admin_post_abp_add_note', array( __CLASS__, 'handle_add_note' ) );
		add_action( 'admin_post_abp_update_note', array( __CLASS__, 'handle_update_note' ) );
		add_action( 'admin_post_abp_delete_note', array( __CLASS__, 'handle_delete_note' ) );
		add_action( 'admin_post_abp_upload_photo', array( __CLASS__, 'handle_upload_photo' ) );
		add_action( 'admin_post_abp_delete_photo', array( __CLASS__, 'handle_delete_photo' ) );
		add_action( 'admin_post_abp_delete_contact', array( __CLASS__, 'handle_delete_contact' ) );
		add_action( 'admin_post_abp_save_settings', array( __CLASS__, 'handle_save_settings' ) );
		add_action( 'admin_post_abp_license_activate', array( __CLASS__, 'handle_license_activate' ) );
		add_action( 'admin_post_abp_license_deactivate', array( __CLASS__, 'handle_license_deactivate' ) );
		add_action( 'admin_post_abp_license_recheck', array( __CLASS__, 'handle_license_recheck' ) );
		add_action( 'admin_post_abp_save_staff', array( __CLASS__, 'handle_save_staff' ) );
		add_action( 'admin_post_abp_delete_staff', array( __CLASS__, 'handle_delete_staff' ) );
		add_action( 'admin_post_abp_add_holiday', array( __CLASS__, 'handle_add_holiday' ) );
		add_action( 'admin_post_abp_delete_holiday', array( __CLASS__, 'handle_delete_holiday' ) );
		add_filter( 'plugin_action_links_appointment-booking/appointment-booking.php', array( __CLASS__, 'action_links' ) );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar_count' ), 90 );
	}

	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=abp-appointments' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Appointments', 'appointment-booking' ) . '</a>' );
		return $links;
	}

	public static function pending_count() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}abp_appointments WHERE status = 'pending'" // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		);
	}

	public static function admin_bar_count( $wp_admin_bar ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$count = self::pending_count();
		$wp_admin_bar->add_node(
			array(
				'id'    => 'abp-appointments',
				'title' => sprintf(
					/* translators: %d: number of pending appointments */
					__( 'Appointments%s', 'appointment-booking' ),
					$count ? ' <span class="abp-count">' . $count . '</span>' : ''
				),
				'href'  => admin_url( 'admin.php?page=abp-appointments' ),
			)
		);
	}

	public static function register_menu() {
		add_menu_page(
			__( 'Appointments', 'appointment-booking' ),
			__( 'Appointments', 'appointment-booking' ),
			'manage_options',
			'abp-appointments',
			array( __CLASS__, 'render_appointments_page' ),
			'dashicons-calendar-alt',
			26
		);
		add_submenu_page(
			'abp-appointments',
			__( 'All Appointments', 'appointment-booking' ),
			__( 'All Appointments', 'appointment-booking' ),
			'manage_options',
			'abp-appointments',
			array( __CLASS__, 'render_appointments_page' )
		);
		add_submenu_page(
			'abp-appointments',
			__( 'Add Appointment', 'appointment-booking' ),
			__( 'Add New', 'appointment-booking' ),
			'manage_options',
			'abp-appointment-new',
			array( __CLASS__, 'render_new_page' )
		);
		add_submenu_page(
			'abp-appointments',
			__( 'Appointment Detail', 'appointment-booking' ),
			__( 'Appointment Detail', 'appointment-booking' ),
			'manage_options',
			'abp-appointment',
			array( __CLASS__, 'render_detail_page' )
		);
		add_submenu_page(
			'abp-appointments',
			__( 'Calendar', 'appointment-booking' ),
			__( 'Calendar', 'appointment-booking' ),
			'manage_options',
			'abp-calendar',
			array( __CLASS__, 'render_calendar_page' )
		);
		add_submenu_page(
			'abp-appointments',
			__( 'Staff', 'appointment-booking' ),
			__( 'Staff', 'appointment-booking' ),
			'manage_options',
			'abp-staff',
			array( __CLASS__, 'render_staff_page' )
		);
		add_submenu_page(
			'abp-appointments',
			__( 'Contacts', 'appointment-booking' ),
			__( 'Contacts', 'appointment-booking' ),
			'manage_options',
			'abp-contacts',
			array( __CLASS__, 'render_contacts_page' )
		);
		add_submenu_page(
			'abp-appointments',
			__( 'Booking Settings', 'appointment-booking' ),
			__( 'Settings', 'appointment-booking' ),
			'manage_options',
			'abp-settings',
			array( __CLASS__, 'render_settings_page' )
		);
	}

	public static function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'abp-' ) ) {
			return;
		}
		wp_enqueue_style( 'abp-admin', ABP_PLUGIN_URL . 'assets/css/admin.css', array(), ABP_VERSION );
		wp_enqueue_media();
		wp_enqueue_script( 'abp-admin', ABP_PLUGIN_URL . 'assets/js/admin.js', array( 'jquery' ), ABP_VERSION, true );
		wp_localize_script(
			'abp-admin',
			'abpAdmin',
			array(
				'ajaxUrl'    => admin_url( 'admin-ajax.php' ),
				'i18n'       => array(
					'mediaTitle'   => __( 'Select or upload customer photo', 'appointment-booking' ),
					'button'       => __( 'Use this photo', 'appointment-booking' ),
					'loadingSlots' => __( 'Loading…', 'appointment-booking' ),
					'noSlots'      => __( 'No available times', 'appointment-booking' ),
					'error'        => __( 'Error loading times', 'appointment-booking' ),
				),
			)
		);
	}

	private static function assert_admin() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'appointment-booking' ) );
		}
	}

	private static function redirect_back( $page, $id = 0, $msg = '', $err = '', $key = 'msg' ) {
		$url = admin_url( 'admin.php?page=' . $page );
		if ( $id ) {
			$url .= '&id=' . absint( $id );
		}
		if ( $msg ) {
			$url .= '&' . ( 'err' === $key ? 'err' : 'msg' ) . '=' . rawurlencode( $msg );
		}
		if ( $err ) {
			$url .= '&err=' . rawurlencode( $err );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Appointments list                                                    */
	/* ------------------------------------------------------------------ */

	public static function render_appointments_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'appointment-booking' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$status = isset( $_GET['status'] ) ? sanitize_key( $_GET['status'] ) : '';
		$date   = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
		$paged  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$msg    = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : '';
		// phpcs:enable

		$result = ABP_Bookings::query_appointments(
			array(
				'search' => $search,
				'status' => $status,
				'date'   => $date,
				'page'   => $paged,
			)
		);

		$base_url = admin_url( 'admin.php?page=abp-appointments' );
		include ABP_PLUGIN_DIR . 'admin/views/appointments-list.php';
	}

	/* ------------------------------------------------------------------ */
	/* Appointment detail                                                   */
	/* ------------------------------------------------------------------ */

	public static function render_detail_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'appointment-booking' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$msg = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : '';
		$err = isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : '';
		// phpcs:enable

		$appointment = $id ? ABP_Bookings::get_appointment( $id ) : null;

		if ( ! $appointment ) {
			echo '<div class="wrap"><h1>' . esc_html__( 'Appointment', 'appointment-booking' ) . '</h1>';
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Appointment not found.', 'appointment-booking' ) . '</p></div></div>';
			return;
		}

		$notes    = ABP_Bookings::get_notes( $appointment->customer_email );
		$photos   = ABP_Bookings::get_photos( $appointment->customer_email );
		$statuses = ABP_Bookings::STATUSES;
		$staff    = ABP_Bookings::get_staff( false );

		include ABP_PLUGIN_DIR . 'admin/views/appointment-detail.php';
	}

	/* ------------------------------------------------------------------ */
	/* New appointment (manual, e.g. phone bookings)                        */
	/* ------------------------------------------------------------------ */

	public static function render_new_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'appointment-booking' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$err = isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : '';

		$old = array();
		$staff = ABP_Bookings::get_staff( true );
		foreach ( array(
			'customer_name', 'customer_email', 'customer_phone', 'service', 'staff_id',
			'appointment_date', 'appointment_time', 'duration_minutes', 'status',
			'address_line1', 'address_line2', 'city', 'state', 'postal_code',
			'country', 'message',
		) as $field ) {
			if ( isset( $_GET[ $field ] ) ) {
				$old[ $field ] = sanitize_text_field( wp_unslash( $_GET[ $field ] ) );
			}
		}
		// phpcs:enable

		$services         = get_option( 'abp_services', array() );
		$default_duration = (int) get_option( 'abp_default_duration', 30 );
		$business_hours   = ABP_Bookings::get_business_hours();

		include ABP_PLUGIN_DIR . 'admin/views/appointment-new.php';
	}

	public static function handle_create_appointment() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_create_appointment' );

		if ( ! ABP_License::is_licensed() ) {
			wp_die( esc_html( ABP_License::gate_message() ), '', array( 'response' => 403 ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$fields = array(
			'customer_name'    => sanitize_text_field( wp_unslash( $_POST['customer_name'] ?? '' ) ),
			'customer_email'   => sanitize_email( wp_unslash( $_POST['customer_email'] ?? '' ) ),
			'customer_phone'   => sanitize_text_field( wp_unslash( $_POST['customer_phone'] ?? '' ) ),
			'service'          => sanitize_text_field( wp_unslash( $_POST['service'] ?? '' ) ),
			'staff_id'         => absint( $_POST['staff_id'] ?? 0 ),
			'appointment_date' => sanitize_text_field( wp_unslash( $_POST['appointment_date'] ?? '' ) ),
			'appointment_time' => sanitize_text_field( wp_unslash( $_POST['appointment_time'] ?? '' ) ),
			'duration_minutes' => absint( $_POST['duration_minutes'] ?? 30 ),
			'status'           => sanitize_key( $_POST['status'] ?? 'confirmed' ),
			'address_line1'    => sanitize_text_field( wp_unslash( $_POST['address_line1'] ?? '' ) ),
			'address_line2'    => sanitize_text_field( wp_unslash( $_POST['address_line2'] ?? '' ) ),
			'city'             => sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) ),
			'state'            => sanitize_text_field( wp_unslash( $_POST['state'] ?? '' ) ),
			'postal_code'      => sanitize_text_field( wp_unslash( $_POST['postal_code'] ?? '' ) ),
			'country'          => sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) ),
			'message'          => sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ),
		);
		// phpcs:enable

		$back_url = add_query_arg( array_filter( $fields ), admin_url( 'admin.php?page=abp-appointment-new' ) );

		if ( '' === $fields['customer_name'] || ! is_email( $fields['customer_email'] ) ) {
			wp_safe_redirect( add_query_arg( 'err', rawurlencode( __( 'Name and a valid email are required.', 'appointment-booking' ) ), $back_url ) );
			exit;
		}

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $fields['appointment_date'] ) || ! preg_match( '/^\d{2}:\d{2}$/', $fields['appointment_time'] ) ) {
			wp_safe_redirect( add_query_arg( 'err', rawurlencode( __( 'A valid date and time are required.', 'appointment-booking' ) ), $back_url ) );
			exit;
		}

		if ( ! in_array( $fields['status'], ABP_Bookings::STATUSES, true ) ) {
			$fields['status'] = 'confirmed';
		}

		if ( in_array( $fields['status'], array( 'pending', 'confirmed' ), true )
			&& ! ABP_Bookings::is_slot_available( $fields['appointment_date'], $fields['appointment_time'], $fields['duration_minutes'] ) ) {
			wp_safe_redirect(
				add_query_arg( 'err', rawurlencode( __( 'That time slot is unavailable (outside opening hours or already booked). Please choose another time.', 'appointment-booking' ) ), $back_url )
			);
			exit;
		}

		$id = ABP_Bookings::create_appointment( $fields, $fields['status'] );

		if ( ! $id ) {
			wp_safe_redirect( add_query_arg( 'err', rawurlencode( __( 'Could not save the appointment. Please try again.', 'appointment-booking' ) ), $back_url ) );
			exit;
		}

		$from_calendar = isset( $_POST['from_calendar'] ) && '1' === $_POST['from_calendar'];
		if ( $from_calendar ) {
			$args = array( 'page' => 'abp-calendar', 'msg' => __( 'Appointment added.', 'appointment-booking' ) );
			if ( ! empty( $_POST['appointment_date'] ) ) {
				$ts = strtotime( $_POST['appointment_date'] );
				if ( $ts ) {
					$args['month'] = (int) gmdate( 'n', $ts );
					$args['year']  = (int) gmdate( 'Y', $ts );
				}
			}
			wp_safe_redirect( add_query_arg( $args, admin_url( 'admin.php' ) ) );
			exit;
		}

		self::redirect_back( 'abp-appointment', $id, __( 'Appointment added.', 'appointment-booking' ) );
	}

	public static function handle_save_appointment() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_appointment' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;

		$result = ABP_Bookings::update_appointment(
			$id,
			array(
				'customer_name'    => sanitize_text_field( wp_unslash( $_POST['customer_name'] ?? '' ) ),
				'customer_email'   => sanitize_email( wp_unslash( $_POST['customer_email'] ?? '' ) ),
				'customer_phone'   => sanitize_text_field( wp_unslash( $_POST['customer_phone'] ?? '' ) ),
				'service'          => sanitize_text_field( wp_unslash( $_POST['service'] ?? '' ) ),
				'staff_id'         => absint( $_POST['staff_id'] ?? 0 ),
				'appointment_date' => sanitize_text_field( wp_unslash( $_POST['appointment_date'] ?? '' ) ),
				'appointment_time' => sanitize_text_field( wp_unslash( $_POST['appointment_time'] ?? '' ) ),
				'duration_minutes' => absint( $_POST['duration_minutes'] ?? 30 ),
				'status'           => sanitize_key( $_POST['status'] ?? '' ),
				'address_line1'    => sanitize_text_field( wp_unslash( $_POST['address_line1'] ?? '' ) ),
				'address_line2'    => sanitize_text_field( wp_unslash( $_POST['address_line2'] ?? '' ) ),
				'city'             => sanitize_text_field( wp_unslash( $_POST['city'] ?? '' ) ),
				'state'            => sanitize_text_field( wp_unslash( $_POST['state'] ?? '' ) ),
				'postal_code'      => sanitize_text_field( wp_unslash( $_POST['postal_code'] ?? '' ) ),
				'country'          => sanitize_text_field( wp_unslash( $_POST['country'] ?? '' ) ),
				'message'          => sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) ),
			)
		);
		// phpcs:enable

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( is_wp_error( $result ) ) {
			wp_safe_redirect(
				add_query_arg(
					array(
						'page' => 'abp-appointment',
						'id'   => $id,
						'err'  => rawurlencode( $result->get_error_message() ),
					),
					admin_url( 'admin.php' )
				)
			);
			exit;
		}
		// phpcs:enable

		self::redirect_back( 'abp-appointment', $id, __( 'Appointment updated.', 'appointment-booking' ) );
	}

	public static function handle_delete_appointment() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_delete_appointment' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;
		ABP_Bookings::delete_appointment( $id );
		// phpcs:enable

		self::redirect_back( 'abp-appointments', 0, __( 'Appointment deleted.', 'appointment-booking' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Notes                                                                */
	/* ------------------------------------------------------------------ */

	public static function handle_add_note() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_note' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$appointment_id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;
		$note           = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		$private        = ! empty( $_POST['private_note'] );
		// phpcs:enable

		$appointment = $appointment_id ? ABP_Bookings::get_appointment( $appointment_id ) : null;

		if ( $appointment && $note ) {
			$label = $private
				? get_current_user_id()
					? wp_get_current_user()->display_name . ' ' . __( '(internal)', 'appointment-booking' )
					: __( 'Internal note', 'appointment-booking' )
				: '';
			ABP_Bookings::add_note( $appointment->customer_email, $note, get_current_user_id(), $label );
		}

		self::redirect_back( 'abp-appointment', $appointment_id, __( 'Note added.', 'appointment-booking' ) );
	}

	public static function handle_update_note() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_update_note' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$note_id        = isset( $_POST['note_id'] ) ? absint( $_POST['note_id'] ) : 0;
		$appointment_id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;
		$note           = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		// phpcs:enable

		if ( $note_id && $note && ABP_Bookings::update_note( $note_id, $note ) ) {
			$msg = __( 'Note updated.', 'appointment-booking' );
		} else {
			$msg = __( 'Could not update the note.', 'appointment-booking' );
		}

		self::redirect_back( 'abp-appointment', $appointment_id, $msg );
	}

	public static function handle_delete_note() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_delete_note' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$note_id        = isset( $_POST['note_id'] ) ? absint( $_POST['note_id'] ) : 0;
		$appointment_id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;
		ABP_Bookings::delete_note( $note_id );
		// phpcs:enable

		self::redirect_back( 'abp-appointment', $appointment_id, __( 'Note deleted.', 'appointment-booking' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Photos                                                               */
	/* ------------------------------------------------------------------ */

	public static function handle_upload_photo() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_photo' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$appointment_id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;
		$caption        = isset( $_POST['caption'] ) ? sanitize_text_field( wp_unslash( $_POST['caption'] ) ) : '';
		// phpcs:enable

		$appointment = $appointment_id ? ABP_Bookings::get_appointment( $appointment_id ) : null;

		if ( ! $appointment || empty( $_FILES['abp_photo'] ) || UPLOAD_ERR_OK !== (int) $_FILES['abp_photo']['error'] ) {
			self::redirect_back( 'abp-appointment', $appointment_id, __( 'Photo upload failed.', 'appointment-booking' ) );
		}

		$uploads = wp_upload_dir();
		$check   = wp_check_filetype_and_ext( $_FILES['abp_photo']['tmp_name'], $_FILES['abp_photo']['name'] );

		// $check['type'] can be empty even for valid images when the server
		// cannot determine the MIME type; in that case trust the extension
		// and re-verify the actual file contents with getimagesize().
		$ext_ok  = in_array( strtolower( (string) $check['ext'] ), array( 'jpg', 'jpeg', 'png', 'gif', 'webp' ), true );
		$mime_ok = in_array( (string) $check['type'], array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true );
		$real_ok = false;
		if ( $ext_ok && ! $mime_ok && is_readable( $_FILES['abp_photo']['tmp_name'] ) ) {
			$info = @getimagesize( $_FILES['abp_photo']['tmp_name'] );
			$real_ok = is_array( $info )
				&& in_array( (int) $info[2], array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP ), true );
		}

		if ( ! $mime_ok && ! $real_ok ) {
			self::redirect_back( 'abp-appointment', $appointment_id, __( 'Only JPG, PNG, GIF and WEBP images are allowed.', 'appointment-booking' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_upload( 'abp_photo', 0 );

		if ( is_wp_error( $attachment_id ) ) {
			self::redirect_back( 'abp-appointment', $appointment_id, __( 'Photo upload failed.', 'appointment-booking' ) );
		}

		ABP_Bookings::add_photo( $appointment->customer_email, $attachment_id, $caption );

		self::redirect_back( 'abp-appointment', $appointment_id, __( 'Photo added.', 'appointment-booking' ) );
	}

	public static function handle_delete_photo() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_delete_photo' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$photo_id       = isset( $_POST['photo_id'] ) ? absint( $_POST['photo_id'] ) : 0;
		$appointment_id = isset( $_POST['appointment_id'] ) ? absint( $_POST['appointment_id'] ) : 0;
		ABP_Bookings::delete_photo( $photo_id );
		// phpcs:enable

		self::redirect_back( 'abp-appointment', $appointment_id, __( 'Photo deleted.', 'appointment-booking' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Contacts                                                             */
	/* ------------------------------------------------------------------ */

	public static function render_contacts_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'appointment-booking' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$msg    = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : '';
		// phpcs:enable

		$contacts = ABP_Bookings::get_contacts( $search );

		include ABP_PLUGIN_DIR . 'admin/views/contacts.php';
	}

	public static function handle_delete_contact() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_delete_contact' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$id = isset( $_POST['contact_id'] ) ? absint( $_POST['contact_id'] ) : 0;

		$contact = $id ? ABP_Bookings::get_contact( $id ) : null;

		if ( $contact ) {
			ABP_Bookings::delete_notes_for_customer( $contact->email );
			ABP_Bookings::delete_photos_for_customer( $contact->email );
		}

		ABP_Bookings::delete_contact( $id );
		// phpcs:enable

		self::redirect_back( 'abp-contacts', 0, __( 'Contact deleted.', 'appointment-booking' ) );
	}

	/* ------------------------------------------------------------------ */
	/* Settings                                                             */
	/* ------------------------------------------------------------------ */

	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'appointment-booking' ) );
		}

		$services   = get_option( 'abp_services', array() );
		$mode       = ABP_Bookings::get_mode();
		$license    = ABP_License::state();
		$lic_msg    = isset( $_GET['lic'] ) ? sanitize_key( wp_unslash( $_GET['lic'] ) ) : '';
		$duration   = (int) get_option( 'abp_default_duration', 30 );
		$notify     = get_option( 'abp_notify_email', get_option( 'admin_email' ) );
		$shortcodes = get_option( 'abp_shortcode', '[abp_booking_form]' );
		$hours      = ABP_Bookings::get_business_hours();
		$reminders  = ABP_Reminders::settings();
	$payments   = ABP_Payments::settings();
	$wc_products = self::get_wc_products();

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$msg = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : '';
		// phpcs:enable

		include ABP_PLUGIN_DIR . 'admin/views/settings.php';
	}

	/**
	 * License activation: validate with the store and claim a slot (domain sent once).
	 */
	public static function handle_license_activate() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_license' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$key = isset( $_POST['abp_license_key'] ) ? sanitize_text_field( wp_unslash( $_POST['abp_license_key'] ) ) : '';
		// phpcs:enable

		$result = ABP_License::activate( $key );

		$redirect = admin_url( 'admin.php?page=abp-settings&msg=license' );
		if ( is_wp_error( $result ) ) {
			$redirect = add_query_arg( 'lic', 'error', $redirect );
		} elseif ( 'valid' === (string) $result['status'] ) {
			$redirect = add_query_arg( 'lic', 'activated', $redirect );
		} else {
			// Collapse unknown codes; only known meanings are shown.
			$code = (string) ( $result['code'] ?? 'not_found' );
			$known = array( 'not_found', 'inactive', 'revoked', 'expired', 'activation_limit', 'product_mismatch' );
			$redirect = add_query_arg( 'lic', in_array( $code, $known, true ) ? $code : 'invalid', $redirect );
		}

		// Never pass the key through the redirect: it would land in browser
		// history and Referer headers.
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * License deactivation: forget the key and stop the re-check cron.
	 */
	public static function handle_license_deactivate() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_license' );

		ABP_License::deactivate();

		wp_safe_redirect( admin_url( 'admin.php?page=abp-settings&lic=deactivated' ) );
		exit;
	}

	/**
	 * Force a re-check now (never sends domain, so no slot is burned).
	 */
	public static function handle_license_recheck() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_license' );

		ABP_License::is_licensed( true );

		wp_safe_redirect( admin_url( 'admin.php?page=abp-settings&lic=rechecked' ) );
		exit;
	}

	public static function handle_save_settings() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_settings' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$raw_services = isset( $_POST['abp_services'] ) ? sanitize_textarea_field( wp_unslash( $_POST['abp_services'] ) ) : '';
		$services     = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', $raw_services ) ) ) );

		update_option( 'abp_services', $services );

		$mode = in_array( $_POST['abp_mode'] ?? 'appointments', ABP_Bookings::MODES, true )
			? sanitize_key( wp_unslash( $_POST['abp_mode'] ) )
			: 'appointments';
		update_option( 'abp_mode', $mode );

		update_option( 'abp_default_duration', absint( $_POST['abp_default_duration'] ?? 30 ) );
		update_option( 'abp_notify_email', sanitize_email( wp_unslash( $_POST['abp_notify_email'] ?? '' ) ) );
		update_option( 'abp_shortcode', isset( $_POST['abp_shortcode'] ) ? sanitize_text_field( wp_unslash( $_POST['abp_shortcode'] ) ) : '[abp_booking_form]' );

		$open  = sanitize_text_field( wp_unslash( $_POST['abp_open'] ?? '09:00' ) );
		$close = sanitize_text_field( wp_unslash( $_POST['abp_close'] ?? '17:00' ) );
		$days  = isset( $_POST['abp_open_days'] ) ? array_map( 'intval', (array) $_POST['abp_open_days'] ) : array();

		update_option(
			'abp_business_hours',
			array(
				'start'        => preg_match( '/^\d{2}:\d{2}$/', $open ) ? $open : '09:00',
				'end'          => preg_match( '/^\d{2}:\d{2}$/', $close ) ? $close : '17:00',
				'days'         => array_values( array_unique( array_filter( $days, function ( $d ) { return $d >= 0 && $d <= 6; } ) ) ),
				'slot_minutes' => absint( $_POST['abp_slot_minutes'] ?? 30 ),
			)
		);

		$reminders = array(
			'email_enabled'   => empty( $_POST['abp_reminder_email'] ) ? 0 : 1,
			'email_hours'     => max( 1, min( 168, absint( $_POST['abp_reminder_email_hours'] ?? 24 ) ) ),
			'sms_enabled'     => empty( $_POST['abp_reminder_sms'] ) ? 0 : 1,
			'sms_hours'       => max( 1, min( 168, absint( $_POST['abp_reminder_sms_hours'] ?? 24 ) ) ),
			'sms_endpoint'    => esc_url_raw( wp_unslash( $_POST['abp_sms_endpoint'] ?? '' ) ),
			'sms_method'      => ( ( $_POST['abp_sms_method'] ?? 'post' ) === 'get' ) ? 'get' : 'post',
			'sms_phone_field' => sanitize_key( wp_unslash( $_POST['abp_sms_phone_field'] ?? 'phone' ) ),
			'sms_text_field'  => sanitize_key( wp_unslash( $_POST['abp_sms_text_field'] ?? 'message' ) ),
			'sms_token'       => sanitize_text_field( wp_unslash( $_POST['abp_sms_token'] ?? '' ) ),
		);
		update_option( 'abp_reminders', $reminders );
	
		// Payments (WooCommerce).
		$mode = in_array( $_POST['abp_payment_mode'] ?? 'none', array( 'none', 'full', 'deposit', 'after' ), true )
			? sanitize_key( wp_unslash( $_POST['abp_payment_mode'] ) )
			: 'none';

		update_option(
			'abp_payments',
			array(
				'enabled'         => 'none' === $mode ? 0 : 1,
				'mode'            => $mode,
				'deposit_percent' => max( 1, min( 100, absint( $_POST['abp_deposit_percent'] ?? 25 ) ) ),
				'default_product' => absint( $_POST['abp_default_product'] ?? 0 ),
			)
		);

		$service_products = array();
		if ( isset( $_POST['abp_service_product'] ) && is_array( $_POST['abp_service_product'] ) ) {
			foreach ( wp_unslash( $_POST['abp_service_product'] ) as $svc => $product_id ) {
				$product_id = absint( $product_id );
				if ( $product_id ) {
					$service_products[] = array(
						'service'    => sanitize_text_field( $svc ),
						'product_id' => $product_id,
					);
				}
			}
		}
		update_option( 'abp_service_products', $service_products );
		// phpcs:enable

		self::redirect_back( 'abp-settings', 0, __( 'Settings saved.', 'appointment-booking' ) );
	}

	public static function render_calendar_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'appointment-booking' ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$month = isset( $_GET['month'] ) ? absint( $_GET['month'] ) : (int) current_time( 'n' );
		$year  = isset( $_GET['year'] ) ? absint( $_GET['year'] ) : (int) current_time( 'Y' );
		$staff_filter  = isset( $_GET['staff_id'] ) ? absint( $_GET['staff_id'] ) : 0;
		$status_filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : '';
		// phpcs:enable

		$month = max( 1, min( 12, $month ) );
		$year  = max( 2000, min( 2100, $year ) );

		// Build month grid.
		$first      = mktime( 12, 0, 0, $month, 1, $year );
		$days_in    = (int) gmdate( 't', $first );
		$start_dow  = (int) gmdate( 'w', $first ); // 0 = Sunday
		$today      = current_time( 'Y-m-d' );

		$weeks = array();
		$week  = array();
		for ( $i = 0; $i < $start_dow; $i++ ) {
			$prev = mktime( 12, 0, 0, $month, 1 - $start_dow + $i, $year );
			$week[] = array( 'date' => gmdate( 'Y-m-d', $prev ), 'in_month' => false );
		}
		for ( $day = 1; $day <= $days_in; $day++ ) {
			$date = sprintf( '%04d-%02d-%02d', $year, $month, $day );
			$week[] = array( 'date' => $date, 'in_month' => true );
			if ( count( $week ) === 7 ) {
				$weeks[] = $week;
				$week = array();
			}
		}
		if ( $week ) {
			while ( count( $week ) < 7 ) {
				$next = mktime( 12, 0, 0, $month, $days_in + ( 7 - count( $week ) ) + 1, $year );
				$week[] = array( 'date' => gmdate( 'Y-m-d', $next ), 'in_month' => false );
			}
			$weeks[] = $week;
		}

		// Fetch appointments in range (active statuses unless filtering).
		$statuses = in_array( $status_filter, ABP_Bookings::STATUSES, true ) ? array( $status_filter ) : array( 'pending', 'confirmed' );
		$placeholders = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );
		$start_date = sprintf( '%04d-%02d-01', $year, $month );
		$end_date   = sprintf( '%04d-%02d-%02d', $year, $month, $days_in );

		global $wpdb;
		$sql = "SELECT * FROM {$wpdb->prefix}abp_appointments WHERE appointment_date BETWEEN %s AND %s AND status IN ($placeholders)";
		$params = array_merge( array( $start_date, $end_date ), $statuses );
		if ( $staff_filter ) {
			$sql .= ' AND staff_id = %d';
			$params[] = $staff_filter;
		}
		$sql .= ' ORDER BY appointment_time ASC';

		$rows = $wpdb->get_results( $wpdb->prepare( $sql, $params ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery

		$by_date = array();
		foreach ( (array) $rows as $row ) {
			$by_date[ $row->appointment_date ][] = $row;
		}

		$calendar = array(
			'year'  => $year,
			'month' => $month,
			'weeks' => $weeks,
			'appointments' => $by_date,
		);

		$staff    = ABP_Bookings::get_staff( false );
		$services = ABP_Bookings::get_services();

		include ABP_PLUGIN_DIR . 'admin/views/appointments-calendar.php';
	}

	public static function render_staff_page() {
		self::assert_admin();

		$staff    = ABP_Bookings::get_staff( false );
		$holidays = ABP_Bookings::get_holidays();
		$editing  = null;

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$edit_id = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		$msg     = isset( $_GET['msg'] ) ? sanitize_text_field( wp_unslash( $_GET['msg'] ) ) : '';
		$err     = isset( $_GET['err'] ) ? sanitize_text_field( wp_unslash( $_GET['err'] ) ) : '';
		// phpcs:enable

		if ( $edit_id ) {
			$editing = ABP_Bookings::get_staff_member( $edit_id );
		}

		include ABP_PLUGIN_DIR . 'admin/views/staff.php';
	}

	public static function handle_save_staff() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_staff' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$id = ABP_Bookings::save_staff_member(
			array(
				'id'          => $_POST['staff_id'] ?? 0,
				'name'        => $_POST['name'] ?? '',
				'email'       => $_POST['email'] ?? '',
				'phone'       => $_POST['phone'] ?? '',
				'role'        => $_POST['role'] ?? '',
				'hours_start' => $_POST['hours_start'] ?? '09:00',
				'hours_end'   => $_POST['hours_end'] ?? '17:00',
				'work_days'   => (array) ( $_POST['work_days'] ?? array() ),
				'active'      => $_POST['active'] ?? 0,
			)
		);
		// phpcs:enable

		if ( ! $id ) {
			self::redirect_back( 'abp-staff', 0, '', __( 'Staff member could not be saved — a name is required.', 'appointment-booking' ), 'err' );
		}

		self::redirect_back( 'abp-staff', 0, __( 'Staff member saved.', 'appointment-booking' ) );
	}

	public static function handle_delete_staff() {
		self::assert_admin();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$id = isset( $_GET['staff_id'] ) ? absint( $_GET['staff_id'] ) : 0;
		check_admin_referer( 'abp_delete_staff_' . $id );
		// phpcs:enable

		ABP_Bookings::delete_staff_member( $id );
		self::redirect_back( 'abp-staff', 0, __( 'Staff member deleted.', 'appointment-booking' ) );
	}

	public static function handle_add_holiday() {
		self::assert_admin();
		check_admin_referer( 'abp_admin_holiday' );

		// phpcs:disable WordPress.Security.NonceVerification.Missing
		$ok = ABP_Bookings::add_holiday(
			$_POST['holiday_label'] ?? '',
			$_POST['holiday_start'] ?? '',
			$_POST['holiday_end'] ?? ''
		);
		// phpcs:enable

		if ( ! $ok ) {
			self::redirect_back( 'abp-staff', 0, '', __( 'Holiday could not be saved — check the dates.', 'appointment-booking' ), 'err' );
		}

		self::redirect_back( 'abp-staff', 0, __( 'Holiday added.', 'appointment-booking' ) );
	}

	public static function handle_delete_holiday() {
		self::assert_admin();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$index = isset( $_GET['holiday_index'] ) ? absint( $_GET['holiday_index'] ) : 0;
		check_admin_referer( 'abp_delete_holiday_' . $index );
		// phpcs:enable

		ABP_Bookings::remove_holiday( $index );
		self::redirect_back( 'abp-staff', 0, __( 'Holiday removed.', 'appointment-booking' ) );
	}

	/**
	 * List published WooCommerce products for the settings screen.
	 */
	private static function get_wc_products() {
		if ( ! ABP_Payments::is_woocommerce_active() || ! function_exists( 'wc_get_products' ) ) {
			return array();
		}

		$products = wc_get_products(
			array(
				'status'  => array( 'publish' ),
				'limit'   => 100,
				'orderby' => 'title',
				'order'   => 'ASC',
			)
		);

		$out = array();
		foreach ( $products as $product ) {
			$out[] = array(
				'id'    => $product->get_id(),
				'name'  => $product->get_name(),
				'price' => wp_strip_all_tags( $product->get_price() ? $product->get_price() : __( 'free', 'appointment-booking' ) ),
			);
		}

		return $out;
	}
}