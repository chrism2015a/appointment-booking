<?php
/**
 * License key validation against the Mottershead IT license store.
 *
 * Ported from the Bambuddy Live Print license checker following the pattern
 * documented in LICENSING.md (WooCommerce License Manager contract):
 *
 * - `domain` is sent ONLY when the site owner deliberately activates, so
 *   re-checks never burn activation slots.
 * - The result is cached for 24h; page loads cost nothing.
 * - A cron re-check runs daily (and re-queues itself) so revocations are
 *   noticed even on quiet sites.
 * - Only a transport failure earns the 7-day grace window. A definite "no"
 *   from the store (revoked, expired, activation limit) stops the plugin
 *   immediately.
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ABP_License {

	/** License store. Fixed constant — never configurable, so a site cannot self-approve. */
	const LICENSE_SERVER = 'https://mottershead.it';

	/** Validate route on the license store. */
	const VALIDATE_ROUTE = '/wp-json/wclm/v1/validate';

	/** Product slug on the license store. */
	const PRODUCT_SLUG = 'appointment-booking';

	/** Option holding the stored license state. */
	const OPTION = 'abp_license';

	/** Cache lifetime for a successful check, in seconds. */
	const CACHE_TTL = DAY_IN_SECONDS;

	/** Grace period after a transport failure, measured from the last success. */
	const GRACE_PERIOD = 7 * DAY_IN_SECONDS;

	/** Interval between scheduled re-checks (24 hours). */
	const RECHECK_INTERVAL = DAY_IN_SECONDS;

	/** Cron hook for the daily re-check. */
	const CRON_HOOK = 'abp_license_recheck';

	/**
	 * The license store host (for sanity checks).
	 */
	private static function server_host() {
		return (string) wp_parse_url( self::LICENSE_SERVER, PHP_URL_HOST );
	}

	/**
	 * This site's domain (host only).
	 */
	public static function site_domain() {
		$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		return $host ? $host : '';
	}

	/**
	 * Stored state with defaults.
	 */
	public static function state() {
		$defaults = array(
			'key'            => '',
			'status'         => '',
			'expires'        => '',
			'is_lifetime'    => false,
			'checked_at'     => 0,
			'last_success_at' => 0,
			'last_error'     => '',
		);
		return wp_parse_args( (array) get_option( self::OPTION, array() ), $defaults );
	}

	/**
	 * Whether a key has been entered.
	 */
	public static function has_key() {
		$s = self::state();
		return '' !== (string) $s['key'];
	}

	/**
	 * Masked key for display (e.g. "WLM-…-MNOP"). The full key is never echoed.
	 */
	public static function masked_key() {
		$s = self::state();
		$key = (string) $s['key'];
		if ( '' === $key ) {
			return '';
		}
		$tail = substr( $key, -4 );
		return 'WLM-...-' . $tail;
	}

	/**
	 * Whether the cached success is still fresh (no network call needed).
	 */
	private static function cache_is_fresh( array $s ) {
		return $s['checked_at'] && ( time() - (int) $s['checked_at'] ) < self::CACHE_TTL;
	}

	/**
	 * Whether we are inside the transport-failure grace window, measured from
	 * the last successful check. record_failure() never touches last_success_at.
	 */
	private static function within_grace( array $s ) {
		return $s['last_success_at'] && ( time() - (int) $s['last_success_at'] ) < self::GRACE_PERIOD;
	}

	/**
	 * Is this site licensed and allowed to use the plugin's booking features?
	 *
	 * @param bool $force Skip the fresh-cache shortcut and hit the store.
	 * @return bool
	 */
	public static function is_licensed( $force = false ) {
		$s = self::state();
		$key = (string) $s['key'];
		if ( '' === $key ) {
			return false; // No key: no network call.
		}

		if ( ! $force && 'valid' === $s['status'] && self::cache_is_fresh( $s ) ) {
			return true; // No network call.
		}

		$result = self::check( $key, false );

		if ( is_wp_error( $result ) ) {
			// Only a transport problem earns the grace period. A definite "no"
			// from the store is an answer, not an outage.
			if ( 'error' === $result->get_error_code()
				&& 'valid' === $s['status']
				&& self::within_grace( $s ) ) {
				return true;
			}
			self::record_failure( $result->get_error_message() );
			return false;
		}

		if ( 'valid' !== (string) $result['status'] ) {
			self::record_failure( (string) ( $result['message'] ?? $result['status'] ), (string) $result['status'] );
			return false;
		}

		self::record_success( $result );
		return true;
	}

	/**
	 * Validate a key against the license store.
	 *
	 * @param string $key         License key.
	 * @param bool   $claim_slot  Whether to send `domain` (registers an
	 *                          activation). True only for deliberate activation.
	 * @return array|WP_Error Decoded response or transport error.
	 */
	public static function check( $key, $claim_slot = false ) {
		$key = trim( (string) $key );
		if ( '' === $key ) {
			return new WP_Error( 'error', __( 'Empty license key.', 'appointment-booking' ) );
		}

		$args = array(
			'license_key' => $key,
			// Only claim a slot when the user is deliberately activating.
			'domain'      => $claim_slot ? self::site_domain() : '',
		);

		$url = add_query_arg( $args, self::LICENSE_SERVER . self::VALIDATE_ROUTE );
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'error', $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		if ( 200 !== $code || ! is_array( $body ) ) {
			// Non-200 or unparseable: treat as transport failure, not an answer.
			return new WP_Error( 'error', sprintf( /* translators: %d: HTTP status code */ __( 'License store returned HTTP %d.', 'appointment-booking' ), $code ) );
		}

		if ( empty( $body['success'] ) ) {
			$raw = (string) ( $body['code'] ?? 'not_found' );
			$known = array( 'not_found', 'inactive', 'revoked', 'expired', 'activation_limit', 'product_mismatch' );
			$codeOut = in_array( $raw, $known, true ) ? $raw : 'not_found'; // Never trust an unknown string.
			return array(
				'status'  => 'invalid',
				'code'    => $codeOut,
				'message' => (string) ( $body['message'] ?? __( 'License could not be validated.', 'appointment-booking' ) ),
			);
		}

		$data = (array) ( $body['data'] ?? array() );
		$status = (string) ( $data['status'] ?? 'invalid' );
		if ( 'valid' !== $status ) {
			return array(
				'status'  => $status,
				'code'    => $status,
				'message' => (string) ( $body['message'] ?? __( 'License is not valid.', 'appointment-booking' ) ),
			);
		}

		return array(
			'status'      => 'valid',
			'expires'     => (string) ( $data['expires'] ?? '' ),
			'is_lifetime' => ! empty( $data['is_lifetime'] ),
		);
	}

	/**
	 * Persist a successful check.
	 */
	private static function record_success( array $result ) {
		update_option(
			self::OPTION,
			array(
				'key'             => (string) self::state()['key'],
				'status'          => 'valid',
				'expires'         => (string) $result['expires'],
				'is_lifetime'     => (bool) $result['is_lifetime'],
				'checked_at'      => time(),
				'last_success_at' => time(),
				'last_error'      => '',
			),
			false
		);
	}

	/**
	 * Persist a failure. Deliberately leaves last_success_at untouched so a
	 * flapping store can never extend the grace window.
	 */
	private static function record_failure( $message, $status = '' ) {
		$s = self::state();
		update_option(
			self::OPTION,
			array(
				'key'             => (string) $s['key'],
				'status'          => '' !== $status ? $status : (string) $s['status'],
				'expires'         => (string) $s['expires'],
				'is_lifetime'     => (bool) $s['is_lifetime'],
				'checked_at'      => time(),
				'last_success_at' => (int) $s['last_success_at'],
				'last_error'      => (string) $message,
			),
			false
		);
	}

	/**
	 * Deliberate activation from the admin: validate AND send domain to claim
	 * a slot. Returns the outcome array from check().
	 *
	 * @param string $key Raw key from the form.
	 * @return array|WP_Error
	 */
	public static function activate( $key ) {
		$key = trim( sanitize_text_field( (string) $key ) );

		// Store the key first so a transport failure during activation still
		// keeps it entered (and the next check can succeed or grace applies).
		update_option(
			self::OPTION,
			array(
				'key'             => $key,
				'status'          => '',
				'expires'         => '',
				'is_lifetime'     => false,
				'checked_at'      => 0,
				'last_success_at' => (int) self::state()['last_success_at'],
				'last_error'      => '',
			),
			false
		);

		if ( '' === $key ) {
			return new WP_Error( 'empty', __( 'Please enter a license key.', 'appointment-booking' ) );
		}

		$result = self::check( $key, true );

		if ( is_wp_error( $result ) ) {
			self::record_failure( $result->get_error_message() );
			return $result;
		}

		if ( 'valid' === (string) $result['status'] ) {
			self::record_success( $result );
			return $result;
		}

		self::record_failure( (string) $result['message'], (string) $result['status'] );
		return $result;
	}

	/**
	 * Deactivate: forget everything about the license.
	 */
	public static function deactivate() {
		delete_option( self::OPTION );
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * When the license last validated successfully (0 = never).
	 */
	public static function last_checked_at() {
		$s = self::state();
		return (int) $s['last_success_at'];
	}

	/**
	 * Wire the daily re-check. 'wp' does not fire in admin, so queue from both.
	 */
	public static function init_cron() {
		add_action( 'admin_init', array( __CLASS__, 'schedule_recheck' ) );
		add_action( 'wp', array( __CLASS__, 'schedule_recheck' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'recheck_license' ) );
	}

	/**
	 * Ensure the re-check event is queued.
	 */
	public static function schedule_recheck() {
		if ( ! self::has_key() ) {
			return;
		}
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_single_event( time() + self::RECHECK_INTERVAL, self::CRON_HOOK );
		}
	}

	/**
	 * Cron callback: force a real re-check (never sends domain, so no slot is
	 * burned) and re-queue. wp_schedule_single_event fires ONCE — without the
	 * re-queue the check silently stops after one day.
	 */
	public static function recheck_license() {
		self::is_licensed( true );
		wp_clear_scheduled_hook( self::CRON_HOOK );
		if ( self::has_key() ) {
			wp_schedule_single_event( time() + self::RECHECK_INTERVAL, self::CRON_HOOK );
		}
	}

	/**
	 * Gate helper: return a wp_die()/JSON-friendly message when not licensed.
	 */
	public static function gate_message() {
		return __( 'This site is not licensed. Enter a valid license key under Appointments → Settings to enable booking.', 'appointment-booking' );
	}
}
