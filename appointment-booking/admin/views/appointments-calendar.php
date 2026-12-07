<?php
/**
 * Admin calendar view: month grid of appointments with click-to-book slots.
 *
 * @package AppointmentBooking
 *
 * @var array $calendar      ['year' => int, 'month' => int (1-12), 'weeks' => nested day arrays, 'appointments' => date => rows]
 * @var array $staff         Staff members (all, for colour coding).
 * @var array $services      Service options.
 * @var string $today        Y-m-d
 * @var string $status_filter
 * @var int    $staff_filter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$month_name = date_i18n( 'F', mktime( 12, 0, 0, (int) $calendar['month'], 1, (int) $calendar['year'] ) );
$base_args  = array(
	'page'    => 'abp-calendar',
	'month'   => (int) $calendar['month'],
	'year'    => (int) $calendar['year'],
);
if ( $status_filter ) {
	$base_args['status'] = $status_filter;
}
if ( $staff_filter ) {
	$base_args['staff_id'] = $staff_filter;
}

$prev_url = add_query_arg( array_merge( $base_args, array( 'month' => $calendar['month'] - 1 ) ), admin_url( 'admin.php' ) );
$next_url = add_query_arg( array_merge( $base_args, array( 'month' => $calendar['month'] + 1 ) ), admin_url( 'admin.php' ) );
?>
<div class="wrap abp-calendar-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Appointment Calendar', 'appointment-booking' ); ?></h1>
	<a href="<?php echo esc_url( admin_url( 'admin.php?page=abp-appointment-new' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Add New', 'appointment-booking' ); ?></a>
	<hr class="wp-header-end" />

	<?php if ( ! empty( $_GET['msg'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['msg'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p></div>
	<?php endif; ?>
	<?php if ( ! empty( $_GET['err'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['err'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p></div>
	<?php endif; ?>

	<div class="abp-cal-toolbar">
		<form method="get" class="abp-cal-filters">
			<input type="hidden" name="page" value="abp-calendar" />
			<label class="screen-reader-text" for="abp-cal-staff"><?php esc_html_e( 'Filter by staff', 'appointment-booking' ); ?></label>
			<select name="staff_id" id="abp-cal-staff">
				<option value="0"><?php esc_html_e( 'All staff', 'appointment-booking' ); ?></option>
				<?php foreach ( $staff as $member ) : ?>
					<option value="<?php echo (int) $member->id; ?>" <?php selected( $staff_filter, (int) $member->id ); ?>><?php echo esc_html( $member->name ); ?></option>
				<?php endforeach; ?>
			</select>
			<label class="screen-reader-text" for="abp-cal-status"><?php esc_html_e( 'Filter by status', 'appointment-booking' ); ?></label>
			<select name="status" id="abp-cal-status">
				<option value=""><?php esc_html_e( 'All statuses', 'appointment-booking' ); ?></option>
				<?php foreach ( ABP_Bookings::STATUSES as $status ) : ?>
					<option value="<?php echo esc_attr( $status ); ?>" <?php selected( $status_filter, $status ); ?>><?php echo esc_html( ucfirst( $status ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'appointment-booking' ); ?></button>
		</form>

		<div class="abp-cal-nav">
			<a href="<?php echo esc_url( $prev_url ); ?>" class="button" aria-label="<?php esc_attr_e( 'Previous month', 'appointment-booking' ); ?>">&laquo;</a>
			<strong><?php echo esc_html( $month_name . ' ' . $calendar['year'] ); ?></strong>
			<a href="<?php echo esc_url( $next_url ); ?>" class="button" aria-label="<?php esc_attr_e( 'Next month', 'appointment-booking' ); ?>">&raquo;</a>
		</div>
	</div>

	<table class="abp-cal-grid widefat" role="grid">
		<thead>
			<tr>
				<?php foreach ( array( __( 'Sun', 'appointment-booking' ), __( 'Mon', 'appointment-booking' ), __( 'Tue', 'appointment-booking' ), __( 'Wed', 'appointment-booking' ), __( 'Thu', 'appointment-booking' ), __( 'Fri', 'appointment-booking' ), __( 'Sat', 'appointment-booking' ) ) as $dow ) : ?>
					<th class="abp-cal-dow"><?php echo esc_html( $dow ); ?></th>
				<?php endforeach; ?>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $calendar['weeks'] as $week ) : ?>
				<tr>
					<?php foreach ( $week as $day ) : ?>
						<?php
						$in_month     = $day['in_month'];
						$is_today     = $day['date'] === $today;
						$is_past      = $day['date'] < $today;
						$is_holiday   = ABP_Bookings::is_holiday( $day['date'] );
						$is_open      = ABP_Bookings::day_is_open_for( $day['date'], $staff_filter );
						$day_classes  = 'abp-cal-cell' . ( $in_month ? '' : ' abp-cal-outside' ) . ( $is_today ? ' abp-cal-today' : '' ) . ( $is_past ? ' abp-cal-past' : '' );
						?>
						<td class="<?php echo esc_attr( $day_classes ); ?>" data-date="<?php echo esc_attr( $day['date'] ); ?>">
							<span class="abp-cal-daynum"><?php echo (int) substr( $day['date'], 8, 2 ); ?></span>
							<?php if ( ! $in_month ) : ?>
								&nbsp;
							<?php elseif ( $is_holiday ) : ?>
								<span class="abp-cal-holiday" title="<?php esc_attr_e( 'Holiday — closed', 'appointment-booking' ); ?>"><?php esc_html_e( 'Holiday', 'appointment-booking' ); ?></span>
							<?php elseif ( ! $is_open ) : ?>
								<span class="abp-cal-closed"><?php esc_html_e( 'Closed', 'appointment-booking' ); ?></span>
							<?php else : ?>
								<?php foreach ( $calendar['appointments'][ $day['date'] ] ?? array() as $appt ) : ?>
									<?php
									$member   = ! empty( $appt->staff_id ) ? ABP_Bookings::get_staff_member( $appt->staff_id ) : null;
									$appt_url = admin_url( 'admin.php?page=abp-appointment&id=' . (int) $appt->id );
									$style    = $member ? ' style="border-left-color:' . esc_attr( ABP_Bookings::staff_color( (int) $member->id ) ) . '"' : '';
									?>
									<a class="abp-cal-chip abp-cal-status-<?php echo esc_attr( $appt->status ); ?>" href="<?php echo esc_url( $appt_url ); ?>"<?php echo $style; // phpcs:ignore WordPress.Security.EscapeOutput ?> title="<?php echo esc_attr( $appt->customer_name . ' — ' . $appt->appointment_time . ( $member ? ' (' . $member->name . ')' : '' ) ); ?>">
										<span class="abp-cal-chip-time"><?php echo esc_html( date( 'g:i', strtotime( $appt->appointment_time ) ) ); ?></span>
										<span class="abp-cal-chip-name"><?php echo esc_html( $appt->customer_name ); ?></span>
									</a>
								<?php endforeach; ?>
								<?php if ( ! $is_past ) : ?>
									<button type="button" class="abp-cal-add" data-date="<?php echo esc_attr( $day['date'] ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: date */ __( 'Add appointment on %s', 'appointment-booking' ), $day['date'] ) ); ?>">+</button>
								<?php endif; ?>
							<?php endif; ?>
						</td>
					<?php endforeach; ?>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>

	<div id="abp-cal-modal" class="abp-cal-modal" hidden>
		<div class="abp-cal-modal-backdrop" data-close></div>
		<div class="abp-cal-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="abp-cal-modal-title">
			<h2 id="abp-cal-modal-title"><?php esc_html_e( 'Add Appointment', 'appointment-booking' ); ?></h2>
			<p class="abp-cal-modal-date"></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="abp-cal-modal-form">
				<?php wp_nonce_field( 'abp_admin_create_appointment' ); ?>
				<input type="hidden" name="action" value="abp_create_appointment" />
				<input type="hidden" name="appointment_date" value="" />
				<input type="hidden" name="appointment_time" value="" />
				<input type="hidden" name="status" value="confirmed" />
				<input type="hidden" name="from_calendar" value="1" />

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="abp-cal-customer-name"><?php esc_html_e( 'Customer name', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="abp-cal-customer-name" name="customer_name" class="regular-text" required /></td>
					</tr>
					<tr>
						<th scope="row"><label for="abp-cal-customer-email"><?php esc_html_e( 'Customer email', 'appointment-booking' ); ?></label></th>
						<td><input type="email" id="abp-cal-customer-email" name="customer_email" class="regular-text" required /></td>
					</tr>
					<tr>
						<th scope="row"><label for="abp-cal-customer-phone"><?php esc_html_e( 'Customer phone', 'appointment-booking' ); ?></label></th>
						<td><input type="text" id="abp-cal-customer-phone" name="customer_phone" class="regular-text" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="abp-cal-service"><?php esc_html_e( 'Service', 'appointment-booking' ); ?></label></th>
						<td>
							<select id="abp-cal-service" name="service">
								<option value=""><?php esc_html_e( '— None —', 'appointment-booking' ); ?></option>
								<?php foreach ( $services as $service ) : ?>
									<option value="<?php echo esc_attr( $service['name'] ); ?>" data-duration="<?php echo (int) $service['duration_minutes']; ?>"><?php echo esc_html( $service['name'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="abp-cal-staff"><?php esc_html_e( 'Staff member', 'appointment-booking' ); ?></label></th>
						<td>
							<select id="abp-cal-staff-select" name="staff_id">
								<option value="0"><?php esc_html_e( '— Any / not set —', 'appointment-booking' ); ?></option>
								<?php foreach ( $staff as $member ) : ?>
									<option value="<?php echo (int) $member->id; ?>"><?php echo esc_html( $member->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="abp-cal-duration"><?php esc_html_e( 'Duration (minutes)', 'appointment-booking' ); ?></label></th>
						<td><input type="number" id="abp-cal-duration" name="duration_minutes" min="5" max="480" step="5" value="30" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="abp-cal-time"><?php esc_html_e( 'Time', 'appointment-booking' ); ?></label></th>
						<td>
							<select id="abp-cal-time" name="appointment_time" required></select>
							<p class="description"><?php esc_html_e( 'Only times that fit the day and selected staff member are listed.', 'appointment-booking' ); ?></p>
						</td>
					</tr>
				</table>
				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Create Appointment', 'appointment-booking' ); ?></button>
					<button type="button" class="button" data-close><?php esc_html_e( 'Cancel', 'appointment-booking' ); ?></button>
				</p>
			</form>
		</div>
	</div>
</div>