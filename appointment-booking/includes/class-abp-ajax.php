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
	}

	public static function book_appointment() {
		if ( ! isset( $_POST['abp_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['abp_nonce'] ), 'abp_booking' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh and try again.', 'appointment-booking' ) ), 403 );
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

		$id = ABP_Bookings::create_appointment( wp_unslash( $_POST ) ); // Nonces verified; create_appointment sanitizes each field.

		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Could not save your booking. Please try again.', 'appointment-booking' ) ), 500 );
		}

		self::send_customer_confirmation( $id );

		wp_send_json_success(
			array(
				'id'    => $id,
				'message' => sprintf(
					/* translators: %d: appointment id */
					__( 'Thank you! Your appointment request (#%d) has been received. We will be in touch to confirm.', 'appointment-booking' ),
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

		$subject = __( 'Appointment Request Received', 'appointment-booking' );
		$message = sprintf(
			/* translators: 1: name, 2: date, 3: time, 4: id */
			__( "Hi %1\$s,\n\nWe have received your appointment request.\n\nDate: %2\$s\nTime: %3\$s\nReference: #%4\$d\n\nWe will contact you shortly to confirm.\n\nThank you!", 'appointment-booking' ),
			$appointment->customer_name,
			$appointment->appointment_date,
			$appointment->appointment_time,
			$appointment->id
		);

		wp_mail( $appointment->customer_email, $subject, $message );
	}
}