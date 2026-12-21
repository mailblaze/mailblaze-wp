<?php
defined( 'ABSPATH' ) or exit;

/** @var MB4WP_Admin_Subscribers $admin */
/** @var MB4WP_Admin_Messages $messages */
/** @var array $search */
/** @var array $lists */
/** @var string $edit_list_uid */

$email = isset( $search['email'] ) ? $search['email'] : '';
?>
<div id="mb4wp-admin" class="wrap mb4wp-settings">

	<p class="breadcrumbs">
		<span class="prefix"><?php echo __( 'You are here: ', 'mailblaze-for-wp' ); ?></span>
		<span class="current-crumb"><strong><?php _e( 'Subscribers', 'mailblaze-for-wp' ); ?></strong></span>
	</p>

	<div class="row">
		<div class="main-content col col-4">

			<h1 class="page-title"><?php _e( 'Subscribers', 'mailblaze-for-wp' ); ?></h1>
			<h2 style="display: none;"></h2>
			<?php $messages->show(); ?>

			<p>
				<?php _e( 'Look up a subscriber by email address to see which lists they are on, unsubscribe them, add them to a list, or edit their details.', 'mailblaze-for-wp' ); ?>
			</p>
			<p class="help">
				<?php _e( 'This screen shows per-list status only. If a list has “Add subscriber to blacklist” enabled in Mail Blaze, unsubscribing from that list behaves like an account-level unsubscribe.', 'mailblaze-for-wp' ); ?>
			</p>

			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="mb4wp-subscribers-search">
				<input type="hidden" name="page" value="mailblaze-for-wp-subscribers" />
				<table class="form-table">
					<tr>
						<th scope="row">
							<label for="mb4wp-subscriber-email"><?php _e( 'Email address', 'mailblaze-for-wp' ); ?></label>
						</th>
						<td>
							<input type="email" class="widefat" id="mb4wp-subscriber-email" name="email" value="<?php echo esc_attr( $email ); ?>" placeholder="name@example.com" required="required" aria-required="true" />
							<?php if( $email === '' && ! empty( $search['error'] ) ) { ?>
								<p class="mb4wp-field-error" role="alert"><?php echo esc_html( $search['error'] ); ?></p>
							<?php } ?>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Search', 'mailblaze-for-wp' ), 'primary', 'submit', false ); ?>
			</form>

			<?php if( $email !== '' && empty( $search['error'] ) ) { ?>

				<hr />

				<?php if( ! empty( $search['found'] ) ) { ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=mailblaze-for-wp-subscribers&email=' . rawurlencode( $email ) ) ); ?>" class="mb4wp-subscribers-action" data-confirm="account">
						<?php wp_nonce_field( MB4WP_Admin_Subscribers::NONCE_ACTION, '_mb4wp_nonce' ); ?>
						<input type="hidden" name="mb4wp_subscriber_action" value="account_unsubscribe" />
						<input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>" />
						<?php submit_button( __( 'Unsubscribe from account', 'mailblaze-for-wp' ), 'primary', 'submit', false ); ?>
					</form>

					<h2><?php echo esc_html( sprintf( __( 'Lists for %s', 'mailblaze-for-wp' ), $email ) ); ?></h2>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php _e( 'List', 'mailblaze-for-wp' ); ?></th>
								<th><?php _e( 'Status', 'mailblaze-for-wp' ); ?></th>
								<th><?php _e( 'Actions', 'mailblaze-for-wp' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach( $search['rows'] as $row ) { ?>
							<tr>
								<td><?php echo esc_html( $row['list_name'] !== '' ? $row['list_name'] : $row['list_uid'] ); ?></td>
								<td><?php echo esc_html( $admin->status_label( $row['status'] ) ); ?></td>
								<td>
									<?php if( ! in_array( $row['status'], array( 'unsubscribed', 'blacklisted' ), true ) ) { ?>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=mailblaze-for-wp-subscribers&email=' . rawurlencode( $email ) ) ); ?>" class="mb4wp-subscribers-action" data-confirm="list" style="display:inline-block;margin-right:8px;">
											<?php wp_nonce_field( MB4WP_Admin_Subscribers::NONCE_ACTION, '_mb4wp_nonce' ); ?>
											<input type="hidden" name="mb4wp_subscriber_action" value="list_unsubscribe" />
											<input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>" />
											<input type="hidden" name="list_uid" value="<?php echo esc_attr( $row['list_uid'] ); ?>" />
											<button type="submit" class="button"><?php _e( 'Unsubscribe from this list', 'mailblaze-for-wp' ); ?></button>
										</form>
									<?php } ?>
									<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mailblaze-for-wp-subscribers&email=' . rawurlencode( $email ) . '&edit_list=' . rawurlencode( $row['list_uid'] ) ) ); ?>">
										<?php _e( 'Edit details', 'mailblaze-for-wp' ); ?>
									</a>
								</td>
							</tr>

							<?php if( $edit_list_uid === $row['list_uid'] ) { ?>
								<tr>
									<td colspan="3">
										<h3><?php echo esc_html( sprintf( __( 'Edit details on %s', 'mailblaze-for-wp' ), $row['list_name'] !== '' ? $row['list_name'] : $row['list_uid'] ) ); ?></h3>
										<p class="help"><?php _e( 'Changes apply to this list only. Custom field tags can differ between lists.', 'mailblaze-for-wp' ); ?></p>
										<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=mailblaze-for-wp-subscribers&email=' . rawurlencode( $email ) . '&edit_list=' . rawurlencode( $row['list_uid'] ) ) ); ?>" class="mb4wp-subscribers-action">
											<?php wp_nonce_field( MB4WP_Admin_Subscribers::NONCE_ACTION, '_mb4wp_nonce' ); ?>
											<input type="hidden" name="mb4wp_subscriber_action" value="edit_details" />
											<input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>" />
											<input type="hidden" name="list_uid" value="<?php echo esc_attr( $row['list_uid'] ); ?>" />
											<input type="hidden" name="subscriber_uid" value="<?php echo esc_attr( $row['subscriber_uid'] ); ?>" />
											<table class="form-table">
												<?php
												$details = is_object( $row['details'] ) ? $row['details'] : (object) array();
												$rendered_tags = array();
												$fields_by_tag = array();
												foreach( (array) $row['fields'] as $field ) {
													if( is_object( $field ) && ! empty( $field->tag ) ) {
														$fields_by_tag[ strtoupper( $field->tag ) ] = $field;
													}
												}

												foreach( array( 'FNAME' => __( 'First name', 'mailblaze-for-wp' ), 'LNAME' => __( 'Last name', 'mailblaze-for-wp' ) ) as $tag => $label ) {
													$field = isset( $fields_by_tag[ $tag ] ) ? $fields_by_tag[ $tag ] : (object) array(
														'tag' => $tag,
														'label' => $label,
														'required' => 'no',
														'type' => (object) array( 'identifier' => 'text' ),
													);
													$rendered_tags[] = $tag;
													?>
													<tr>
														<th scope="row"><label><?php echo esc_html( ! empty( $field->label ) ? $field->label : $label ); ?></label></th>
														<td><?php $admin->render_field_input( $field, $admin->current_field_value( $details, $tag ) ); ?></td>
													</tr>
													<?php
												}

												foreach( $fields_by_tag as $tag => $field ) {
													if( $tag === 'EMAIL' || in_array( $tag, $rendered_tags, true ) ) {
														continue;
													}
													?>
													<tr>
														<th scope="row">
															<label><?php echo esc_html( ! empty( $field->label ) ? $field->label : $tag ); ?></label>
															<?php if( $admin->field_type( $field ) ) { ?>
																<p class="help"><?php echo esc_html( $admin->field_type( $field ) ); ?></p>
															<?php } ?>
														</th>
														<td><?php $admin->render_field_input( $field, $admin->current_field_value( $details, $tag ) ); ?></td>
													</tr>
													<?php
												}
												?>
											</table>
											<?php submit_button( __( 'Save details', 'mailblaze-for-wp' ), 'primary', 'submit', false ); ?>
											<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=mailblaze-for-wp-subscribers&email=' . rawurlencode( $email ) ) ); ?>"><?php _e( 'Cancel', 'mailblaze-for-wp' ); ?></a>
										</form>
									</td>
								</tr>
							<?php } ?>
						<?php } ?>
						</tbody>
					</table>
				<?php } elseif( ! empty( $search['not_found_message'] ) ) { ?>
					<p><strong><?php echo esc_html( $search['not_found_message'] ); ?></strong></p>
				<?php } ?>

				<hr />
				<h2><?php _e( 'Add to list', 'mailblaze-for-wp' ); ?></h2>
				<p class="help">
					<?php _e( 'Unsubscribed or blacklisted addresses are not re-added.', 'mailblaze-for-wp' ); ?>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=mailblaze-for-wp-subscribers&email=' . rawurlencode( $email ) ) ); ?>" class="mb4wp-subscribers-action">
					<?php wp_nonce_field( MB4WP_Admin_Subscribers::NONCE_ACTION, '_mb4wp_nonce' ); ?>
					<input type="hidden" name="mb4wp_subscriber_action" value="add_to_list" />
					<input type="hidden" name="email" value="<?php echo esc_attr( $email ); ?>" />
					<table class="form-table">
						<tr>
							<th scope="row"><label for="mb4wp-add-list"><?php _e( 'List', 'mailblaze-for-wp' ); ?></label></th>
							<td>
								<select class="widefat" id="mb4wp-add-list" name="list_uid" required>
									<option value=""><?php _e( '— Select a list —', 'mailblaze-for-wp' ); ?></option>
									<?php foreach( $lists as $list_uid => $list_name ) { ?>
										<option value="<?php echo esc_attr( $list_uid ); ?>"><?php echo esc_html( $list_name ); ?></option>
									<?php } ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="mb4wp-add-fname"><?php _e( 'First name', 'mailblaze-for-wp' ); ?></label></th>
							<td><input type="text" class="widefat" id="mb4wp-add-fname" name="FNAME" value="" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="mb4wp-add-lname"><?php _e( 'Last name', 'mailblaze-for-wp' ); ?></label></th>
							<td><input type="text" class="widefat" id="mb4wp-add-lname" name="LNAME" value="" /></td>
						</tr>
					</table>
					<?php submit_button( __( 'Add to list', 'mailblaze-for-wp' ), 'secondary', 'submit', false ); ?>
				</form>

			<?php } ?>

			<?php include dirname( __FILE__ ) . '/parts/admin-footer.php'; ?>
		</div>

		<div class="sidebar col col-2"></div>
	</div>
</div>
