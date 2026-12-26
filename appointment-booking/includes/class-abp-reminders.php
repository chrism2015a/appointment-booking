<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Appointment reminders via email and SMS/WhatsApp.
 *
 * Runs on a daily WP-Cron event plus an admin "Send now" action.
 * SMS/WhatsApp delivery goes through a configurable HTTP endpoint
 * (any gateway that accepts a GET/POST with phone + message), with
 * placeholders {name}, {phone}, {message}, {service}, {date}, {time}, {id}.
 */
class ABP_Reminders {

	const CRON_HOOK = 'abp_send_reminders';

	public static function init() {
		add_action( self::CRON_HOOK, array( __CLASS__, 'run' ) );
		add_action( 'admin_post_abp_send_reminders', array( __CLASS__, 'handle_manual_send' ) );

		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, 'daily', self::CRON_HOOK );
		}
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 60, 'daily', self::CRON_HOOK );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Default reminder settings.
	 */
	public static function defaults() {
		return array(
			'email_enabled'   => 0,
			'email_hours'     => 24,
			'sms_enabled'     => 0,
			'sms_hours'       => 24,
			'sms_endpoint'    => '',
			'sms_method'      => 'post',
			'sms_phone_field' => 'phone',
			'sms_text_field'  => 'message',
			'sms_token'       => '',
		);
	}

	public static function settings() {
		return wp_parse_args( (array) get_option( 'abp_reminders', array() ), self::defaults() );
	}

	public static function handle_manual_send() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'appointment-booking' ) );
		}
		check_admin_referer( 'abp_admin_send_reminders' );

		$counts = self::run();

		$redirect = wp_get_referer() ?: admin_url( 'admin.php?page=abp-appointments' );
		$redirect = add_query_arg( 'abp_reminders', wp_json_encode( $counts ), $redirect );

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Send all due reminders. Returns per-channel counts.
	 */
	public static function run() {
		if ( ! ABP_License::is_licensed() ) {
			return array( 'email' => 0, 'sms' => 0, 'unlicensed' => true );
		}

		$settings = self::settings();
		$now      = current_time( 'mysql' );
		$counts   = array( 'email' => 0, 'sms' => 0 );

		if ( ! empty( $settings['email_enabled'] ) ) {
			$window_end = gmdate( 'Y-m-d H:i:s', strtotime( $now ) + (int) $settings['email_hours'] * HOUR_IN_SECONDS );
			foreach ( ABP_Bookings::get_due_reminders( 'email', $now, $window_end ) as $appointment ) {
				if ( self::send_email_reminder( $appointment ) ) {
					ABP_Bookings::mark_reminder_sent( $appointment->id, 'email' );
					$counts['email']++;
				}
			}
		}

		if ( ! empty( $settings['sms_enabled'] ) && ! empty( $settings['sms_endpoint'] ) ) {
			$window_end = gmdate( 'Y-m-d H:i:s', strtotime( $now ) + (int) $settings['sms_hours'] * HOUR_IN_SECONDS );
			foreach ( ABP_Bookings::get_due_reminders( 'sms', $now, $window_end ) as $appointment ) {
				if ( empty( $appointment->customer_phone ) ) {
					continue;
				}
				if ( self::send_sms_reminder( $appointment, $settings ) ) {
					ABP_Bookings::mark_reminder_sent( $appointment->id, 'sms' );
					$counts['sms']++;
				}
			}
		}

		/**
		 * Fires after reminders have been processed.
		 *
		 * @param array $counts Per-channel counts of reminders sent.
		 */
		do_action( 'abp_reminders_sent', $counts );

		return $counts;
	}

	public static function build_message( $appointment ) {
		/* translators: 1: customer name, 2: service, 3: date, 4: time */
		return trim(
			sprintf(
				__( 'Reminder: you have an appointment%2$s on %3$s at %4$s. Reply to this message if you need to change it.', 'appointment-booking' ),
				$appointment->customer_name,
				$appointment->service ? ' (' . $appointment->service . ')' : '',
				date_i18n( get_option( 'date_format' ), strtotime( $appointment->appointment_date ) ),
				$appointment->appointment_time
			)
		);
	}

	/**
	 * Payment-link suffix for message bodies ('' when not applicable).
	 */
	public static function payment_link_suffix( $appointment ) {
		$pay_link = ABP_Payments::get_after_payment_link( $appointment );
		if ( ! $pay_link ) {
			return '';
		}

		return sprintf(
			/* translators: %s: payment link */
			__( "\n\nPay for your appointment here:\n%s", 'appointment-booking' ),
			$pay_link
		);
	}

	public static function send_email_reminder( $appointment ) {
		if ( empty( $appointment->customer_email ) ) {
			return false;
		}

		$subject = sprintf(
			/* translators: 1: date, 2: time */
			__( 'Reminder: your appointment on %1$s at %2$s', 'appointment-booking' ),
			date_i18n( get_option( 'date_format' ), strtotime( $appointment->appointment_date ) ),
			$appointment->appointment_time
		);

		$message = self::build_message( $appointment ) . "\n\n" .
			sprintf(
				/* translators: %d: appointment id */
				__( 'Reference: #%d', 'appointment-booking' ),
				$appointment->id
			) . "\n\n" .
			get_bloginfo( 'name' );

		$message .= self::payment_link_suffix( $appointment );

		return (bool) wp_mail( $appointment->customer_email, $subject, $message );
	}

	public static function send_sms_reminder( $appointment, $settings = null ) {
		$settings = $settings ?: self::settings();

		if ( empty( $settings['sms_endpoint'] ) || empty( $appointment->customer_phone ) ) {
			return false;
		}

		$text = str_replace(
			array( '{name}', '{phone}', '{message}', '{service}', '{date}', '{time}', '{id}' ),
			array(
				$appointment->customer_name,
				$appointment->customer_phone,
				self::build_message( $appointment ) . self::payment_link_suffix( $appointment ),
				$appointment->service,
				$appointment->appointment_date,
				$appointment->appointment_time,
				$appointment->id,
			),
			$settings['sms_endpoint']
		);

		// If the endpoint is a literal URL with placeholders already substituted
		// (GET style), send it as-is; otherwise POST a JSON body.
		if ( 'get' === strtolower( $settings['sms_method'] ) ) {
			$url = $text;
			$body = null;
			$args = array( 'timeout' => 15, 'headers' => array() );
		} else {
			$url = $settings['sms_endpoint'];
			$args = array(
				'timeout' => 15,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode(
					array(
						$settings['sms_phone_field'] => $appointment->customer_phone,
						$settings['sms_text_field']  => self::build_message( $appointment ),
					)
				),
			);
			if ( ! empty( $settings['sms_token'] ) ) {
				$args['headers']['Authorization'] = 'Bearer ' . $settings['sms_token'];
			}
		}

		// Allow full placeholder substitution in the URL for GET requests.
		$url = str_replace(
			array( '{phone}', '{message}' ),
			array( urlencode( $appointment->customer_phone ), urlencode( self::build_message( $appointment ) ) ),
			$url
		);

		$response = wp_remote_request( $url, $args );

		return ! is_wp_error( $response ) && (int) wp_remote_retrieve_response_code( $response ) < 300;
	}
}