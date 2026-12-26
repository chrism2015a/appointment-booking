<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX handlers for the frontend booking form.
 */
class ABP_Ajax {

	public static function init() {
		add_action( 'wp_ajax_abp_book_appointment', array( __CLASS__, 'book_appointment' ) );
		add_action( 'wp_ajax_nopriv_abp_book_appointment', array( __CLASS__, 'book_appointment' ) );
		add_action( 'wp_ajax_abp_get_slots', array( __CLASS__, 'get_slots' ) );
		add_action( 'wp_ajax_nopriv_abp_get_slots', array( __CLASS__, 'get_slots' ) );
		add_action( 'wp_ajax_abp_get_month', array( __CLASS__, 'get_month' ) );
		add_action( 'wp_ajax_nopriv_abp_get_month', array( __CLASS__, 'get_month' ) );
	}

	/**
	 * Resolve the requested staff member from the query string.
	 */
	private static function requested_staff() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$staff_id = isset( $_GET['staff_id'] ) ? absint( $_GET['staff_id'] ) : 0;
		// phpcs:enable

		return $staff_id && ABP_Bookings::get_staff_member( $staff_id ) ? $staff_id : 0;
	}

	public static function get_month() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$year  = isset( $_GET['year'] ) ? absint( $_GET['year'] ) : 0;
		$month = isset( $_GET['month'] ) ? absint( $_GET['month'] ) : 0;
		// phpcs:enable

		if ( ! $year || ! $month ) {
			wp_send_json_error( array( 'message' => __( 'Invalid month.', 'appointment-booking' ) ), 400 );
		}

		wp_send_json_success(
			array(
				'availability' => ABP_Bookings::get_month_availability( $year, $month, self::requested_duration(), self::requested_staff() ),
			)
		);
	}

	public static function get_slots() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$date = isset( $_GET['date'] ) ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : '';
		// phpcs:enable

		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid date.', 'appointment-booking' ) ), 400 );
		}

		wp_send_json_success(
			array(
				'date'  => $date,
				'slots' => ABP_Bookings::get_available_slots_for( $date, self::requested_duration(), isset( $_POST['staff_id'] ) ? absint( $_POST['staff_id'] ) : 0 ),
			)
		);
	}

	/**
	 * Resolve the requested appointment duration from the service name or
	 * an explicit duration parameter. Returns 0 when unknown (any fit).
	 */
	private static function requested_duration() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$service  = isset( $_GET['service'] ) ? sanitize_text_field( wp_unslash( $_GET['service'] ) ) : '';
		$duration = isset( $_GET['duration'] ) ? absint( $_GET['duration'] ) : 0;
		// phpcs:enable

		if ( '' !== $service ) {
			$configured = ABP_Bookings::get_service( $service );
			if ( $configured ) {
				return (int) $configured['duration_minutes'];
			}
		}

		return max( 0, min( 480, $duration ) );
	}

	public static function book_appointment() {
		if ( ! isset( $_POST['abp_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['abp_nonce'] ), 'abp_booking' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'appointment-booking' ) ), 403 );
		}

		if ( ! ABP_License::is_licensed() ) {
			wp_send_json_error( array( 'message' => ABP_License::gate_message() ), 403 );
		}

		$required = array( 'customer_name', 'customer_email', 'appointment_date', 'appointment_time' );
		foreach ( $required as $field ) {
			if ( empty( $_POST[ $field ] ) ) {
				wp_send_json_error(
					array( 'message' => sprintf( /* translators: %s: field label */ __( 'Missing required field: %s', 'appointment-booking' ), $field ) ),
					400
				);
			}
		}

		$email = sanitize_email( wp_unslash( $_POST['customer_email'] ) );
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'appointment-booking' ) ), 400 );
		}

		$date = sanitize_text_field( wp_unslash( $_POST['appointment_date'] ) );
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid date.', 'appointment-booking' ) ), 400 );
		}

		$service = sanitize_text_field( wp_unslash( $_POST['service'] ?? '' ) );
		if ( '' !== $service ) {
			$configured = ABP_Bookings::get_service( $service );
			if ( $configured ) {
				$_POST['duration_minutes'] = $configured['duration_minutes'];
			}
		}

		$duration = absint( $_POST['duration_minutes'] ?? 30 );
		$staff_id = isset( $_POST['staff_id'] ) ? absint( $_POST['staff_id'] ) : 0;

		$staff_slots = ABP_Bookings::get_available_slots_for( $date, $duration, $staff_id );
		if ( ! in_array( sanitize_text_field( wp_unslash( $_POST['appointment_time'] ) ), $staff_slots, true )
			|| ! ABP_Bookings::is_slot_available( $date, sanitize_text_field( wp_unslash( $_POST['appointment_time'] ) ), $duration ) ) {
			wp_send_json_error( array( 'message' => __( 'Sorry, that time slot has just been taken or is outside opening hours. Please pick another time.', 'appointment-booking' ) ), 409 );
		}

		$id = ABP_Bookings::create_appointment( wp_unslash( $_POST ) ); // Nonces verified; create_appointment sanitizes each field.

		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Could not save your booking. Please try again.', 'appointment-booking' ) ), 500 );
		}

		// 'after' mode: no payment at booking; the pay link is emailed later.
		if ( 'after' === ABP_Payments::get_mode( $service ) ) {
			self::send_customer_confirmation( $id );
			wp_send_json_success(
				array(
					'id'      => $id,
					'message' => sprintf(
						/* translators: %d: appointment id */
						__( 'Thank you! Your appointment (#%d) is booked. You will receive an email with a payment link for your appointment.', 'appointment-booking' ),
						$id
					),
				)
			);
		}

		// WooCommerce payment: create an order and send the customer to checkout.
		if ( ABP_Payments::booking_requires_payment( $service ) ) {
			$appointment = ABP_Bookings::get_appointment( $id );
			$order_id    = ABP_Payments::create_order( $appointment );

			if ( $order_id ) {
				ABP_Bookings::update_appointment(
					$id,
					array(
						'payment_status'   => 'pending',
						'payment_order_id' => $order_id,
					)
				);

				$order = wc_get_order( $order_id );
				$url   = $order ? $order->get_checkout_payment_url() : '';

				if ( $url ) {
					wp_send_json_success(
						array(
							'id'      => $id,
							'redirect' => $url,
							'message' => __( 'Almost done! Please complete your payment to confirm the appointment.', 'appointment-booking' ),
						)
					);
				}
			}

			// Payment setup failed — keep the booking as a normal pending request.
			self::send_customer_confirmation( $id );
			wp_send_json_success(
				array(
					'id'      => $id,
					'message' => sprintf(
						/* translators: %d: appointment id */
						__( 'Thank you! Your appointment request (#%d) has been received. Payment could not be arranged online — we will be in touch to confirm.', 'appointment-booking' ),
						$id
					),
				)
			);
		}

		self::send_customer_confirmation( $id );

		wp_send_json_success(
			array(
				'id'    => $id,
				'message' => sprintf(
					/* translators: 1: entity request label, 2: id */
				__( 'Thank you! Your %1$s request (#2$d) has been received. We will be in touch to confirm.', 'appointment-booking' ),
				ABP_Bookings::entity_request_label(),
				$id
				),
			)
		);
	}

	private static function send_customer_confirmation( $appointment_id ) {
		$appointment = ABP_Bookings::get_appointment( $appointment_id );
		if ( ! $appointment ) {
			return;
		}

		$subject = sprintf(
			/* translators: %s: entity label (Appointment, Room booking, Meeting room booking, Hire booking) */
			__( '%s Request Received', 'appointment-booking' ),
			ABP_Bookings::entity_request_label()
		);
		$message = sprintf(
			/* translators: 1: name, 2: entity label lower-case, 3: date, 4: time, 5: id */
			__( "Hi %1\$s,\n\nWe have received your %2\$s request.\n\nDate: %3\$s\nTime: %4\$s\nReference: #%5\$d\n\nWe will contact you shortly to confirm.\n\nThank you!", 'appointment-booking' ),
			$appointment->customer_name,
			strtolower( ABP_Bookings::entity_request_label() ),
			$appointment->appointment_date,
			$appointment->appointment_time,
			$appointment->id
		);

		$pay_link = ABP_Payments::get_after_payment_link( $appointment );
		if ( $pay_link ) {
			$message .= sprintf(
				/* translators: %s: payment link */
				__( "\n\nPay for your appointment here:\n%s", 'appointment-booking' ),
				$pay_link
			);
		}

		wp_mail( $appointment->customer_email, $subject, $message );
	}
}