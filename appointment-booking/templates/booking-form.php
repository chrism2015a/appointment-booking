<?php
/**
 * Frontend booking wizard template: service → calendar → time slots → booking form.
 *
 * Available variables: $atts (title, duration, collect_address), $services (array of name + duration_minutes).
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$collect_address = 'yes' === $atts['collect_address'];
$business_hours  = ABP_Bookings::get_business_hours();
$has_services    = ! empty( $services );

$day_labels = array(
	0 => __( 'Sun', 'appointment-booking' ),
	1 => __( 'Mon', 'appointment-booking' ),
	2 => __( 'Tue', 'appointment-booking' ),
	3 => __( 'Wed', 'appointment-booking' ),
	4 => __( 'Thu', 'appointment-booking' ),
	5 => __( 'Fri', 'appointment-booking' ),
	6 => __( 'Sat', 'appointment-booking' ),
);
?>
<div class="abp-booking-form<?php echo $has_services ? ' has-services' : ''; ?>" data-duration="<?php echo esc_attr( $atts['duration'] ); ?>">
	<h3 class="abp-title"><?php echo esc_html( $atts['title'] ); ?></h3>

	<div class="abp-messages" aria-live="polite"></div>

	<ol class="abp-steps" aria-label="<?php esc_attr_e( 'Booking steps', 'appointment-booking' ); ?>">
		<?php if ( $has_services && $has_staff ) : ?>
			<li class="abp-step is-active" data-step="1"><span>1</span> <?php esc_html_e( 'Service', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="2"><span>2</span> <?php esc_html_e( 'Staff', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="3"><span>3</span> <?php esc_html_e( 'Pick a day', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="4"><span>4</span> <?php esc_html_e( 'Pick a time', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="5"><span>5</span> <?php esc_html_e( 'Your details', 'appointment-booking' ); ?></li>
		<?php elseif ( $has_staff ) : ?>
			<li class="abp-step is-active" data-step="1"><span>1</span> <?php esc_html_e( 'Staff', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="2"><span>2</span> <?php esc_html_e( 'Pick a day', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="3"><span>3</span> <?php esc_html_e( 'Pick a time', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="4"><span>4</span> <?php esc_html_e( 'Your details', 'appointment-booking' ); ?></li>
		<?php elseif ( $has_services ) : ?>
			<li class="abp-step is-active" data-step="1"><span>1</span> <?php esc_html_e( 'Service', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="2"><span>2</span> <?php esc_html_e( 'Pick a day', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="3"><span>3</span> <?php esc_html_e( 'Pick a time', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="4"><span>4</span> <?php esc_html_e( 'Your details', 'appointment-booking' ); ?></li>
		<?php else : ?>
			<li class="abp-step is-active" data-step="1"><span>1</span> <?php esc_html_e( 'Pick a day', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="2"><span>2</span> <?php esc_html_e( 'Pick a time', 'appointment-booking' ); ?></li>
			<li class="abp-step" data-step="3"><span>3</span> <?php esc_html_e( 'Your details', 'appointment-booking' ); ?></li>
		<?php endif; ?>
	</ol>

	<?php if ( $has_services ) : ?>
		<!-- STEP: Service selection -->
		<div class="abp-panel abp-panel-service" data-panel="service">
			<p class="abp-panel-intro"><?php esc_html_e( 'What would you like to book?', 'appointment-booking' ); ?></p>
			<div class="abp-service-list">
				<?php foreach ( $services as $service ) : ?>
					<button type="button" class="abp-service-card"
						data-service="<?php echo esc_attr( $service['name'] ); ?>"
						data-duration="<?php echo (int) $service['duration_minutes']; ?>">
						<span class="abp-service-name"><?php echo esc_html( $service['name'] ); ?></span>
						<?php
							$service_price = ABP_Payments::get_price( $service['name'], ABP_Payments::get_product_for_service( $service['name'] ) );
							if ( $service_price > 0 && function_exists( 'wc_price' ) ) : ?>
								<span class="abp-service-price"><?php echo esc_html( wp_strip_all_tags( wc_price( $service_price ) ) ); ?></span>
							<?php endif; ?>
						<span class="abp-service-duration">
							<?php
							/* translators: %d: duration in minutes */
							echo esc_html( sprintf( _n( '%d minute', '%d minutes', $service['duration_minutes'], 'appointment-booking' ), $service['duration_minutes'] ) );
							?>
						</span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<?php if ( $has_staff ) : ?>
		<!-- STEP: Staff selection -->
		<div class="abp-panel abp-panel-staff" data-panel="staff">
			<p class="abp-panel-intro"><?php esc_html_e( 'Who would you like to see?', 'appointment-booking' ); ?></p>
			<div class="abp-service-list">
				<?php foreach ( $staff as $member ) : ?>
					<button type="button" class="abp-service-card abp-staff-card"
						data-staff="<?php echo (int) $member->id; ?>"
						data-staff-name="<?php echo esc_attr( $member->name ); ?>">
						<span class="abp-service-name"><?php echo esc_html( $member->name ); ?></span>
						<?php if ( ! empty( $member->role ) ) : ?>
							<span class="abp-service-duration"><?php echo esc_html( $member->role ); ?></span>
						<?php endif; ?>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endif; ?>

	<!-- STEP: Calendar -->
	<div class="abp-panel abp-panel-calendar" data-panel="calendar" hidden>
		<p class="abp-selected-service" hidden></p>
		<p class="abp-selected-staff abp-staff-badge" hidden></p>
		<div class="abp-calendar-header">
			<button type="button" class="abp-cal-nav abp-cal-prev" aria-label="<?php esc_attr_e( 'Previous month', 'appointment-booking' ); ?>">&lsaquo;</button>
			<strong class="abp-cal-title"></strong>
			<button type="button" class="abp-cal-nav abp-cal-next" aria-label="<?php esc_attr_e( 'Next month', 'appointment-booking' ); ?>">&rsaquo;</button>
		</div>
		<table class="abp-calendar" role="grid">
			<thead>
				<tr>
					<?php foreach ( $day_labels as $label ) : ?>
						<th scope="col"><?php echo esc_html( $label ); ?></th>
					<?php endforeach; ?>
				</tr>
			</thead>
			<tbody></tbody>
		</table>
		<p class="abp-hours-note">
			<?php
			/* translators: 1: opening time, 2: closing time */
			echo esc_html( sprintf( __( 'Opening hours: %1$s – %2$s', 'appointment-booking' ), $business_hours['start'], $business_hours['end'] ) );
			?>
		</p>
		<p class="abp-back-row">
			<?php if ( $has_services ) : ?>
				<button type="button" class="abp-link-btn abp-back-to-service">&larr; <?php esc_html_e( 'Choose a different service', 'appointment-booking' ); ?></button>
			<?php endif; ?>
		</p>
	</div>

	<!-- STEP: Time slots -->
	<div class="abp-panel abp-panel-times" data-panel="times" hidden>
		<p class="abp-selected-day"></p>
		<div class="abp-slot-list" aria-live="polite"></div>
		<p class="abp-back-row">
			<button type="button" class="abp-link-btn abp-back-to-calendar">&larr; <?php esc_html_e( 'Choose a different day', 'appointment-booking' ); ?></button>
		</p>
	</div>

	<!-- STEP: Booking form -->
	<div class="abp-panel abp-panel-form" data-panel="form" hidden>
		<p class="abp-selected-slot"></p>

		<form class="abp-form" method="post" novalidate>
			<?php wp_nonce_field( 'abp_booking', 'abp_nonce' ); ?>
			<input type="hidden" name="action" value="abp_book_appointment" />
			<input type="hidden" name="appointment_date" value="" />
			<input type="hidden" name="appointment_time" value="" />
			<input type="hidden" name="duration_minutes" value="<?php echo esc_attr( $atts['duration'] ); ?>" />
			<?php if ( $has_services ) : ?>
				<input type="hidden" name="service" value="" />
				<input type="hidden" name="staff_id" value="" />
			<?php endif; ?>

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
				<?php if ( ! $has_services ) : ?>
					<?php // Service dropdown only when no services are configured. ?>
				<?php endif; ?>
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
				<button type="button" class="abp-link-btn abp-back-to-times">&larr; <?php esc_html_e( 'Choose a different time', 'appointment-booking' ); ?></button>
				<button type="submit" class="abp-submit"><?php esc_html_e( 'Book Appointment', 'appointment-booking' ); ?></button>
			</p>
		</form>
	</div>
</div>