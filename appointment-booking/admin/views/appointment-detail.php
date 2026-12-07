<?php
/**
 * Admin appointment detail view: edit fields, customer notes, photos.
 *
 * Variables: $appointment, $notes (customer notes), $photos, $statuses, $msg.
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$detail_url = admin_url( 'admin.php?page=abp-appointment&id=' . (int) $appointment->id );
?>
<div class="wrap abp-wrap">
	<h1 class="wp-heading-inline">
		<?php
		/* translators: %d: appointment id */
		printf( esc_html__( 'Appointment #%d', 'appointment-booking' ), (int) $appointment->id );
		?>
		<span class="abp-status abp-status-<?php echo esc_attr( $appointment->status ); ?>"><?php echo esc_html( ucfirst( str_replace( '_', ' ', $appointment->status ) ) ); ?></span>
	</h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=abp-appointments' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Back to list', 'appointment-booking' ); ?></a>

	<?php if ( $msg ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
	<?php endif; ?>

	<?php if ( ! empty( $err ) ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $err ); ?></p></div>
	<?php endif; ?>

	<div class="abp-columns">
		<div class="abp-col-main">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="abp-card">
				<?php wp_nonce_field( 'abp_admin_appointment' ); ?>
				<input type="hidden" name="action" value="abp_save_appointment" />
				<input type="hidden" name="appointment_id" value="<?php echo (int) $appointment->id; ?>" />

				<h2><?php esc_html_e( 'Appointment Details', 'appointment-booking' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ap-status"><?php esc_html_e( 'Status', 'appointment-booking' ); ?></label></th>
						<td>
							<select id="ap-status" name="status">
								<?php foreach ( $statuses as $s ) : ?>
									<option value="<?php echo esc_attr( $s ); ?>" <?php selected( $appointment->status, $s ); ?>><?php echo esc_html( ucfirst( str_replace( '_', ' ', $s ) ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-date"><?php esc_html_e( 'Date', 'appointment-booking' ); ?></label></th>
						<td><input type="date" id="ap-date" name="appointment_date" value="<?php echo esc_attr( $appointment->appointment_date ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-time"><?php esc_html_e( 'Time', 'appointment-booking' ); ?></label></th>
						<td><input type="time" id="ap-time" name="appointment_time" value="<?php echo esc_attr( $appointment->appointment_time ); ?>" step="900" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-duration"><?php esc_html_e( 'Duration (minutes)', 'appointment-booking' ); ?></label></th>
						<td><input type="number" id="ap-duration" name="duration_minutes" min="5" max="480" step="5" value="<?php echo (int) $appointment->duration_minutes; ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-service"><?php esc_html_e( 'Service', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="ap-service" name="service" value="<?php echo esc_attr( $appointment->service ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-staff"><?php esc_html_e( 'Staff member', 'appointment-booking' ); ?></label></th>
						<td>
							<select id="ap-staff" name="staff_id">
								<option value="0"><?php esc_html_e( '— Any / not set —', 'appointment-booking' ); ?></option>
								<?php foreach ( (array) ( $staff ?? array() ) as $member ) : ?>
									<option value="<?php echo (int) $member->id; ?>" <?php selected( (int) ( $appointment->staff_id ?? 0 ), (int) $member->id ); ?>><?php echo esc_html( $member->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-message"><?php esc_html_e( 'Customer message', 'appointment-booking' ); ?></label></th>
						<td><textarea id="ap-message" name="message" rows="3" class="large-text"><?php echo esc_textarea( $appointment->message ); ?></textarea></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Customer', 'appointment-booking' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ap-name"><?php esc_html_e( 'Name', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="ap-name" name="customer_name" value="<?php echo esc_attr( $appointment->customer_name ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-email"><?php esc_html_e( 'Email', 'appointment-booking' ); ?></label></th>
						<td><input type="email" id="ap-email" name="customer_email" value="<?php echo esc_attr( $appointment->customer_email ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-phone"><?php esc_html_e( 'Phone', 'appointment-booking' ); ?></label></th>
						<td><input type="tel" id="ap-phone" name="customer_phone" value="<?php echo esc_attr( $appointment->customer_phone ); ?>" /></td>
					</tr>
				</table>

				<h2><?php esc_html_e( 'Address', 'appointment-booking' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="ap-addr1"><?php esc_html_e( 'Address Line 1', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="ap-addr1" name="address_line1" value="<?php echo esc_attr( $appointment->address_line1 ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-addr2"><?php esc_html_e( 'Address Line 2', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="ap-addr2" name="address_line2" value="<?php echo esc_attr( $appointment->address_line2 ); ?>" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-city"><?php esc_html_e( 'City', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="ap-city" name="city" value="<?php echo esc_attr( $appointment->city ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-state"><?php esc_html_e( 'State / County', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="ap-state" name="state" value="<?php echo esc_attr( $appointment->state ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-postal"><?php esc_html_e( 'Postal Code', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="ap-postal" name="postal_code" value="<?php echo esc_attr( $appointment->postal_code ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="ap-country"><?php esc_html_e( 'Country', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="ap-country" name="country" value="<?php echo esc_attr( $appointment->country ); ?>" /></td>
					</tr>
				</table>

				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'appointment-booking' ); ?></button>
				</p>
			</form>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="abp-card abp-danger-card"
				onsubmit="return confirm('<?php echo esc_js( __( 'Delete this appointment permanently? This cannot be undone.', 'appointment-booking' ) ); ?>');">
				<?php wp_nonce_field( 'abp_admin_delete_appointment' ); ?>
				<input type="hidden" name="action" value="abp_delete_appointment" />
				<input type="hidden" name="appointment_id" value="<?php echo (int) $appointment->id; ?>" />
				<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete appointment', 'appointment-booking' ); ?></button>
			</form>
		</div>

		<div class="abp-col-side">
			<div class="abp-card">
				<h2><?php esc_html_e( 'Customer Notes', 'appointment-booking' ); ?></h2>
				<p class="description">
					<?php
					/* translators: %s: customer email address */
					echo esc_html( sprintf( __( 'Notes for %s — shown on every appointment for this customer.', 'appointment-booking' ), $appointment->customer_email ) );
					?>
				</p>

				<?php if ( empty( $notes ) ) : ?>
					<p class="abp-muted"><?php esc_html_e( 'No notes for this customer yet.', 'appointment-booking' ); ?></p>
				<?php else : ?>
					<ul class="abp-notes-list">
						<?php foreach ( $notes as $note ) : ?>
							<li class="abp-note">
								<div class="abp-note-meta">
									<strong><?php echo esc_html( $note->author_label ); ?></strong>
									<span class="abp-muted"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $note->created_at ) ); ?></span>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="abp-inline-form"
										onsubmit="return confirm('<?php echo esc_js( __( 'Delete this note?', 'appointment-booking' ) ); ?>');">
										<?php wp_nonce_field( 'abp_admin_delete_note' ); ?>
										<input type="hidden" name="action" value="abp_delete_note" />
										<input type="hidden" name="note_id" value="<?php echo (int) $note->id; ?>" />
										<input type="hidden" name="appointment_id" value="<?php echo (int) $appointment->id; ?>" />
										<button type="submit" class="button-link button-link-delete" title="<?php esc_attr_e( 'Delete note', 'appointment-booking' ); ?>">&times;</button>
									</form>
								</div>
						<div class="abp-note-body">
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<?php wp_nonce_field( 'abp_admin_update_note' ); ?>
								<input type="hidden" name="action" value="abp_update_note" />
								<input type="hidden" name="note_id" value="<?php echo (int) $note->id; ?>" />
								<input type="hidden" name="appointment_id" value="<?php echo (int) $appointment->id; ?>" />
								<textarea name="note" rows="2" class="large-text"><?php echo esc_textarea( $note->note ); ?></textarea>
								<p><button type="submit" class="button button-small"><?php esc_html_e( 'Save note', 'appointment-booking' ); ?></button></p>
							</form>
						</div>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'abp_admin_note' ); ?>
					<input type="hidden" name="action" value="abp_add_note" />
					<input type="hidden" name="appointment_id" value="<?php echo (int) $appointment->id; ?>" />
					<p>
						<textarea name="note" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'Write a note about this customer…', 'appointment-booking' ); ?>" required></textarea>
					</p>
					<p>
						<label><input type="checkbox" name="private_note" value="1" /> <?php esc_html_e( 'Internal note (shown as internal)', 'appointment-booking' ); ?></label>
					</p>
					<p><button type="submit" class="button"><?php esc_html_e( 'Add Note', 'appointment-booking' ); ?></button></p>
				</form>
			</div>

			<div class="abp-card">
				<h2><?php esc_html_e( 'Customer Photos', 'appointment-booking' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'Photos are shared across all appointments for this customer.', 'appointment-booking' ); ?>
			</p>

				<?php if ( empty( $photos ) ) : ?>
					<p class="abp-muted"><?php esc_html_e( 'No photos for this customer yet.', 'appointment-booking' ); ?></p>
				<?php else : ?>
					<div class="abp-photos-grid">
						<?php foreach ( $photos as $photo ) : ?>
							<figure class="abp-photo">
								<a href="<?php echo esc_url( $photo->file_url ); ?>" target="_blank" rel="noopener">
									<img src="<?php echo esc_url( $photo->file_url ); ?>" alt="<?php echo esc_attr( $photo->caption ?: $photo->file_name ); ?>" />
								</a>
								<?php if ( $photo->caption ) : ?>
									<figcaption><?php echo esc_html( $photo->caption ); ?></figcaption>
								<?php endif; ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="abp-inline-form"
									onsubmit="return confirm('<?php echo esc_js( __( 'Delete this photo?', 'appointment-booking' ) ); ?>');">
									<?php wp_nonce_field( 'abp_admin_delete_photo' ); ?>
									<input type="hidden" name="action" value="abp_delete_photo" />
									<input type="hidden" name="photo_id" value="<?php echo (int) $photo->id; ?>" />
									<input type="hidden" name="appointment_id" value="<?php echo (int) $appointment->id; ?>" />
									<button type="submit" class="button-link button-link-delete" title="<?php esc_attr_e( 'Delete photo', 'appointment-booking' ); ?>">&times;</button>
								</form>
							</figure>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>

				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="abp-upload-form">
					<?php wp_nonce_field( 'abp_admin_photo' ); ?>
					<input type="hidden" name="action" value="abp_upload_photo" />
					<input type="hidden" name="appointment_id" value="<?php echo (int) $appointment->id; ?>" />
					<p>
						<input type="file" name="abp_photo" accept=".jpg,.jpeg,.png,.gif,.webp" required />
					</p>
					<p>
						<input type="text" name="caption" class="regular-text" placeholder="<?php esc_attr_e( 'Caption (optional)', 'appointment-booking' ); ?>" />
					</p>
					<p><button type="submit" class="button"><?php esc_html_e( 'Upload Photo', 'appointment-booking' ); ?></button></p>
				</form>
			</div>

			<?php $abp_pay_status = $appointment->payment_status ?? ''; ?>
		<div class="abp-card">
			<h2><?php esc_html_e( 'Payment', 'appointment-booking' ); ?></h2>
<?php if ( ! class_exists( 'WooCommerce' ) ) : ?>
			<p class="abp-muted"><?php esc_html_e( 'WooCommerce is not active. Install and activate WooCommerce to enable payments for appointments.', 'appointment-booking' ); ?></p>
<?php else : ?>
			<p>
				<strong><?php esc_html_e( 'Status:', 'appointment-booking' ); ?></strong>
<?php if ( 'paid' === $abp_pay_status ) : ?>
					<span class="abp-status abp-status-confirmed"><?php esc_html_e( 'Paid', 'appointment-booking' ); ?></span>
<?php elseif ( 'deposit_paid' === $abp_pay_status ) : ?>
					<span class="abp-status abp-status-pending"><?php esc_html_e( 'Deposit paid — balance outstanding', 'appointment-booking' ); ?></span>
<?php elseif ( 'pending' === $abp_pay_status ) : ?>
					<span class="abp-status abp-status-pending"><?php esc_html_e( 'Awaiting payment', 'appointment-booking' ); ?></span>
<?php elseif ( 'refunded' === $abp_pay_status ) : ?>
					<span class="abp-status abp-status-cancelled"><?php esc_html_e( 'Refunded', 'appointment-booking' ); ?></span>
<?php else : ?>
					<?php esc_html_e( 'No payment recorded', 'appointment-booking' ); ?>
<?php endif; ?>
			</p>
<?php
		$abp_after_link = ABP_Payments::get_after_payment_link( $appointment );
		if ( $abp_after_link ) : ?>
			<p>
				<a class="button" href="<?php echo esc_url( $abp_after_link ); ?>" target="_blank"><?php esc_html_e( 'Open payment link', 'appointment-booking' ); ?></a>
			</p>
<?php
		endif;
		$abp_order = ABP_Payments::get_order_for_appointment( $appointment->id );
		if ( $abp_order ) : ?>
			<p>
				<strong><?php esc_html_e( 'WooCommerce order:', 'appointment-booking' ); ?></strong>
				<a href="<?php echo esc_url( $abp_order->get_edit_order_url() ); ?>">#<?php echo (int) $abp_order->get_id(); ?></a>
				&mdash; <?php echo esc_html( wp_strip_all_tags( $abp_order->get_formatted_order_total() ) ); ?>
			</p>
<?php
		endif;
?>
<?php endif; ?>
		</div>

		<div class="abp-card">
			<h2><?php esc_html_e( 'Quick Info', 'appointment-booking' ); ?></h2>
				<p><strong><?php esc_html_e( 'Created:', 'appointment-booking' ); ?></strong> <?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $appointment->created_at ) ); ?></p>
				<p><strong><?php esc_html_e( 'Last updated:', 'appointment-booking' ); ?></strong> <?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $appointment->updated_at ) ); ?></p>
			</div>
		</div>
	</div>
</div>