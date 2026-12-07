<?php
/**
 * Staff management view.
 *
 * Variables: $staff (array), $editing (object|null), $msg, $err.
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
?>
<div class="wrap abp-admin">
	<h1><?php esc_html_e( 'Staff', 'appointment-booking' ); ?></h1>

	<?php if ( $msg ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
	<?php endif; ?>
	<?php if ( $err ) : ?>
		<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $err ); ?></p></div>
	<?php endif; ?>

	<div class="abp-columns">
		<div class="abp-col-main">
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Name', 'appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Role', 'appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Working days', 'appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Hours', 'appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Status', 'appointment-booking' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $staff ) ) : ?>
						<tr>
							<td colspan="6"><?php esc_html_e( 'No staff yet. Add your first staff member — customers can then choose who to book with.', 'appointment-booking' ); ?></td>
						</tr>
					<?php endif; ?>
					<?php foreach ( $staff as $member ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $member->name ); ?></strong></td>
							<td><?php echo esc_html( $member->role ); ?></td>
							<td>
								<?php
								$days = array_filter( array_map( 'intval', explode( ',', (string) $member->work_days ) ), function ( $d ) { return $d >= 0 && $d <= 6; } );
								$labels = array_map( function ( $d ) use ( $day_options ) { return $day_options[ $d ] ?? $d; }, $days );
								echo esc_html( implode( ', ', $labels ) );
								?>
							</td>
							<td><?php echo esc_html( $member->hours_start . ' – ' . $member->hours_end ); ?></td>
							<td>
								<?php if ( $member->active ) : ?>
									<span class="abp-status abp-status-confirmed"><?php esc_html_e( 'Active', 'appointment-booking' ); ?></span>
								<?php else : ?>
									<span class="abp-status abp-status-cancelled"><?php esc_html_e( 'Inactive', 'appointment-booking' ); ?></span>
								<?php endif; ?>
							</td>
							<td>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=abp-staff&edit=' . (int) $member->id ) ); ?>"><?php esc_html_e( 'Edit', 'appointment-booking' ); ?></a>
								&nbsp;|&nbsp;
								<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=abp_delete_staff&staff_id=' . (int) $member->id ), 'abp_delete_staff_' . (int) $member->id ) ); ?>" onclick="return confirm('<?php esc_attr_e( 'Delete this staff member? Their appointments are kept.', 'appointment-booking' ); ?>');"><?php esc_html_e( 'Delete', 'appointment-booking' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<div class="abp-col-side">
			<div class="abp-card">
				<h2><?php echo $editing ? esc_html__( 'Edit Staff Member', 'appointment-booking' ) : esc_html__( 'Add Staff Member', 'appointment-booking' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'abp_admin_staff' ); ?>
					<input type="hidden" name="action" value="abp_save_staff" />
					<input type="hidden" name="staff_id" value="<?php echo $editing ? (int) $editing->id : 0; ?>" />

					<p>
						<label for="staff-name"><strong><?php esc_html_e( 'Name *', 'appointment-booking' ); ?></strong></label><br />
						<input type="text" id="staff-name" name="name" class="regular-text" required value="<?php echo esc_attr( $editing->name ?? '' ); ?>" />
					</p>
					<p>
						<label for="staff-role"><strong><?php esc_html_e( 'Role / title', 'appointment-booking' ); ?></strong></label><br />
						<input type="text" id="staff-role" name="role" class="regular-text" placeholder="<?php esc_attr_e( 'e.g. Stylist, Therapist', 'appointment-booking' ); ?>" value="<?php echo esc_attr( $editing->role ?? '' ); ?>" />
					</p>
					<p>
						<label for="staff-email"><strong><?php esc_html_e( 'Email', 'appointment-booking' ); ?></strong></label><br />
						<input type="email" id="staff-email" name="email" class="regular-text" value="<?php echo esc_attr( $editing->email ?? '' ); ?>" />
					</p>
					<p>
						<label for="staff-phone"><strong><?php esc_html_e( 'Phone', 'appointment-booking' ); ?></strong></label><br />
						<input type="text" id="staff-phone" name="phone" class="regular-text" value="<?php echo esc_attr( $editing->phone ?? '' ); ?>" />
					</p>
					<p>
						<strong><?php esc_html_e( 'Working hours', 'appointment-booking' ); ?></strong><br />
						<input type="time" name="hours_start" value="<?php echo esc_attr( $editing->hours_start ?? '09:00' ); ?>" step="900" />
						&ndash;
						<input type="time" name="hours_end" value="<?php echo esc_attr( $editing->hours_end ?? '17:00' ); ?>" step="900" />
					</p>
					<p>
						<strong><?php esc_html_e( 'Working days', 'appointment-booking' ); ?></strong><br />
						<?php
						$saved_days = $editing ? array_filter( array_map( 'intval', explode( ',', (string) $editing->work_days ) ), function ( $d ) { return $d >= 0 && $d <= 6; } ) : array( 1, 2, 3, 4, 5 );
						foreach ( $day_options as $dow => $label ) :
							?>
							<label style="display:block;margin-bottom:2px;">
								<input type="checkbox" name="work_days[]" value="<?php echo (int) $dow; ?>" <?php checked( in_array( $dow, $saved_days, true ) ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</p>
					<p>
						<label>
							<input type="checkbox" name="active" value="1" <?php checked( ! $editing || ! empty( $editing->active ) ); ?> />
							<?php esc_html_e( 'Active (visible to customers)', 'appointment-booking' ); ?>
						</label>
					</p>
					<p>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Save Staff Member', 'appointment-booking' ); ?></button>
						<?php if ( $editing ) : ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=abp-staff' ) ); ?>"><?php esc_html_e( 'Cancel', 'appointment-booking' ); ?></a>
						<?php endif; ?>
					</p>
				</form>
			</div>

			<div class="abp-card">
				<h2><?php esc_html_e( 'Holidays', 'appointment-booking' ); ?></h2>
				<p class="description"><?php esc_html_e( 'On holidays no appointments can be booked at all — the calendar blocks the dates.', 'appointment-booking' ); ?></p>
				<?php if ( ! empty( $holidays ) ) : ?>
					<table class="widefat striped" style="margin-bottom:12px;">
						<?php foreach ( $holidays as $i => $holiday ) : ?>
							<tr>
								<td>
									<?php echo esc_html( $holiday['label'] ); ?><br />
									<small><?php echo esc_html( $holiday['start'] . ( ( ! empty( $holiday['end'] ) && $holiday['end'] !== $holiday['start'] ) ? ' → ' . $holiday['end'] : '' ) ); ?></small>
								</td>
								<td style="text-align:right;width:60px;">
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=abp_delete_holiday&holiday_index=' . (int) $i ), 'abp_delete_holiday_' . (int) $i ) ); ?>"><?php esc_html_e( 'Remove', 'appointment-booking' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'No holidays set.', 'appointment-booking' ); ?></p>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'abp_admin_holiday' ); ?>
					<input type="hidden" name="action" value="abp_add_holiday" />
					<p>
						<input type="text" name="holiday_label" placeholder="<?php esc_attr_e( 'Label (e.g. Christmas)', 'appointment-booking' ); ?>" class="regular-text" />
					</p>
					<p>
						<input type="date" name="holiday_start" required />
						&ndash;
						<input type="date" name="holiday_end" />
					</p>
					<p><button type="submit" class="button"><?php esc_html_e( 'Add Holiday', 'appointment-booking' ); ?></button></p>
				</form>
			</div>
		</div>
	</div>
</div>