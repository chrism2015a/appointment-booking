<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend booking form via [abp_booking_form] shortcode.
 */
class ABP_Shortcode {

	public static function init() {
		add_shortcode( 'abp_booking_form', array( __CLASS__, 'render' ) );
		add_shortcode( 'abp_my_appointments', array( __CLASS__, 'render_my_appointments' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
	}

	/**
	 * [abp_my_appointments] — customers view their own appointments.
	 *
	 * Customers authenticate without an account: enter their email and a
	 * private link (?abp_view=token) is emailed to them, which opens the
	 * page showing all their appointments.
	 */
	public static function render_my_appointments( $atts ) {
		$atts = shortcode_atts(
			array(
				'title' => __( 'My Appointments', 'appointment-booking' ),
			),
			$atts,
			'abp_my_appointments'
		);

		wp_enqueue_style( 'abp-frontend' );

		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$view_token = isset( $_GET['abp_view'] ) ? sanitize_text_field( wp_unslash( $_GET['abp_view'] ) ) : '';
		$lookup     = isset( $_GET['abp_lookup'] ) ? sanitize_email( wp_unslash( $_GET['abp_lookup'] ) ) : '';
		$sent       = isset( $_GET['abp_sent'] ) ? absint( $_GET['abp_sent'] ) : 0;
		$error      = '';
		// phpcs:enable

		$contact = null;

		if ( $view_token ) {
			$contact = ABP_Bookings::get_contact_by_token( $view_token );
			if ( ! $contact ) {
				$error = __( 'This link is not valid or has expired. You can request a new one below.', 'appointment-booking' );
			}
		} elseif ( $lookup ) {
			if ( is_email( $lookup ) ) {
				$token = ABP_Bookings::ensure_view_token( $lookup );
				if ( $token ) {
					$request = ( isset( $GLOBALS['wp'] ) && ! empty( $GLOBALS['wp']->request ) ) ? $GLOBALS['wp']->request : '';
					$link    = home_url( add_query_arg( array( 'abp_view' => $token ), $request ) );
					$subject = sprintf(
						/* translators: 1: site name */
						__( 'Your appointment links for %1$s', 'appointment-booking' ),
						get_bloginfo( 'name' )
					);
					$message = sprintf(
						/* translators: 1: link, 2: site name */
						__( "Hi,\n\nUse this private link to view and manage your appointments:\n\n%1\$s\n\nIf you did not request this, you can ignore this email.\n\n%2\$s", 'appointment-booking' ),
						$link,
						get_bloginfo( 'name' )
					);
					wp_mail( $lookup, $subject, $message );
					// Always report success so the form does not reveal which emails exist.
					$sent = 1;
				} else {
					$sent = 1;
				}
			} else {
				$error = __( 'Please enter a valid email address.', 'appointment-booking' );
			}
		}

		$appointments = $contact ? ABP_Bookings::get_appointments_for_email( $contact->email ) : array();

		ob_start();
		include ABP_PLUGIN_DIR . 'templates/my-appointments.php';
		return ob_get_clean();
	}

	public static function register_assets() {
		wp_register_style( 'abp-frontend', ABP_PLUGIN_URL . 'assets/css/frontend.css', array(), ABP_VERSION );
		wp_register_script( 'abp-frontend', ABP_PLUGIN_URL . 'assets/js/frontend.js', array(), ABP_VERSION, true );
		wp_localize_script(
			'abp-frontend',
			'abpFront',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'abp_booking' ),
				'i18n'    => array(
					'submitting' => __( 'Booking…', 'appointment-booking' ),
					'book'       => sprintf(
						/* translators: %s: entity label (Appointment, Room booking, Meeting room booking, Hire request) */
						__( 'Book %s', 'appointment-booking' ),
						ABP_Bookings::entity_request_label()
					),
					'error'      => __( 'Something went wrong. Please check the form and try again.', 'appointment-booking' ),
					'loading'    => __( 'Loading available times…', 'appointment-booking' ),
					'noSlots'    => __( 'No times available on this day. Please pick another day.', 'appointment-booking' ),
					'closed'     => __( 'Closed', 'appointment-booking' ),
					'dayLabel'   => __( 'Day:', 'appointment-booking' ),
					'slotLabel'  => __( 'Booking:', 'appointment-booking' ),
					'at'         => __( 'at', 'appointment-booking' ),
					'durationSuffix'   => __( 'duration', 'appointment-booking' ),
					'minuteSingular'   => __( 'minute', 'appointment-booking' ),
					'minutePlural'     => __( 'minutes', 'appointment-booking' ),
					'monthNames' => array_values(
						array(
							__( 'January', 'appointment-booking' ),
							__( 'February', 'appointment-booking' ),
							__( 'March', 'appointment-booking' ),
							__( 'April', 'appointment-booking' ),
							__( 'May', 'appointment-booking' ),
							__( 'June', 'appointment-booking' ),
							__( 'July', 'appointment-booking' ),
							__( 'August', 'appointment-booking' ),
							__( 'September', 'appointment-booking' ),
							__( 'October', 'appointment-booking' ),
							__( 'November', 'appointment-booking' ),
							__( 'December', 'appointment-booking' ),
						)
					),
					'weekDays'   => array_values(
						array(
							__( 'Sunday', 'appointment-booking' ),
							__( 'Monday', 'appointment-booking' ),
							__( 'Tuesday', 'appointment-booking' ),
							__( 'Wednesday', 'appointment-booking' ),
							__( 'Thursday', 'appointment-booking' ),
							__( 'Friday', 'appointment-booking' ),
							__( 'Saturday', 'appointment-booking' ),
						)
					),
				),
			)
		);
	}

	public static function render( $atts ) {
		if ( ! ABP_License::is_licensed() ) {
			return '<div class="abp-booking-form"><p class="abp-message abp-message-error">' . esc_html( ABP_License::gate_message() ) . '</p></div>';
		}

		$atts = shortcode_atts(
			array(
				'services'   => '',
				'duration'   => 30,
				'collect_address' => 'yes',
				'title'      => __( 'Book an Appointment', 'appointment-booking' ),
			),
			$atts,
			'abp_booking_form'
		);

		wp_enqueue_style( 'abp-frontend' );
		wp_enqueue_script( 'abp-frontend' );

		$services = array();
		if ( '' !== trim( (string) $atts['services'] ) ) {
			// Services listed in the shortcode override the configured ones.
			foreach ( array_map( 'trim', explode( ',', $atts['services'] ) ) as $service ) {
				if ( '' === $service ) {
					continue;
				}
				$configured = ABP_Bookings::get_service( $service );
				$services[] = $configured
					? $configured
					: array(
						'name'             => $service,
						'duration_minutes' => (int) $atts['duration'],
					);
			}
		} else {
			$services = ABP_Bookings::get_services();
		}

		$staff = ABP_Bookings::get_staff( true );

		ob_start();
		include ABP_PLUGIN_DIR . 'templates/booking-form.php';
		return ob_get_clean();
	}
}