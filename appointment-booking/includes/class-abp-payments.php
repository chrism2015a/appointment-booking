<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce payment integration.
 *
 * When WooCommerce is active and payments are enabled in settings, each
 * service can carry a price. Checkout creates a pending WooCommerce order
 * for the booking and only confirms the appointment once payment completes.
 * Refunded orders cancel the appointment.
 */
class ABP_Payments {

	const META_APPOINTMENT_ID = '_abp_appointment_id';
	const META_SERVICE        = '_abp_service';

	public static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	public static function settings() {
		$defaults = array(
			'enabled'        => 0,
			'require_payment' => 0,
			'default_product' => 0,
		);
		return wp_parse_args( (array) get_option( 'abp_payments', array() ), $defaults );
	}

	/**
	 * Resolve the WooCommerce product ID and unit price for a service.
	 *
	 * Priority: per-service product mapping > default product > 0 (free).
	 */
	public static function get_product_for_service( $service_name ) {
		$settings = self::settings();

		$map = (array) get_option( 'abp_service_products', array() );
		$product_id = 0;

		foreach ( $map as $entry ) {
			if ( 0 === strcasecmp( trim( $entry['service'] ?? '' ), (string) $service_name ) ) {
				$product_id = absint( $entry['product_id'] ?? 0 );
				break;
			}
		}

		if ( ! $product_id ) {
			$product_id = absint( $settings['default_product'] );
		}

		return $product_id;
	}

	/**
	 * Price for a booking, in the store currency. Returns 0.0 for free.
	 */
	public static function get_price( $service_name, $product_id = 0 ) {
		if ( ! self::is_woocommerce_active() || ! $product_id ) {
			return 0.0;
		}

		$price = get_post_meta( $product_id, '_price', true );
		return $price ? (float) $price : 0.0;
	}

	/**
	 * Whether this booking requires payment.
	 */
	public static function booking_requires_payment( $service_name ) {
		if ( ! self::is_woocommerce_active() ) {
			return false;
		}

		$settings = self::settings();
		if ( empty( $settings['enabled'] ) ) {
			return false;
		}

		return self::get_price( $service_name, self::get_product_for_service( $service_name ) ) > 0;
	}

	/**
	 * Create a pending WooCommerce order for an appointment.
	 * Returns the order ID or 0 on failure.
	 */
	public static function create_order( $appointment ) {
		if ( ! self::is_woocommerce_active() || ! function_exists( 'WC' ) ) {
			return 0;
		}

		$product_id = self::get_product_for_service( $appointment->service );
		$price      = self::get_price( $appointment->service, $product_id );

		if ( ! $product_id || $price <= 0 ) {
			return 0;
		}

		$order = wc_create_order(
			array(
				'status'      => 'pending',
				'customer_id' => 0,
				'created_via' => 'appointment-booking',
			)
		);

		if ( is_wp_error( $order ) ) {
			return 0;
		}

		// Attach the product. Virtual/downloadable assumed for services.
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return 0;
		}

		$item = new WC_Order_Item_Product();
		$item->set_product( $product );
		$item->set_quantity( 1 );
		$item->set_total( wc_price( $price ) );
		$order->add_item( $item );

		// Customer details.
		$order->set_billing_email( $appointment->customer_email );
		$order->set_billing_first_name( $appointment->customer_name );
		if ( ! empty( $appointment->customer_phone ) ) {
			$order->set_billing_phone( $appointment->customer_phone );
		}

		$address = array_filter(
			array(
				'address_1' => $appointment->address_line1 ?? '',
				'address_2' => $appointment->address_line2 ?? '',
				'city'      => $appointment->city ?? '',
				'state'     => $appointment->state ?? '',
				'postcode'  => $appointment->postal_code ?? '',
				'country'   => $appointment->country ?? '',
			)
		);
		if ( $address ) {
			$order->set_billing_address( $address );
		}

		$order->set_payment_method( 'appointment-booking' );
		$order->set_payment_method_title( __( 'Appointment Booking', 'appointment-booking' ) );

		$order->update_meta_data( self::META_APPOINTMENT_ID, $appointment->id );
		$order->update_meta_data( self::META_SERVICE, $appointment->service );
		$order->save();

		return $order->get_id();
	}

	/**
	 * Find the WooCommerce order linked to an appointment.
	 */
	public static function get_order_for_appointment( $appointment_id ) {
		if ( ! self::is_woocommerce_active() ) {
			return null;
		}

		$orders = wc_get_orders(
			array(
				'limit'        => 1,
				'meta_key'     => self::META_APPOINTMENT_ID,
				'meta_value'   => absint( $appointment_id ),
				'type'         => 'shop_order',
				'return'       => 'ids',
			)
		);

		return $orders ? wc_get_order( reset( $orders ) ) : null;
	}

	/**
	 * Checkout URL for an order (used to redirect the customer to pay).
	 */
	public static function get_checkout_url( $order ) {
		if ( ! $order || ! is_object( $order ) ) {
			return '';
		}
		return $order->get_checkout_payment_url();
	}

	/**
	 * Confirm the appointment when its order is paid.
	 */
	public static function confirm_appointment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$appointment_id = (int) $order->get_meta( self::META_APPOINTMENT_ID );
		if ( ! $appointment_id ) {
			return;
		}

		$appointment = ABP_Bookings::get_appointment( $appointment_id );
		if ( $appointment && 'pending' === $appointment->status ) {
			ABP_Bookings::update_appointment(
				$appointment_id,
				array(
					'status'             => 'confirmed',
					'payment_status'     => 'paid',
					'payment_order_id'   => $order_id,
				)
			);
		}
	}

	/**
	 * Cancel the appointment when its order is refunded.
	 */
	public static function cancel_appointment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}

		$appointment_id = (int) $order->get_meta( self::META_APPOINTMENT_ID );
		if ( ! $appointment_id ) {
			return;
		}

		$appointment = ABP_Bookings::get_appointment( $appointment_id );
		if ( $appointment && ! in_array( $appointment->status, array( 'cancelled', 'completed' ), true ) ) {
			ABP_Bookings::update_appointment(
				$appointment_id,
				array(
					'status'         => 'cancelled',
					'payment_status' => 'refunded',
				)
			);
		}
	}

	/**
	 * Register WooCommerce webhook-style handlers.
	 */
	public static function init_hooks() {
		if ( ! self::is_woocommerce_active() ) {
			return;
		}

		add_action( 'woocommerce_order_status_pending_to_processing', array( __CLASS__, 'confirm_appointment' ) );
		add_action( 'woocommerce_order_status_pending_to_completed', array( __CLASS__, 'confirm_appointment' ) );
		add_action( 'woocommerce_order_status_refunded', array( __CLASS__, 'cancel_appointment' ) );
	}
}