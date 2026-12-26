<?php
/**
 * Admin settings view.
 *
 * Variables: $services (array), $duration (int), $notify (string), $shortcodes (string), $msg, $hours (array), $reminders (array), $payments (array), $wc_products (array).
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$day_options = array(
	1 => __( 'Monday', 'appointment-booking' ),
	2 => __( 'Tuesday', 'appointment-booking' ),
	3 => __( 'Wednesday', 'appointment-booking' ),
	4 => __( 'Thursday', 'appointment-booking' ),
	5 => __( 'Friday', 'appointment-booking' ),
	6 => __( 'Saturday', 'appointment-booking' ),
	0 => __( 'Sunday', 'appointment-booking' ),
);

$auto_shortcode = sprintf( '[abp_booking_form%s%s]', $services ? ' services="' . esc_attr( implode( ', ', $services ) ) . '"' : '', $duration ? ' duration="' . (int) $duration . '"' : '' );
?>
<div class="wrap abp-wrap">
	<h1><?php esc_html_e( 'Booking Settings', 'appointment-booking' ); ?></h1>

	<?php if ( $msg ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
	<?php endif; ?>

	<?php
	// License status notices. The key is never echoed — only the masked form.
	$lic_notices = array(
		'activated'  => array( 'success', __( 'License activated. Thank you for using Appointment Booking by Mottershead IT Services.', 'appointment-booking' ) ),
		'deactivated'=> array( 'info', __( 'License deactivated on this site. Booking features are disabled until you activate a key.', 'appointment-booking' ) ),
		'rechecked'  => array( 'info', __( 'License re-checked against the license store.', 'appointment-booking' ) ),
		'error'      => array( 'error', __( 'Could not reach the license store. The license will be re-checked automatically; existing valid licenses keep working for a short grace period.', 'appointment-booking' ) ),
		'not_found'  => array( 'error', __( 'That license key was not found on the license store.', 'appointment-booking' ) ),
		'inactive'   => array( 'error', __( 'That license key is inactive.', 'appointment-booking' ) ),
		'revoked'    => array( 'error', __( 'That license key has been revoked. Please contact Mottershead IT Services.', 'appointment-booking' ) ),
		'expired'    => array( 'error', __( 'That license key has expired. Please renew it with Mottershead IT Services.', 'appointment-booking' ) ),
		'activation_limit' => array( 'error', __( 'This license key has reached its activation limit. Please deactivate it on another site or contact Mottershead IT Services.', 'appointment-booking' ) ),
		'product_mismatch' => array( 'error', __( 'This license key does not belong to the Appointment Booking product.', 'appointment-booking' ) ),
		'invalid'    => array( 'error', __( 'That license key is not valid.', 'appointment-booking' ) ),
	);
	if ( isset( $lic_notices[ $lic_msg ] ) ) {
		list( $lic_class, $lic_text ) = $lic_notices[ $lic_msg ];
		echo '<div class="notice notice-' . esc_attr( $lic_class ) . ' is-dismissible"><p>' . esc_html( $lic_text ) . '</p></div>';
	}
	?>

	<h2><?php esc_html_e( 'License', 'appointment-booking' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Appointment Booking is licensed per site by Mottershead IT Services. Enter your license key to enable booking on this site.', 'appointment-booking' ); ?></p>

	<table class="form-table" role="presentation">
		<tr>
			<th scope="row"><?php esc_html_e( 'Status', 'appointment-booking' ); ?></th>
			<td>
				<?php if ( ! ABP_License::has_key() ) : ?>
					<strong style="color:#d63638;"><?php esc_html_e( 'Not licensed', 'appointment-booking' ); ?></strong>
					<?php esc_html_e( '— booking is disabled until a license key is activated.', 'appointment-booking' ); ?>
				<?php elseif ( ABP_License::is_licensed() ) : ?>
					<strong style="color:#00a32a;"><?php esc_html_e( 'Licensed', 'appointment-booking' ); ?></strong>
					<?php if ( ! empty( $license['is_lifetime'] ) ) : ?>
						<?php esc_html_e( '(lifetime)', 'appointment-booking' ); ?>
					<?php elseif ( ! empty( $license['expires'] ) ) : ?>
						<?php
						/* translators: %s: expiry date */
						echo ' ' . esc_html( sprintf( __( '(expires %s)', 'appointment-booking' ), $license['expires'] ) );
						?>
					<?php endif; ?>
					<?php if ( ABP_License::last_checked_at() ) : ?>
						<p class="description">
							<?php
							/* translators: %s: human-readable time diff */
							echo esc_html( sprintf( __( 'Last verified %s.', 'appointment-booking' ), human_time_diff( ABP_License::last_checked_at(), time() ) . ' ' . __( 'ago', 'appointment-booking' ) ) );
							?>
						</p>
					<?php endif; ?>
				<?php else : ?>
					<strong style="color:#d63638;"><?php esc_html_e( 'Not licensed', 'appointment-booking' ); ?></strong>
					<?php if ( ! empty( $license['last_error'] ) ) : ?>
						<p class="description"><?php echo esc_html( $license['last_error'] ); ?></p>
					<?php endif; ?>
				<?php endif; ?>
			</td>
		</tr>
		<?php if ( ABP_License::has_key() ) : ?>
		<tr>
			<th scope="row"><?php esc_html_e( 'License key', 'appointment-booking' ); ?></th>
			<td>
				<code><?php echo esc_html( ABP_License::masked_key() ); ?></code>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block; margin-left:8px;">
					<?php wp_nonce_field( 'abp_admin_license' ); ?>
					<input type="hidden" name="action" value="abp_license_recheck" />
					<button type="submit" class="button"><?php esc_html_e( 'Re-check now', 'appointment-booking' ); ?></button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block; margin-left:4px;" onsubmit="return confirm('<?php echo esc_js( __( 'Deactivate this license on this site? Booking will stop working until a key is activated again.', 'appointment-booking' ) ); ?>');">
					<?php wp_nonce_field( 'abp_admin_license' ); ?>
					<input type="hidden" name="action" value="abp_license_deactivate" />
					<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Deactivate', 'appointment-booking' ); ?></button>
				</form>
			</td>
		</tr>
		<?php endif; ?>
	</table>

	<?php if ( ! ABP_License::has_key() ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php wp_nonce_field( 'abp_admin_license' ); ?>
			<input type="hidden" name="action" value="abp_license_activate" />
			<p>
				<label for="abp-license-key-activate" style="font-weight:600;"><?php esc_html_e( 'License key', 'appointment-booking' ); ?></label><br />
				<input type="text" id="abp-license-key-activate" name="abp_license_key" value="" class="regular-text" placeholder="WLM-XXXX-XXXX-XXXX-XXXX" autocomplete="off" required />
				<span class="description"><?php esc_html_e( 'Activating registers this site with the license store. Re-checks never use up additional activations.', 'appointment-booking' ); ?></span>
			</p>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Activate license', 'appointment-booking' ); ?></button></p>
		</form>
	<?php endif; ?>

	<hr />

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'abp_admin_settings' ); ?>
		<input type="hidden" name="action" value="abp_save_settings" />

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="abp-mode"><?php esc_html_e( 'Booking type', 'appointment-booking' ); ?></label></th>
				<td>
					<select id="abp-mode" name="abp_mode">
						<option value="appointments" <?php selected( $mode, 'appointments' ); ?>><?php esc_html_e( 'Appointments / services (salons, clinics, barbers…)', 'appointment-booking' ); ?></option>
						<option value="rooms" <?php selected( $mode, 'rooms' ); ?>><?php esc_html_e( 'Rooms (hotels, guest houses)', 'appointment-booking' ); ?></option>
						<option value="meeting" <?php selected( $mode, 'meeting' ); ?>><?php esc_html_e( 'Meeting rooms (offices, co-working, conference venues)', 'appointment-booking' ); ?></option>
						<option value="equipment" <?php selected( $mode, 'equipment' ); ?>><?php esc_html_e( 'Equipment hire', 'appointment-booking' ); ?></option>
					</select>
					<p class="description"><?php esc_html_e( 'What your business books out. This changes the wording across the booking form, admin screens and emails — e.g. customers pick a "Room" instead of a "Service". Staff and availability rules work the same in every mode.', 'appointment-booking' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="abp-services"><?php echo esc_html( ABP_Bookings::entity_label_plural() ); ?></label></th>
				<td>
					<textarea id="abp-services" name="abp_services" rows="8" class="large-text" placeholder="<?php echo esc_attr( ABP_Bookings::services_placeholder() ); ?>"><?php echo esc_textarea( implode( "\n", $services ) ); ?></textarea>
					<p class="description"><?php echo esc_html( ABP_Bookings::services_description() ); ?></p>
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

		<h2><?php esc_html_e( 'Business Hours &amp; Availability', 'appointment-booking' ); ?></h2>
		<p class="description"><?php esc_html_e( 'These control which days appear selectable on the booking calendar and which time slots customers can pick.', 'appointment-booking' ); ?></p>

		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="abp-open"><?php esc_html_e( 'Opening time', 'appointment-booking' ); ?></label></th>
				<td><input type="time" id="abp-open" name="abp_open" value="<?php echo esc_attr( $hours['start'] ); ?>" step="900" /></td>
			</tr>
			<tr>
				<th scope="row"><label for="abp-close"><?php esc_html_e( 'Closing time', 'appointment-booking' ); ?></label></th>
				<td><input type="time" id="abp-close" name="abp_close" value="<?php echo esc_attr( $hours['end'] ); ?>" step="900" /></td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Opening days', 'appointment-booking' ); ?></th>
				<td>
					<fieldset>
						<?php foreach ( $day_options as $dow => $label ) : ?>
							<label style="margin-right:14px; display:inline-block;">
								<input type="checkbox" name="abp_open_days[]" value="<?php echo (int) $dow; ?>"
									<?php checked( in_array( $dow, array_map( 'intval', (array) $hours['days'] ), true ) ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</fieldset>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="abp-slot-minutes"><?php esc_html_e( 'Slot length (minutes)', 'appointment-booking' ); ?></label></th>
				<td>
					<select id="abp-slot-minutes" name="abp_slot_minutes">
						<?php foreach ( array( 15, 20, 30, 45, 60, 90, 120 ) as $opt ) : ?>
							<option value="<?php echo (int) $opt; ?>" <?php selected( (int) $hours['slot_minutes'], $opt ); ?>><?php echo (int) $opt; ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Interval between bookable time slots shown to customers.', 'appointment-booking' ); ?></p>
				</td>
			</tr>
		</table>

		                <h2><?php esc_html_e( 'Reminders', 'appointment-booking' ); ?></h2>
                <p class="description">
                        <?php esc_html_e( 'Confirmed appointments are reminded automatically. A daily background job checks for appointments starting soon and sends the reminder once.', 'appointment-booking' ); ?>
                </p>

                <table class="form-table" role="presentation">
                        <tr>
                                <th scope="row"><?php esc_html_e( 'Email reminders', 'appointment-booking' ); ?></th>
                                <td>
                                        <label>
                                                <input type="checkbox" name="abp_reminder_email" value="1" <?php checked( ! empty( $reminders['email_enabled'] ) ); ?> />
                                                <?php esc_html_e( 'Send email reminders before confirmed appointments', 'appointment-booking' ); ?>
                                        </label>
                                        <p class="description">
                                                <?php esc_html_e( 'Send how far in advance?', 'appointment-booking' ); ?>
                                                <input type="number" name="abp_reminder_email_hours" min="1" max="168" value="<?php echo (int) $reminders['email_hours']; ?>" style="width:70px;" /> <?php esc_html_e( 'hours before', 'appointment-booking' ); ?>
                                        </p>
                                </td>
                        </tr>
                        <tr>
                                <th scope="row"><?php esc_html_e( 'SMS / WhatsApp reminders', 'appointment-booking' ); ?></th>
                                <td>
                                        <label>
                                                <input type="checkbox" name="abp_reminder_sms" value="1" <?php checked( ! empty( $reminders['sms_enabled'] ) ); ?> />
                                                <?php esc_html_e( 'Send SMS/WhatsApp reminders before confirmed appointments', 'appointment-booking' ); ?>
                                        </label>
                                        <p class="description">
                                                <?php esc_html_e( 'Send how far in advance?', 'appointment-booking' ); ?>
                                                <input type="number" name="abp_reminder_sms_hours" min="1" max="168" value="<?php echo (int) $reminders['sms_hours']; ?>" style="width:70px;" /> <?php esc_html_e( 'hours before', 'appointment-booking' ); ?>
                                        </p>
                                </td>
                        </tr>
                        <tr>
                                <th scope="row"><label for="abp-sms-endpoint"><?php esc_html_e( 'SMS/WhatsApp gateway URL', 'appointment-booking' ); ?></label></th>
                                <td>
                                        <input type="url" id="abp-sms-endpoint" name="abp_sms_endpoint" value="<?php echo esc_attr( $reminders['sms_endpoint'] ); ?>" class="large-text code" placeholder="https://api.your-gateway.com/send" />
                                        <p class="description">
                                                <?php esc_html_e( 'Any gateway that can send SMS/WhatsApp over HTTP (e.g. Twilio, MessageBird, Vonage, or a WhatsApp Business API relay). The plugin sends the customer phone number and message text. Supports placeholders in the URL: {phone}, {message}.', 'appointment-booking' ); ?>
                                        </p>
                                </td>
                        </tr>
                        <tr>
                                <th scope="row"><?php esc_html_e( 'Gateway request format', 'appointment-booking' ); ?></th>
                                <td>
                                        <p>
                                                <label style="margin-right:14px;">
                                                        <input type="radio" name="abp_sms_method" value="post" <?php checked( 'post' === $reminders['sms_method'] ); ?> /> <?php esc_html_e( 'POST JSON', 'appointment-booking' ); ?>
                                                </label>
                                                <label>
                                                        <input type="radio" name="abp_sms_method" value="get" <?php checked( 'get' === $reminders['sms_method'] ); ?> /> <?php esc_html_e( 'GET (URL placeholders)', 'appointment-booking' ); ?>
                                                </label>
                                        </p>
                                        <?php if ( 'post' === $reminders['sms_method'] ) : ?>
                                                <p class="description">
                                                        <?php esc_html_e( 'JSON body fields:', 'appointment-booking' ); ?>
                                                        <?php esc_html_e( 'phone field', 'appointment-booking' ); ?>
                                                        <input type="text" name="abp_sms_phone_field" value="<?php echo esc_attr( $reminders['sms_phone_field'] ); ?>" style="width:110px;" />
                                                        <?php esc_html_e( 'message field', 'appointment-booking' ); ?>
                                                        <input type="text" name="abp_sms_text_field" value="<?php echo esc_attr( $reminders['sms_text_field'] ); ?>" style="width:110px;" />
                                                </p>
                                        <?php endif; ?>
                                        <p>
                                                <?php esc_html_e( 'Optional Bearer token (sent as Authorization header for POST):', 'appointment-booking' ); ?>
                                                <input type="text" name="abp_sms_token" value="<?php echo esc_attr( $reminders['sms_token'] ); ?>" class="regular-text" autocomplete="off" />
                                        </p>
                                </td>
                        </tr>
                </table>

                <h2><?php esc_html_e( 'Payments (WooCommerce)', 'appointment-booking' ); ?></h2>
<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
<p class="description"><?php esc_html_e( 'WooCommerce is not active. Activate WooCommerce to take payment for appointments — each service can be linked to a WooCommerce product and customers pay at checkout.', 'appointment-booking' ); ?></p>
<?php else : ?>
<table class="form-table" role="presentation">
	<tr>
		<th scope="row"><?php esc_html_e( 'When should customers pay?', 'appointment-booking' ); ?></th>
		<td>
			<label style="display:block;margin-bottom:6px;">
				<input type="radio" name="abp_payment_mode" value="none" <?php checked( 'none', $payments['mode'] ); ?> />
				<?php esc_html_e( 'No payment — bookings are free / paid off the system', 'appointment-booking' ); ?>
			</label>
			<label style="display:block;margin-bottom:6px;">
				<input type="radio" name="abp_payment_mode" value="full" <?php checked( 'full', $payments['mode'] ); ?> />
				<?php esc_html_e( 'Full payment at booking — pay at WooCommerce checkout', 'appointment-booking' ); ?>
			</label>
			<label style="display:block;margin-bottom:6px;">
				<input type="radio" name="abp_payment_mode" value="deposit" <?php checked( 'deposit', $payments['mode'] ); ?> />
				<?php esc_html_e( 'Deposit at booking, balance later', 'appointment-booking' ); ?>
			</label>
			<label style="display:block;margin-bottom:6px;">
				<input type="radio" name="abp_payment_mode" value="after" <?php checked( 'after', $payments['mode'] ); ?> />
				<?php esc_html_e( 'Pay after the appointment — emailed payment link', 'appointment-booking' ); ?>
			</label>
			<p>
				<label>
					<?php esc_html_e( 'Deposit amount (% of price):', 'appointment-booking' ); ?>
					<input type="number" name="abp_deposit_percent" value="<?php echo (int) $payments['deposit_percent']; ?>" min="1" max="100" style="width:70px;" /> %
				</label>
			</p>
			<p class="description"><?php esc_html_e( 'For "Pay after the appointment", the customer receives a payment link by email immediately after booking and in their reminders. Deposits confirm the booking; when you collect the balance, mark the WooCommerce order complete and the payment status updates automatically.', 'appointment-booking' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><label for="abp-default-product"><?php esc_html_e( 'Default product', 'appointment-booking' ); ?></label></th>
		<td>
			<select id="abp-default-product" name="abp_default_product">
				<option value="0"><?php esc_html_e( '— none —', 'appointment-booking' ); ?></option>
				<?php foreach ( $wc_products as $wc_product ) : ?>
					<option value="<?php echo (int) $wc_product['id']; ?>" <?php selected( (int) $payments['default_product'], (int) $wc_product['id'] ); ?>><?php echo esc_html( $wc_product['name'] . ' (' . $wc_product['price'] . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
			<p class="description"><?php esc_html_e( 'Used for services without their own product below. The customer is redirected to WooCommerce checkout after booking; the appointment is confirmed when payment completes.', 'appointment-booking' ); ?></p>
		</td>
	</tr>
	<tr>
		<th scope="row"><?php esc_html_e( 'Per-service products', 'appointment-booking' ); ?></th>
		<td>
			<?php if ( empty( $services ) ) : ?>
				<p class="description"><?php esc_html_e( 'Add services first, then map each to a product here.', 'appointment-booking' ); ?></p>
			<?php else : ?>
				<?php foreach ( $services as $service ) :
					$svc_name = is_array( $service ) ? $service['name'] : $service;
					$svc_product = 0;
					foreach ( (array) get_option( 'abp_service_products', array() ) as $entry ) {
						if ( 0 === strcasecmp( trim( $entry['service'] ?? '' ), $svc_name ) ) {
							$svc_product = (int) ( $entry['product_id'] ?? 0 );
							break;
						}
					}
					?>
					<p>
						<strong><?php echo esc_html( $svc_name ); ?></strong>
						<select name="abp_service_product[<?php echo esc_attr( $svc_name ); ?>]">
							<option value="0"><?php esc_html_e( '— use default —', 'appointment-booking' ); ?></option>
							<?php foreach ( $wc_products as $wc_product ) : ?>
								<option value="<?php echo (int) $wc_product['id']; ?>" <?php selected( $svc_product, (int) $wc_product['id'] ); ?>><?php echo esc_html( $wc_product['name'] . ' (' . $wc_product['price'] . ')' ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				<?php endforeach; ?>
			<?php endif; ?>
		</td>
	</tr>
</table>
<?php endif; ?>

<h2><?php esc_html_e( 'Shortcode', 'appointment-booking' ); ?></h2>
		<p><?php esc_html_e( 'Add the booking form to any page or post with this shortcode:', 'appointment-booking' ); ?></p>
		<p><input type="text" readonly="readonly" class="large-text code" value="<?php echo esc_attr( $auto_shortcode ); ?>" onclick="this.select();" /></p>

		<p class="submit">
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Settings', 'appointment-booking' ); ?></button>
		</p>
	</form>
</div>