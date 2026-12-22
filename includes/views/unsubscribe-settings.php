<?php
defined( 'ABSPATH' ) or exit;

/** @var array $opts */
/** @var array $lists */
?>
<div id="mb4wp-admin" class="wrap mb4wp-settings">

	<p class="breadcrumbs">
		<span class="prefix"><?php echo __( 'You are here: ', 'mailblaze-for-wp' ); ?></span>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=mailblaze-for-wp' ) ); ?>">Mail Blaze</a> &rsaquo;
		<span class="current-crumb"><strong><?php _e( 'Unsubscribe', 'mailblaze-for-wp' ); ?></strong></span>
	</p>

	<div class="row">
		<div class="main-content col col-4">
			<h1 class="page-title"><?php _e( 'Unsubscribe Settings', 'mailblaze-for-wp' ); ?></h1>
			<h2 style="display: none;"></h2>

			<?php if( ! empty( $_GET['mb4wp_unsubscribe_saved'] ) ) { ?>
				<div class="notice notice-success"><p><?php _e( 'Unsubscribe settings saved.', 'mailblaze-for-wp' ); ?></p></div>
			<?php } ?>

			<p>
				<?php _e( 'These settings apply to the [mb4wp_unsubscribe] shortcode. Existing sign-up forms are unchanged.', 'mailblaze-for-wp' ); ?>
			</p>

			<form method="post" action="">
				<?php wp_nonce_field( 'mb4wp_unsubscribe_settings', 'mb4wp_unsubscribe_settings_nonce' ); ?>
				<input type="hidden" name="mb4wp_unsubscribe_settings_submit" value="1" />

				<table class="form-table">
					<tr valign="top">
						<th scope="row"><?php _e( 'Default mode', 'mailblaze-for-wp' ); ?></th>
						<td>
							<label>
								<input type="radio" name="mb4wp_unsubscribe[mode]" value="account" <?php checked( $opts['mode'], 'account' ); ?> />
								<?php _e( 'Account level', 'mailblaze-for-wp' ); ?>
							</label>
							&nbsp;
							<label>
								<input type="radio" name="mb4wp_unsubscribe[mode]" value="list" <?php checked( $opts['mode'], 'list' ); ?> />
								<?php _e( 'List level', 'mailblaze-for-wp' ); ?>
							</label>
							<p class="help"><?php _e( 'Account level unsubscribes the address from every list. List level only affects the lists selected below.', 'mailblaze-for-wp' ); ?></p>
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><?php _e( 'Lists for list mode', 'mailblaze-for-wp' ); ?></th>
						<td>
							<div id="mb4wp-list-fetcher">
								<form method="post" action="">
									<input type="hidden" name="_mb4wp_action" value="empty_lists_cache" />
									<p>
										<input type="submit" value="<?php echo esc_attr( __( 'Renew Mail Blaze lists', 'mailblaze-for-wp' ) ); ?>" class="button" />
									</p>
								</form>
							</div>
							<?php if( empty( $lists ) ) { ?>
								<p><?php _e( 'No cached lists are available yet. Use Renew Mail Blaze lists above. Lists also load automatically when an API key is saved.', 'mailblaze-for-wp' ); ?></p>
							<?php } else { ?>
								<?php foreach( $lists as $list_id => $list ) { ?>
									<?php
									$uid = is_object( $list ) && ! empty( $list->id ) ? $list->id : (string) $list_id;
									$name = is_object( $list ) && ! empty( $list->name ) ? $list->name : $uid;
									?>
									<label style="display:block;margin-bottom:4px;">
										<input type="checkbox" name="mb4wp_unsubscribe[lists][]" value="<?php echo esc_attr( $uid ); ?>" <?php checked( in_array( $uid, $opts['lists'], true ) ); ?> />
										<?php echo esc_html( $name ); ?>
										<code><?php echo esc_html( $uid ); ?></code>
									</label>
								<?php } ?>
							<?php } ?>
							<p class="help"><?php _e( 'Used when the default mode is list level, or when the shortcode sets mode="list" without a lists attribute.', 'mailblaze-for-wp' ); ?></p>
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><?php _e( 'Require email confirmation', 'mailblaze-for-wp' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="mb4wp_unsubscribe[confirm]" value="1" <?php checked( ! empty( $opts['confirm'] ) ); ?> />
								<?php _e( 'Send a confirmation email before unsubscribing', 'mailblaze-for-wp' ); ?>
							</label>
							<p class="help"><?php _e( 'Off by default. When off, a valid submission unsubscribes immediately.', 'mailblaze-for-wp' ); ?></p>
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><label for="mb4wp_unsub_success"><?php _e( 'Success message', 'mailblaze-for-wp' ); ?></label></th>
						<td>
							<input type="text" class="widefat" id="mb4wp_unsub_success" name="mb4wp_unsubscribe[success_message]" value="<?php echo esc_attr( $opts['success_message'] ); ?>" />
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><label for="mb4wp_unsub_confirm_msg"><?php _e( 'Confirmation-sent message', 'mailblaze-for-wp' ); ?></label></th>
						<td>
							<input type="text" class="widefat" id="mb4wp_unsub_confirm_msg" name="mb4wp_unsubscribe[confirmation_message]" value="<?php echo esc_attr( $opts['confirmation_message'] ); ?>" />
						</td>
					</tr>
					<tr valign="top">
						<th scope="row"><label for="mb4wp_unsub_redirect"><?php _e( 'Redirect URL', 'mailblaze-for-wp' ); ?></label></th>
						<td>
							<input type="url" class="widefat" id="mb4wp_unsub_redirect" name="mb4wp_unsubscribe[redirect_url]" value="<?php echo esc_attr( $opts['redirect_url'] ); ?>" />
							<p class="help"><?php _e( 'Optional. After an immediate unsubscribe, visitors are sent to this URL.', 'mailblaze-for-wp' ); ?></p>
						</td>
					</tr>
				</table>

				<?php submit_button( __( 'Save Unsubscribe Settings', 'mailblaze-for-wp' ) ); ?>
			</form>
		</div>
	</div>
</div>
