<?php
/**
 * Admin settings view.
 *
 * Variables: $services (array), $duration (int), $notify (string), $shortcodes (string), $msg.
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$auto_shortcode = sprintf( '[abp_booking_form%s%s]', $services ? ' services="' . esc_attr( implode( ', ', $services ) ) . '"' : '', $duration ? ' duration="' . (int) $duration . '"' : '' );
?>
<div class="wrap abp-wrap">
	<h1><?php esc_html_e( 'Booking Settings', 'appointment-booking' ); ?></h1>

	<?php if ( $msg ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'abp_admin_settings' ); ?>
		<input type="hidden" name="action" value="abp_save_settings" />

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="abp-services"><?php esc_html_e( 'Services', 'appointment-booking' ); ?></label></th>
				<td>
					<textarea id="abp-services" name="abp_services" rows="6" class="large-text" placeholder="<?php esc_attr_e( "One service per line, e.g.\nHaircut\nColour consultation", 'appointment-booking' ); ?>"><?php echo esc_textarea( implode( "\n", $services ) ); ?></textarea>
					<p class="description"><?php esc_html_e( 'Optional. Shown as a dropdown on the booking form.', 'appointment-booking' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="abp-duration"><?php esc_html_e( 'Default duration (minutes)', 'appointment-booking' ); ?></label></th>
				<td><input type="number" id="abp-duration" name="abp_default_duration" min="5" max="480" step="5" value="<?php echo (int) $duration; ?>" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="abp-notify"><?php esc_html_e( 'Notification email', 'appointment-booking' ); ?></label></th>
				<td>
					<input type="email" id="abp-notify" name="abp_notify_email" value="<?php echo esc_attr( $notify ); ?>" class="regular-text" />
					<p class="description"><?php esc_html_e( 'Reserved for future admin notification emails. Customers already receive a confirmation.', 'appointment-booking' ); ?></p>
				</td>
			</tr>
		</table>

		<h2><?php esc_html_e( 'Shortcode', 'appointment-booking' ); ?></h2>
		<p><?php esc_html_e( 'Add the booking form to any page or post with this shortcode:', 'appointment-booking' ); ?></p>
		<p><input type="text" readonly="readonly" class="large-text code" value="<?php echo esc_attr( $auto_shortcode ); ?>" onclick="this.select();" /></p>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'appointment-booking' ); ?></button>
		</p>
	</form>
</div>