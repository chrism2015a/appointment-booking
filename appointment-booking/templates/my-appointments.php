<?php
/**
 * Front-end "My Appointments" view.
 *
 * Variables: $atts, $contact (object|null), $appointments (array), $sent (int), $error (string).
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="abp-my-appointments">
	<h2 class="abp-my-title"><?php echo esc_html( $atts['title'] ); ?></h2>

	<?php if ( $error ) : ?>
		<div class="abp-message abp-message-error"><?php echo esc_html( $error ); ?></div>
	<?php endif; ?>

	<?php if ( ! $contact ) : ?>
		<p><?php esc_html_e( 'Enter the email address you booked with and we\'ll email you a private link to view your appointments.', 'appointment-booking' ); ?></p>

		<?php if ( $sent ) : ?>
			<div class="abp-message abp-message-success"><?php esc_html_e( 'If we have that email on file, a link has been sent. Please check your inbox (and spam folder).', 'appointment-booking' ); ?></div>
		<?php endif; ?>

		<form method="get" action="" class="abp-lookup-form">
			<p>
				<input type="email" name="abp_lookup" required placeholder="<?php esc_attr_e( 'Your email address', 'appointment-booking' ); ?>" class="abp-input" />
			</p>
			<p>
				<button type="submit" class="abp-button"><?php esc_html_e( 'Email me my appointments', 'appointment-booking' ); ?></button>
			</p>
		</form>
	<?php else : ?>
		<p class="abp-muted"><?php
			/* translators: %s: customer name */
			echo esc_html( sprintf( __( 'Appointments for %s', 'appointment-booking' ), $contact->name ?: $contact->email ) );
		?></p>

		<?php if ( empty( $appointments ) ) : ?>
			<p><?php esc_html_e( 'You have no appointments yet.', 'appointment-booking' ); ?></p>
		<?php else : ?>
			<table class="abp-my-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Date', 'appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Time', 'appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Service', 'appointment-booking' ); ?></th>
						<th><?php esc_html_e( 'Status', 'appointment-booking' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $appointments as $appt ) : ?>
						<tr class="abp-status-<?php echo esc_attr( $appt->status ); ?>">
							<td><?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $appt->appointment_date ) ) ); ?></td>
							<td><?php echo esc_html( $appt->appointment_time ); ?></td>
							<td><?php echo esc_html( $appt->service ?: '—' ); ?></td>
							<td><span class="abp-status abp-status-<?php echo esc_attr( $appt->status ); ?>"><?php echo esc_html( ABP_Bookings::status_label( $appt->status ) ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<p><a class="abp-button" href="<?php echo esc_url( home_url( add_query_arg( array(), isset( $GLOBALS['wp']->request ) ? $GLOBALS['wp']->request : '' ) ) . '#abp-booking' ); ?>"><?php esc_html_e( 'Book another appointment', 'appointment-booking' ); ?></a></p>
	<?php endif; ?>
</div>