<?php
/**
 * Admin contacts view.
 *
 * Variables: $contacts, $search, $msg.
 *
 * @package appointment-booking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap abp-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Contacts', 'appointment-booking' ); ?></h1>

	<?php if ( $msg ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
	<?php endif; ?>

	<p class="abp-muted"><?php esc_html_e( 'Customer contact details and addresses are saved automatically when they book.', 'appointment-booking' ); ?></p>

	<form method="get" class="abp-filter-form">
		<input type="hidden" name="page" value="abp-contacts" />
		<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search contacts…', 'appointment-booking' ); ?>" />
		<button type="submit" class="button"><?php esc_html_e( 'Search', 'appointment-booking' ); ?></button>
		<?php if ( $search ) : ?>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=abp-contacts' ) ); ?>"><?php esc_html_e( 'Reset', 'appointment-booking' ); ?></a>
		<?php endif; ?>
	</form>

	<table class="widefat striped abp-table">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Name', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Email', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Phone', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Address', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Added', 'appointment-booking' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'appointment-booking' ); ?></th>
			</tr>
		</thead>
		<tbody>
			<?php if ( empty( $contacts ) ) : ?>
				<tr><td colspan="6"><?php esc_html_e( 'No contacts yet.', 'appointment-booking' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $contacts as $contact ) : ?>
					<?php
					$address_parts = array_filter(
						array( $contact->address_line1, $contact->address_line2, $contact->city, $contact->state, $contact->postal_code, $contact->country )
					);
					$address = implode( ', ', $address_parts );
					?>
					<tr>
						<td><strong><?php echo esc_html( $contact->name ); ?></strong></td>
						<td><?php echo esc_html( $contact->email ); ?></td>
						<td><?php echo esc_html( $contact->phone ); ?></td>
						<td><?php echo esc_html( $address ); ?></td>
						<td><?php echo esc_html( mysql2date( get_option( 'date_format' ), $contact->created_at ) ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="abp-inline-form"
								onsubmit="return confirm('<?php echo esc_js( __( 'Delete this contact? Appointments are not affected.', 'appointment-booking' ) ); ?>');">
								<?php wp_nonce_field( 'abp_admin_delete_contact' ); ?>
								<input type="hidden" name="action" value="abp_delete_contact" />
								<input type="hidden" name="contact_id" value="<?php echo (int) $contact->id; ?>" />
								<button type="submit" class="button button-small button-link-delete"><?php esc_html_e( 'Delete', 'appointment-booking' ); ?></button>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
		</tbody>
	</table>
</div>