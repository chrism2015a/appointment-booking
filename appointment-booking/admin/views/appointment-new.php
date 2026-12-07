<?php
/**
 * Admin new appointment view: manually create an appointment (e.g. phone bookings).
 *
 * Variables: $err, $services (array), $default_duration (int), $business_hours (array).
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap abp-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Add Appointment', 'appointment-booking' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=abp-appointments' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Back to list', 'appointment-booking' ); ?></a>

	<?php if ( ! empty( $err ) ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $err ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="abp-card" style="max-width: 860px;">
		<?php wp_nonce_field( 'abp_admin_create_appointment' ); ?>
		<input type="hidden" name="action" value="abp_create_appointment" />

		<h2><?php esc_html_e( 'Customer', 'appointment-booking' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="an-name"><?php esc_html_e( 'Name *', 'appointment-booking' ); ?></label></th>
				<td><input type="text" id="an-name" name="customer_name" value="<?php echo esc_attr( $old['customer_name'] ?? '' ); ?>" class="regular-text" required /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-email"><?php esc_html_e( 'Email *', 'appointment-booking' ); ?></label></th>
				<td><input type="email" id="an-email" name="customer_email" value="<?php echo esc_attr( $old['customer_email'] ?? '' ); ?>" class="regular-text" required /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-phone"><?php esc_html_e( 'Phone', 'appointment-booking' ); ?></label></th>
				<td><input type="tel" id="an-phone" name="customer_phone" value="<?php echo esc_attr( $old['customer_phone'] ?? '' ); ?>" /></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Appointment', 'appointment-booking' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="an-date"><?php esc_html_e( 'Date *', 'appointment-booking' ); ?></label></th>
				<td><input type="date" id="an-date" name="appointment_date" value="<?php echo esc_attr( $old['appointment_date'] ?? '' ); ?>" required /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-time"><?php esc_html_e( 'Time *', 'appointment-booking' ); ?></label></th>
				<td>
					<input type="time" id="an-time" name="appointment_time" value="<?php echo esc_attr( $old['appointment_time'] ?? '' ); ?>" step="900" required />
					<p class="description">
						<?php
						/* translators: 1: opening time, 2: closing time */
						echo esc_html( sprintf( __( 'Opening hours: %1$s – %2$s', 'appointment-booking' ), $business_hours['start'], $business_hours['end'] ) );
						?>
					</p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="an-staff"><?php esc_html_e( 'Staff member', 'appointment-booking' ); ?></label></th>
				<td>
					<select id="an-staff" name="staff_id">
						<option value="0"><?php esc_html_e( '— Any / not set —', 'appointment-booking' ); ?></option>
						<?php foreach ( (array) ( $staff ?? array() ) as $member ) : ?>
							<option value="<?php echo (int) $member->id; ?>" <?php selected( (int) ( $old['staff_id'] ?? 0 ), (int) $member->id ); ?>><?php echo esc_html( $member->name ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="an-duration"><?php esc_html_e( 'Duration (minutes)', 'appointment-booking' ); ?></label></th>
				<td><input type="number" id="an-duration" name="duration_minutes" min="5" max="480" step="5" value="<?php echo (int) ( $old['duration_minutes'] ?? $default_duration ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-service"><?php esc_html_e( 'Service', 'appointment-booking' ); ?></label></th>
				<td>
					<?php if ( ! empty( $services ) ) : ?>
						<select id="an-service" name="service" data-durations="<?php echo esc_attr( wp_json_encode( array_combine( array_column( $services, 'name' ), array_column( $services, 'duration_minutes' ) ) ) ); ?>">
							<option value=""><?php esc_html_e( '— None —', 'appointment-booking' ); ?></option>
							<?php foreach ( $services as $service ) : ?>
								<option value="<?php echo esc_attr( $service['name'] ); ?>" <?php selected( $old['service'] ?? '', $service['name'] ); ?>>
									<?php
									/* translators: 1: service name, 2: duration in minutes */
									echo esc_html( sprintf( __( '%1$s (%2$s min)', 'appointment-booking' ), $service['name'], $service['duration_minutes'] ) );
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Selecting a service fills in its duration below.', 'appointment-booking' ); ?></p>
					<?php else : ?>
						<input type="text" id="an-service" name="service" value="<?php echo esc_attr( $old['service'] ?? '' ); ?>" class="regular-text" />
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="an-status"><?php esc_html_e( 'Status', 'appointment-booking' ); ?></label></th>
				<td>
					<select id="an-status" name="status">
						<?php foreach ( ABP_Bookings::STATUSES as $s ) : ?>
							<option value="<?php echo esc_attr( $s ); ?>" <?php selected( $old['status'] ?? 'confirmed', $s ); ?>><?php echo esc_html( ucfirst( str_replace( '_', ' ', $s ) ) ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Manually added appointments block the time slot when pending or confirmed.', 'appointment-booking' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="an-message"><?php esc_html_e( 'Notes / message', 'appointment-booking' ); ?></label></th>
				<td><textarea id="an-message" name="message" rows="3" class="large-text"><?php echo esc_textarea( $old['message'] ?? '' ); ?></textarea></td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Address (optional)', 'appointment-booking' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="an-addr1"><?php esc_html_e( 'Address Line 1', 'appointment-booking' ); ?></label></th>
				<td><input type="text" id="an-addr1" name="address_line1" value="<?php echo esc_attr( $old['address_line1'] ?? '' ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-addr2"><?php esc_html_e( 'Address Line 2', 'appointment-booking' ); ?></label></th>
				<td><input type="text" id="an-addr2" name="address_line2" value="<?php echo esc_attr( $old['address_line2'] ?? '' ); ?>" class="regular-text" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-city"><?php esc_html_e( 'City', 'appointment-booking' ); ?></label></th>
				<td><input type="text" id="an-city" name="city" value="<?php echo esc_attr( $old['city'] ?? '' ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-state"><?php esc_html_e( 'State / County', 'appointment-booking' ); ?></label></th>
				<td><input type="text" id="an-state" name="state" value="<?php echo esc_attr( $old['state'] ?? '' ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-postal"><?php esc_html_e( 'Postal Code', 'appointment-booking' ); ?></label></th>
				<td><input type="text" id="an-postal" name="postal_code" value="<?php echo esc_attr( $old['postal_code'] ?? '' ); ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="an-country"><?php esc_html_e( 'Country', 'appointment-booking' ); ?></label></th>
				<td><input type="text" id="an-country" name="country" value="<?php echo esc_attr( $old['country'] ?? '' ); ?>" /></td>
			</tr>
		</table>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Add Appointment', 'appointment-booking' ); ?></button>
			<?php if ( ! empty( $old ) ) : ?>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=abp-appointment-new' ) ); ?>"><?php esc_html_e( 'Clear', 'appointment-booking' ); ?></a>
			<?php endif; ?>
		</p>
	</form>
</div>
<script>
(function () {
	'use strict';
	var sel = document.getElementById('an-service');
	var dur = document.getElementById('an-duration');
	if (!sel || !dur) { return; }
	var durations = {};
	try { durations = JSON.parse(sel.getAttribute('data-durations') || '{}'); } catch (e) { return; }
	sel.addEventListener('change', function () {
		if (durations[sel.value]) { dur.value = durations[sel.value]; }
	});
})();
</script>