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
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ) );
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
					'book'       => __( 'Book Appointment', 'appointment-booking' ),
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

		ob_start();
		include ABP_PLUGIN_DIR . 'templates/booking-form.php';
		return ob_get_clean();
	}
}