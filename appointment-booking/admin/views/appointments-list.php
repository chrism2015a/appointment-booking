<?php
/**
 * Admin appointments list view.
 *
 * Variables: $result, $search, $status, $date, $paged, $msg, $base_url.
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$statuses = ABP_Bookings::STATUSES;
?>
<div class="wrap abp-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Appointments', 'appointment-booking' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=abp-appointment-new' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add New', 'appointment-booking' ); ?></a>

	<?php if ( $msg ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
	<?php endif; ?>

	<?php
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$reminder_counts = isset( $_GET['abp_reminders'] ) ? json_decode( sanitize_text_field( wp_unslash( $_GET['abp_reminders'] ) ), true ) : null;
	// phpcs:enable
	if ( is_array( $reminder_counts ) ) : ?>
		<div class="notice notice-success is-dismissible"><p>
			<?php
			/* translators: 1: email count, 2: SMS count */
			echo esc_html( sprintf( __( 'Reminders sent: %1$d email, %2$d SMS/WhatsApp.', 'appointment-booking' ), (int) ( $reminder_counts['email'] ?? 0 ), (int) ( $reminder_counts['sms'] ?? 0 ) ) );
			?>
		</p></div>
	<?php endif; ?>

	<?php if ( current_user_can( 'manage_options' ) ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block; margin: 10px 0;">
			<?php wp_nonce_field( 'abp_admin_send_reminders' ); ?>
			<input type="hidden" name="action" value="abp_send_reminders" />
			<button type="submit" class="button"><?php esc_html_e( 'Send due reminders now', 'appointment-booking' ); ?></button>
		</form>
	<?php endif; ?>

	<form method="get" class="abp-filter-form">
		<input type="hidden" name="page" value="abp-appointments" />
		<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search name, email, phone, service…', 'appointment-booking' ); ?>" />
		<select name="status">
			<option value=""><?php esc_html_e( 'All statuses', 'appointment-booking' ); ?></option>
			<?php foreach ( $statuses as $s ) : ?>
				<option value="<?php echo esc_attr( $s ); ?>" <?php selected( $status, $s ); ?>><?php echo esc_html( ucfirst( str_replace( '_', ' ', $s ) ) ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="date" name="date" value="<?php echo esc_attr( $date ); ?>" />
		<button type="submit" class="button"><?php esc_html_e( 'Filter', 'appointment-booking' ); ?></button>
		<?php if ( $search || $status || $date ) : ?>
			<a class="button" href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'Reset', 'appointment-booking' ); ?></a>
		<?php endif; ?>
	</form>

	<table class="widefat striped abp-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'ID', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Customer', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Contact', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Service', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Date', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Time', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Status', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Payment', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'appointment-booking' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $result['items'] ) ) : ?>
				<tr><td colspan="9"><?php esc_html_e( 'No appointments found.', 'appointment-booking' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $result['items'] as $row ) : ?>
					<tr>
						<td>#<?php echo (int) $row->id; ?></td>
						<td><strong><?php echo esc_html( $row->customer_name ); ?></strong></td>
						<td>
							<?php echo esc_html( $row->customer_email ); ?><br />
							<span class="abp-muted"><?php echo esc_html( $row->customer_phone ); ?></span>
						</td>
						<td>
						<?php echo esc_html( $row->service ); ?>
						<?php
						if ( ! empty( $row->staff_id ) ) {
							$abp_staff_member = ABP_Bookings::get_staff_member( $row->staff_id );
							if ( $abp_staff_member ) {
								echo '<br /><span class="abp-muted">' . esc_html( $abp_staff_member->name ) . '</span>';
							}
						}
						?>
					</td>
						<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $row->appointment_date ) ); ?></td>
						<td><?php echo esc_html( $row->appointment_time ); ?></td>
						<td><span class="abp-status abp-status-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( ucfirst( str_replace( '_', ' ', $row->status ) ) ); ?></span></td>
						<td>
							<?php
							$pay = $row->payment_status ?? '';
							if ( 'paid' === $pay ) : ?>
								<span class="abp-status abp-status-confirmed"><?php esc_html_e( 'Paid', 'appointment-booking' ); ?></span>
							<?php elseif ( 'deposit_paid' === $pay ) : ?>
						<span class="abp-status abp-status-pending"><?php esc_html_e( 'Deposit paid', 'appointment-booking' ); ?></span>
					<?php elseif ( 'pending' === $pay ) : ?>
								<span class="abp-status abp-status-pending"><?php esc_html_e( 'Awaiting payment', 'appointment-booking' ); ?></span>
							<?php elseif ( 'refunded' === $pay ) : ?>
								<span class="abp-status abp-status-cancelled"><?php esc_html_e( 'Refunded', 'appointment-booking' ); ?></span>
							<?php else : ?>
								<span class="abp-muted"><?php esc_html_e( '—', 'appointment-booking' ); ?></span>
							<?php endif; ?>
						</td>
						<td>
							<a class="button button-small" href="<?php echo esc_url( admin_url( 'admin.php?page=abp-appointment&id=' . (int) $row->id ) ); ?>">
								<?php esc_html_e( 'View / Edit', 'appointment-booking' ); ?>
							</a>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>

	<?php if ( $result['pages'] > 1 ) : ?>
		<div class="tablenav bottom">
			<div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'base'    => add_query_arg(
								array(
									'page'   => 'abp-appointments',
									's'      => $search,
									'status' => $status,
									'date'   => $date,
									'paged'  => '%#%',
								),
								admin_url( 'admin.php' )
							),
							'format'  => '',
							'current' => $paged,
							'total'   => $result['pages'],
						)
					)
				);
				?>
			</div>
		</div>
	<?php endif; ?>
</div>