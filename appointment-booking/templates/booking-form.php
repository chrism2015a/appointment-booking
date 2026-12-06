<?php
/**
 * Frontend booking form template.
 *
 * Available variables: $atts (with title, duration, collect_address), $services (array).
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$collect_address = 'yes' === $atts['collect_address'];
?>
<div class="abp-booking-form" data-duration="<?php echo esc_attr( $atts['duration'] ); ?>">
	<h3 class="abp-title"><?php echo esc_html( $atts['title'] ); ?></h3>

	<div class="abp-messages" aria-live="polite"></div>

	<form class="abp-form" method="post" novalidate>
		<?php wp_nonce_field( 'abp_booking', 'abp_nonce' ); ?>
		<input type="hidden" name="action" value="abp_book_appointment" />

		<div class="abp-field-row">
			<div class="abp-field">
				<label for="abp-name"><?php esc_html_e( 'Full Name *', 'appointment-booking' ); ?></label>
				<input type="text" id="abp-name" name="customer_name" required />
			</div>
			<div class="abp-field">
				<label for="abp-email"><?php esc_html_e( 'Email *', 'appointment-booking' ); ?></label>
				<input type="email" id="abp-email" name="customer_email" required />
			</div>
		</div>

		<div class="abp-field-row">
			<div class="abp-field">
				<label for="abp-phone"><?php esc_html_e( 'Phone', 'appointment-booking' ); ?></label>
				<input type="tel" id="abp-phone" name="customer_phone" />
			</div>
			<?php if ( ! empty( $services ) ) : ?>
				<div class="abp-field">
					<label for="abp-service"><?php esc_html_e( 'Service', 'appointment-booking' ); ?></label>
					<select id="abp-service" name="service">
						<?php foreach ( $services as $service ) : ?>
							<option value="<?php echo esc_attr( $service ); ?>"><?php echo esc_html( $service ); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
		</div>

		<div class="abp-field-row">
			<div class="abp-field">
				<label for="abp-date"><?php esc_html_e( 'Preferred Date *', 'appointment-booking' ); ?></label>
				<input type="date" id="abp-date" name="appointment_date" required
					min="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" />
			</div>
			<div class="abp-field">
				<label for="abp-time"><?php esc_html_e( 'Preferred Time *', 'appointment-booking' ); ?></label>
				<input type="time" id="abp-time" name="appointment_time" required
					step="900" value="09:00" />
			</div>
		</div>

		<?php if ( $collect_address ) : ?>
			<fieldset class="abp-address">
				<legend><?php esc_html_e( 'Address (optional)', 'appointment-booking' ); ?></legend>
				<div class="abp-field-row">
					<div class="abp-field">
						<label for="abp-address1"><?php esc_html_e( 'Address Line 1', 'appointment-booking' ); ?></label>
						<input type="text" id="abp-address1" name="address_line1" />
					</div>
					<div class="abp-field">
						<label for="abp-address2"><?php esc_html_e( 'Address Line 2', 'appointment-booking' ); ?></label>
						<input type="text" id="abp-address2" name="address_line2" />
					</div>
				</div>
				<div class="abp-field-row">
					<div class="abp-field">
						<label for="abp-city"><?php esc_html_e( 'City', 'appointment-booking' ); ?></label>
						<input type="text" id="abp-city" name="city" />
					</div>
					<div class="abp-field">
						<label for="abp-state"><?php esc_html_e( 'State / County', 'appointment-booking' ); ?></label>
						<input type="text" id="abp-state" name="state" />
					</div>
				</div>
				<div class="abp-field-row">
					<div class="abp-field">
						<label for="abp-postal"><?php esc_html_e( 'Postal Code', 'appointment-booking' ); ?></label>
						<input type="text" id="abp-postal" name="postal_code" />
					</div>
					<div class="abp-field">
						<label for="abp-country"><?php esc_html_e( 'Country', 'appointment-booking' ); ?></label>
						<input type="text" id="abp-country" name="country" />
					</div>
				</div>
			</fieldset>
		<?php endif; ?>

		<div class="abp-field">
			<label for="abp-message"><?php esc_html_e( 'Notes / Message', 'appointment-booking' ); ?></label>
			<textarea id="abp-message" name="message" rows="4"></textarea>
		</div>

		<p class="abp-submit-wrap">
			<button type="submit" class="abp-submit"><?php esc_html_e( 'Book Appointment', 'appointment-booking' ); ?></button>
		</p>
	</form>
</div>