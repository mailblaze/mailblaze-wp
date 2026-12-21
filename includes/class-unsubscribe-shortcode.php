<?php

/**
 * [mb4wp_unsubscribe] shortcode, settings, and request handling.
 *
 * Account-level unsubscribe is the default. List-level mode, email confirmation,
 * and abuse protection are configured under Mail Blaze → Settings → Unsubscribe.
 *
 * @access private
 */
class MB4WP_Unsubscribe_Shortcode {

	const SHORTCODE = 'mb4wp_unsubscribe';
	const OPTION = 'mb4wp_unsubscribe';
	const NONCE_ACTION = 'mb4wp_unsubscribe';
	const SETTINGS_NONCE_ACTION = 'mb4wp_unsubscribe_settings';
	const TOKEN_TTL = 129600; // 36 hours
	const RATE_LIMIT_WINDOW = 3600;
	const RATE_LIMIT_IP = 8;
	const RATE_LIMIT_EMAIL = 5;

	/**
	 * @var array|null Last processed result for the current request.
	 */
	protected $last_result = null;

	/**
	 * Register WordPress hooks.
	 */
	public function add_hooks() {
		add_action( 'init', array( $this, 'register_shortcode' ) );
		add_action( 'init', array( $this, 'maybe_handle_request' ), 20 );
		add_action( 'wp_ajax_mb4wp_unsubscribe_nonce', array( $this, 'ajax_refresh_nonce' ) );
		add_action( 'wp_ajax_nopriv_mb4wp_unsubscribe_nonce', array( $this, 'ajax_refresh_nonce' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		if( is_admin() ) {
			add_filter( 'mb4wp_admin_menu_items', array( $this, 'register_settings_menu' ) );
			add_action( 'admin_init', array( $this, 'maybe_save_settings' ) );
		}
	}

	/**
	 * Register the shortcode. Works in the block editor Shortcode block via do_shortcode.
	 */
	public function register_shortcode() {
		add_shortcode( self::SHORTCODE, array( $this, 'render_shortcode' ) );
	}

	/**
	 * Default settings. Confirmation is off; account mode is the default.
	 *
	 * @return array
	 */
	public function get_default_settings() {
		return array(
			'mode' => 'account',
			'lists' => array(),
			'confirm' => 0,
			'success_message' => 'If that email address is subscribed, it has been unsubscribed.',
			'confirmation_message' => "If that email address is subscribed, we've sent a confirmation email.",
			'redirect_url' => '',
		);
	}

	/**
	 * @return array
	 */
	public function get_settings() {
		$stored = get_option( self::OPTION, array() );
		if( ! is_array( $stored ) ) {
			$stored = array();
		}

		$settings = array_merge( $this->get_default_settings(), $stored );
		$settings['mode'] = ( $settings['mode'] === 'list' ) ? 'list' : 'account';
		$settings['lists'] = $this->normalize_lists( $settings['lists'] );
		$settings['confirm'] = empty( $settings['confirm'] ) ? 0 : 1;
		$settings['success_message'] = (string) $settings['success_message'];
		$settings['confirmation_message'] = (string) $settings['confirmation_message'];
		if( $settings['success_message'] === 'You have been unsubscribed.' ) {
			$settings['success_message'] = $this->get_default_settings()['success_message'];
		}
		if( $settings['confirmation_message'] === "If this address is subscribed, we've sent a confirmation email." ) {
			$settings['confirmation_message'] = $this->get_default_settings()['confirmation_message'];
		}
		$settings['redirect_url'] = (string) $settings['redirect_url'];

		return $settings;
	}

	/**
	 * Add the Unsubscribe settings tab without changing existing tabs.
	 *
	 * @param array $menu_items
	 *
	 * @return array
	 */
	public function register_settings_menu( $menu_items ) {
		$menu_items[] = array(
			'title' => __( 'Unsubscribe Settings', 'mailblaze-for-wp' ),
			'text' => __( 'Unsubscribe', 'mailblaze-for-wp' ),
			'slug' => 'unsubscribe',
			'callback' => array( $this, 'show_settings_page' ),
			'position' => 20,
			'capability' => 'manage_options',
		);

		return $menu_items;
	}

	/**
	 * Render the settings page.
	 */
	public function show_settings_page() {
		if( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'mailblaze-for-wp' ) );
		}

		$opts = $this->get_settings();
		$lists = $this->get_available_lists();
		require MB4WP_PLUGIN_DIR . 'includes/views/unsubscribe-settings.php';
	}

	/**
	 * Save settings when the Unsubscribe form is posted.
	 */
	public function maybe_save_settings() {
		$this->maybe_prime_list_cache();

		if( empty( $_POST['mb4wp_unsubscribe_settings_submit'] ) ) {
			return;
		}

		if( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$nonce = isset( $_POST['mb4wp_unsubscribe_settings_nonce'] ) ? (string) $_POST['mb4wp_unsubscribe_settings_nonce'] : '';
		if( ! wp_verify_nonce( $nonce, self::SETTINGS_NONCE_ACTION ) ) {
			return;
		}

		$posted = isset( $_POST['mb4wp_unsubscribe'] ) && is_array( $_POST['mb4wp_unsubscribe'] )
			? $_POST['mb4wp_unsubscribe']
			: array();

		update_option( self::OPTION, $this->sanitize_settings( $posted ), false );

		$redirect = add_query_arg(
			array(
				'page' => 'mailblaze-for-wp-unsubscribe',
				'mb4wp_unsubscribe_saved' => '1',
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * @param array $posted
	 *
	 * @return array
	 */
	public function sanitize_settings( array $posted ) {
		$defaults = $this->get_default_settings();
		$mode = isset( $posted['mode'] ) ? (string) $posted['mode'] : $defaults['mode'];
		$lists = isset( $posted['lists'] ) ? $posted['lists'] : array();
		$confirm = ! empty( $posted['confirm'] ) ? 1 : 0;
		$success = isset( $posted['success_message'] ) ? sanitize_text_field( $posted['success_message'] ) : $defaults['success_message'];
		$confirmation = isset( $posted['confirmation_message'] ) ? sanitize_text_field( $posted['confirmation_message'] ) : $defaults['confirmation_message'];
		$redirect = isset( $posted['redirect_url'] ) ? esc_url_raw( $posted['redirect_url'] ) : '';

		if( $success === '' ) {
			$success = $defaults['success_message'];
		}
		if( $confirmation === '' ) {
			$confirmation = $defaults['confirmation_message'];
		}

		return array(
			'mode' => ( $mode === 'list' ) ? 'list' : 'account',
			'lists' => $this->normalize_lists( $lists ),
			'confirm' => $confirm,
			'success_message' => $success,
			'confirmation_message' => $confirmation,
			'redirect_url' => $redirect,
		);
	}

	/**
	 * Enqueue a small nonce-refresh script so cached pages can recover.
	 */
	public function enqueue_assets() {
		if( is_admin() ) {
			return;
		}

		$this->register_unsubscribe_style();

		wp_register_script(
			'mb4wp-unsubscribe',
			MB4WP_PLUGIN_URL . 'assets/js/unsubscribe.js',
			array(),
			MB4WP_VERSION,
			true
		);
		wp_localize_script(
			'mb4wp-unsubscribe',
			'mb4wpUnsubscribe',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			)
		);
	}

	/**
	 * AJAX endpoint that returns a fresh unsubscribe nonce.
	 */
	public function ajax_refresh_nonce() {
		wp_send_json_success(
			array(
				'nonce' => wp_create_nonce( self::NONCE_ACTION ),
			)
		);
	}

	/**
	 * Handle form POST and confirmation-link GET on the front end.
	 */
	public function maybe_handle_request() {
		if( isset( $_GET['mb4wp_unsubscribe_confirm'] ) ) {
			$token = sanitize_text_field( wp_unslash( $_GET['mb4wp_unsubscribe_confirm'] ) );
			$this->last_result = $this->process_confirmation( $token );
			return;
		}

		if( empty( $_POST['_mb4wp_unsubscribe'] ) ) {
			return;
		}

		$request = wp_unslash( $_POST );
		$this->last_result = $this->process_submission( $request );

		if( ! empty( $this->last_result['redirect'] ) && isset( $this->last_result['type'] ) && $this->last_result['type'] === 'success' ) {
			wp_safe_redirect( $this->last_result['redirect'] );
			exit;
		}
	}

	/**
	 * Shortcode callback.
	 *
	 * @param array  $attributes
	 * @param string $content
	 *
	 * @return string
	 */
	public function render_shortcode( $attributes = array(), $content = '' ) {
		$config = $this->resolve_config( is_array( $attributes ) ? $attributes : array() );
		$result = $this->last_result;

		if( function_exists( 'wp_enqueue_script' ) ) {
			wp_enqueue_script( 'mb4wp-unsubscribe' );
		}
		$this->register_unsubscribe_style();

		$recaptcha = $this->get_recaptcha_keys();
		if( ! empty( $recaptcha['site_key'] ) && function_exists( 'wp_enqueue_script' ) ) {
			wp_register_script( 'google-recaptcha', 'https://www.google.com/recaptcha/api.js?render=' . rawurlencode( $recaptcha['site_key'] ), array(), null, true );
			wp_enqueue_script( 'google-recaptcha' );
		}

		ob_start();
		echo '<div class="mb4wp-unsubscribe">';
		echo $this->render_context_note( $config );

		if( is_array( $result ) && ! empty( $result['message'] ) ) {
			$class = ( ! empty( $result['type'] ) && $result['type'] === 'error' ) ? 'mb4wp-unsubscribe-error' : 'mb4wp-unsubscribe-success';
			echo '<p class="' . esc_attr( $class ) . '">' . esc_html( $result['message'] ) . '</p>';
		}

		$show_form = ! is_array( $result ) || ! empty( $result['show_form'] ) || ( isset( $result['type'] ) && $result['type'] === 'error' );
		if( $show_form && ( ! is_array( $result ) || empty( $result['hide_form'] ) ) ) {
			echo $this->render_form( $config, $recaptcha );
		}

		echo '</div>';

		return ob_get_clean();
	}

	/**
	 * @param array $config
	 * @param array $recaptcha
	 *
	 * @return string
	 */
	protected function render_form( array $config, array $recaptcha ) {
		$nonce = wp_create_nonce( self::NONCE_ACTION );
		$signature = $this->sign_config( $config );
		$email_value = '';
		$clear_email = is_array( $this->last_result ) && ! empty( $this->last_result['clear_email'] );
		if( ! $clear_email && is_user_logged_in() ) {
			$user = wp_get_current_user();
			if( $user && ! empty( $user->user_email ) ) {
				$email_value = $user->user_email;
			}
		}

		$html = '<form method="post" class="mb4wp-unsubscribe-form" action="">';
		$html .= '<input type="hidden" name="_mb4wp_unsubscribe" value="1" />';
		$html .= '<input type="hidden" name="mb4wp_unsubscribe_nonce" class="mb4wp-unsubscribe-nonce" value="' . esc_attr( $nonce ) . '" />';
		$html .= '<input type="hidden" name="mb4wp_unsub_mode" value="' . esc_attr( $config['mode'] ) . '" />';
		$html .= '<input type="hidden" name="mb4wp_unsub_lists" value="' . esc_attr( implode( ',', $config['lists'] ) ) . '" />';
		$html .= '<input type="hidden" name="mb4wp_unsub_confirm" value="' . esc_attr( $config['confirm'] ? 'yes' : 'no' ) . '" />';
		$html .= '<input type="hidden" name="mb4wp_unsub_sig" value="' . esc_attr( $signature ) . '" />';
		$html .= '<p class="mb4wp-unsubscribe-hp" style="position:absolute;left:-9999px;height:0;overflow:hidden;" aria-hidden="true">';
		$html .= '<label>' . esc_html__( 'Leave this field empty', 'mailblaze-for-wp' );
		$html .= '<input type="text" name="mb4wp_unsub_website" value="" tabindex="-1" autocomplete="off" />';
		$html .= '</label></p>';
		$html .= '<p><label>' . esc_html__( 'Email address', 'mailblaze-for-wp' );
		$html .= '<input type="email" name="EMAIL" required="required" value="' . esc_attr( $email_value ) . '" /></label></p>';
		if( ! empty( $recaptcha['site_key'] ) ) {
			$html .= '<input type="hidden" name="mb4wp_unsub_recaptcha" class="mb4wp-unsubscribe-recaptcha" value="" />';
			$html .= '<input type="hidden" class="mb4wp-unsubscribe-site-key" value="' . esc_attr( $recaptcha['site_key'] ) . '" />';
		}
		$html .= '<p><button type="submit" class="mb4wp-unsubscribe-submit" style="min-height:44px;">' . esc_html__( 'Unsubscribe', 'mailblaze-for-wp' ) . '</button></p>';
		$html .= '</form>';

		return $html;
	}

	/**
	 * Process a submitted unsubscribe form.
	 *
	 * @param array       $request
	 * @param string|null $ip
	 *
	 * @return array
	 */
	public function process_submission( array $request, $ip = null ) {
		$settings = $this->get_settings();
		$config = $this->config_from_request( $request );

		$honeypot = isset( $request['mb4wp_unsub_website'] ) ? trim( (string) $request['mb4wp_unsub_website'] ) : '';
		if( $honeypot !== '' ) {
			$this->log( 'info', 'Unsubscribe honeypot filled; submission ignored.' );
			if( ! empty( $config['confirm'] ) ) {
				return $this->confirmation_result( $settings );
			}
			return $this->success_result( $config, $settings, false );
		}

		$nonce = isset( $request['mb4wp_unsubscribe_nonce'] ) ? (string) $request['mb4wp_unsubscribe_nonce'] : '';
		if( $nonce === '' || ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return array(
				'type' => 'error',
				'message' => __( 'This form expired. Please refresh the page and try again.', 'mailblaze-for-wp' ),
				'show_form' => true,
				'stale_nonce' => true,
			);
		}

		$email_raw = isset( $request['EMAIL'] ) ? (string) $request['EMAIL'] : '';
		$email = $this->normalize_email( $email_raw );
		if( $email === '' || ! is_email( $email ) ) {
			return array(
				'type' => 'error',
				'message' => __( 'Please enter a valid email address.', 'mailblaze-for-wp' ),
				'show_form' => true,
			);
		}

		$client_ip = $ip !== null ? $ip : $this->get_client_ip();
		if( $this->is_rate_limited( $client_ip, $email ) ) {
			return array(
				'type' => 'error',
				'message' => __( 'Too many unsubscribe requests. Please try again later.', 'mailblaze-for-wp' ),
				'show_form' => true,
			);
		}

		$this->increment_rate_limit( $client_ip, $email );

		if( ! $this->verify_recaptcha( $request ) ) {
			return array(
				'type' => 'error',
				'message' => __( 'We could not verify this request. Please try again.', 'mailblaze-for-wp' ),
				'show_form' => true,
			);
		}

		if( ! empty( $config['confirm'] ) ) {
			$this->send_confirmation( $email, $config );
			return $this->confirmation_result( $settings );
		}

		$this->apply_unsubscribe( $email, $config );

		return $this->success_result( $config, $settings, true );
	}

	/**
	 * Apply a confirmation token from the emailed link.
	 *
	 * @param string $token
	 *
	 * @return array
	 */
	public function process_confirmation( $token ) {
		$token = trim( (string) $token );
		if( $token === '' || ! preg_match( '/^[a-f0-9]{64}$/', $token ) ) {
			return array(
				'type' => 'error',
				'message' => __( 'This unsubscribe link is invalid or has expired.', 'mailblaze-for-wp' ),
				'show_form' => true,
			);
		}

		$hash = hash( 'sha256', $token );
		$key = $this->token_transient_key( $hash );
		$payload = get_transient( $key );

		if( ! is_array( $payload ) || empty( $payload['email'] ) ) {
			return array(
				'type' => 'error',
				'message' => __( 'This unsubscribe link is invalid or has expired.', 'mailblaze-for-wp' ),
				'show_form' => true,
			);
		}

		delete_transient( $key );

		$config = array(
			'mode' => ( isset( $payload['mode'] ) && $payload['mode'] === 'list' ) ? 'list' : 'account',
			'lists' => $this->normalize_lists( isset( $payload['lists'] ) ? $payload['lists'] : array() ),
			'confirm' => 1,
		);

		if( $config['mode'] === 'list' && empty( $config['lists'] ) ) {
			$config['mode'] = 'account';
			$this->log( 'warning', 'Unsubscribe confirmation had list mode with no lists; falling back to account mode.' );
		}

		$this->apply_unsubscribe( $payload['email'], $config );

		$settings = $this->get_settings();
		return $this->success_result( $config, $settings, true );
	}

	/**
	 * Resolve shortcode attributes against saved settings.
	 *
	 * @param array $attributes
	 *
	 * @return array
	 */
	public function resolve_config( array $attributes ) {
		$settings = $this->get_settings();
		$mode = $settings['mode'];
		$lists = $settings['lists'];
		$confirm = ! empty( $settings['confirm'] );

		if( isset( $attributes['mode'] ) && $attributes['mode'] !== '' ) {
			$mode = ( strtolower( (string) $attributes['mode'] ) === 'list' ) ? 'list' : 'account';
		}

		if( isset( $attributes['lists'] ) && $attributes['lists'] !== '' ) {
			$lists = $this->normalize_lists( $attributes['lists'] );
		}

		if( isset( $attributes['confirm'] ) && $attributes['confirm'] !== '' ) {
			$confirm = in_array( strtolower( (string) $attributes['confirm'] ), array( 'yes', '1', 'true' ), true );
		}

		if( $mode === 'list' && empty( $lists ) ) {
			$this->log( 'warning', 'Unsubscribe shortcode requested list mode with no lists configured; falling back to account mode.' );
			$mode = 'account';
		}

		return array(
			'mode' => $mode,
			'lists' => $lists,
			'confirm' => $confirm ? 1 : 0,
		);
	}

	/**
	 * @param array $request
	 *
	 * @return array
	 */
	protected function config_from_request( array $request ) {
		$mode = isset( $request['mb4wp_unsub_mode'] ) ? (string) $request['mb4wp_unsub_mode'] : '';
		$lists = isset( $request['mb4wp_unsub_lists'] ) ? (string) $request['mb4wp_unsub_lists'] : '';
		$confirm = isset( $request['mb4wp_unsub_confirm'] ) ? (string) $request['mb4wp_unsub_confirm'] : '';
		$signature = isset( $request['mb4wp_unsub_sig'] ) ? (string) $request['mb4wp_unsub_sig'] : '';

		$config = $this->resolve_config(
			array(
				'mode' => $mode,
				'lists' => $lists,
				'confirm' => $confirm,
			)
		);

		if( $signature === '' || ! hash_equals( $this->sign_config( $config ), $signature ) ) {
			return $this->resolve_config( array() );
		}

		return $config;
	}

	/**
	 * @param array $config
	 *
	 * @return string
	 */
	protected function sign_config( array $config ) {
		$payload = $config['mode'] . '|' . implode( ',', $config['lists'] ) . '|' . ( ! empty( $config['confirm'] ) ? '1' : '0' );
		return hash_hmac( 'sha256', $payload, wp_salt( 'nonce' ) );
	}

	/**
	 * @param string $email
	 * @param array  $config
	 */
	protected function apply_unsubscribe( $email, array $config ) {
		$mailblaze = new MB4WP_MailBlaze();

		if( $config['mode'] === 'list' ) {
			foreach( $config['lists'] as $list_id ) {
				if( ! $mailblaze->list_unsubscribe( $list_id, $email ) ) {
					$this->log( 'error', sprintf( 'Unsubscribe shortcode list unsubscribe failed on list %s.', $list_id ) );
				}
			}
			return;
		}

		if( ! $mailblaze->account_unsubscribe( $email ) ) {
			$this->log( 'error', 'Unsubscribe shortcode account unsubscribe failed.' );
		}
	}

	/**
	 * Create a hashed single-use token and email the confirmation link.
	 *
	 * @param string $email
	 * @param array  $config
	 */
	protected function send_confirmation( $email, array $config ) {
		$token = bin2hex( random_bytes( 32 ) );
		$hash = hash( 'sha256', $token );
		$payload = array(
			'email' => $email,
			'mode' => $config['mode'],
			'lists' => $config['lists'],
		);

		set_transient( $this->token_transient_key( $hash ), $payload, self::TOKEN_TTL );

		$link = add_query_arg( 'mb4wp_unsubscribe_confirm', $token, $this->current_url() );
		$subject = __( 'Confirm your unsubscribe request', 'mailblaze-for-wp' );
		$body = sprintf(
			/* translators: %s: confirmation URL */
			__( "Please confirm that you want to unsubscribe by opening this link:\n\n%s\n\nIf you did not request this, you can ignore this email.", 'mailblaze-for-wp' ),
			$link
		);

		$sent = wp_mail( $email, $subject, $body );
		if( ! $sent ) {
			$this->log( 'error', 'Unsubscribe confirmation email failed to send via wp_mail.' );
		}
	}

	/**
	 * @param array $config
	 * @param array $settings
	 * @param bool  $allow_redirect
	 *
	 * @return array
	 */
	protected function success_result( array $config, array $settings, $allow_redirect ) {
		$result = array(
			'type' => 'success',
			'message' => $settings['success_message'],
			'show_form' => true,
			'hide_form' => false,
			'clear_email' => true,
		);

		if( $allow_redirect && $settings['redirect_url'] !== '' ) {
			$result['redirect'] = $settings['redirect_url'];
		}

		return $result;
	}

	/**
	 * @param array $settings
	 *
	 * @return array
	 */
	protected function confirmation_result( array $settings ) {
		return array(
			'type' => 'success',
			'message' => $settings['confirmation_message'],
			'show_form' => true,
			'hide_form' => false,
			'clear_email' => true,
		);
	}

	/**
	 * Client IP from REMOTE_ADDR. Proxy headers are used only when REMOTE_ADDR is a trusted proxy.
	 *
	 * @return string
	 */
	public function get_client_ip() {
		$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? trim( (string) $_SERVER['REMOTE_ADDR'] ) : '';
		$trusted = apply_filters( 'mb4wp_unsubscribe_trusted_proxies', array() );
		if( ! is_array( $trusted ) ) {
			$trusted = array();
		}

		if( $remote !== '' && in_array( $remote, $trusted, true ) ) {
			$forwarded = '';
			if( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
				$parts = explode( ',', (string) $_SERVER['HTTP_X_FORWARDED_FOR'] );
				$forwarded = trim( $parts[0] );
			} elseif( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
				$forwarded = trim( (string) $_SERVER['HTTP_CF_CONNECTING_IP'] );
			}

			if( $forwarded !== '' && filter_var( $forwarded, FILTER_VALIDATE_IP ) ) {
				return $forwarded;
			}
		}

		if( $remote !== '' && filter_var( $remote, FILTER_VALIDATE_IP ) ) {
			return $remote;
		}

		return '0.0.0.0';
	}

	/**
	 * @param string $ip
	 * @param string $email
	 *
	 * @return bool
	 */
	public function is_rate_limited( $ip, $email ) {
		$ip_count = (int) get_transient( $this->rate_limit_key( 'ip', $ip ) );
		$email_count = (int) get_transient( $this->rate_limit_key( 'email', $email ) );

		return ( $ip_count >= self::RATE_LIMIT_IP ) || ( $email_count >= self::RATE_LIMIT_EMAIL );
	}

	/**
	 * @param string $ip
	 * @param string $email
	 */
	protected function increment_rate_limit( $ip, $email ) {
		$this->bump_counter( $this->rate_limit_key( 'ip', $ip ) );
		$this->bump_counter( $this->rate_limit_key( 'email', $email ) );
	}

	/**
	 * @param string $key
	 */
	protected function bump_counter( $key ) {
		$count = (int) get_transient( $key );
		set_transient( $key, $count + 1, self::RATE_LIMIT_WINDOW );
	}

	/**
	 * @param string $type
	 * @param string $value
	 *
	 * @return string
	 */
	protected function rate_limit_key( $type, $value ) {
		return 'mb4wp_unsub_rl_' . $type . '_' . md5( strtolower( (string) $value ) );
	}

	/**
	 * @param string $hash
	 *
	 * @return string
	 */
	protected function token_transient_key( $hash ) {
		return 'mb4wp_unsub_tok_' . $hash;
	}

	/**
	 * Reuse Spam-tab reCAPTCHA v3 keys from existing forms when configured.
	 *
	 * @return array
	 */
	public function get_recaptcha_keys() {
		$keys = apply_filters( 'mb4wp_unsubscribe_recaptcha_keys', null );
		if( is_array( $keys ) ) {
			return array(
				'site_key' => isset( $keys['site_key'] ) ? (string) $keys['site_key'] : '',
				'secret_key' => isset( $keys['secret_key'] ) ? (string) $keys['secret_key'] : '',
			);
		}

		if( ! function_exists( 'mb4wp_get_forms' ) ) {
			return array( 'site_key' => '', 'secret_key' => '' );
		}

		foreach( mb4wp_get_forms() as $form ) {
			if( empty( $form->settings['site_key'] ) || empty( $form->settings['secret_key'] ) ) {
				continue;
			}

			return array(
				'site_key' => (string) $form->settings['site_key'],
				'secret_key' => (string) $form->settings['secret_key'],
			);
		}

		return array( 'site_key' => '', 'secret_key' => '' );
	}

	/**
	 * @param array $request
	 *
	 * @return bool
	 */
	protected function verify_recaptcha( array $request ) {
		$keys = $this->get_recaptcha_keys();
		if( $keys['site_key'] === '' || $keys['secret_key'] === '' ) {
			return true;
		}

		$token = isset( $request['mb4wp_unsub_recaptcha'] ) ? (string) $request['mb4wp_unsub_recaptcha'] : '';
		if( $token === '' ) {
			return false;
		}

		$response = wp_remote_post(
			'https://www.google.com/recaptcha/api/siteverify',
			array(
				'timeout' => 8,
				'body' => array(
					'secret' => $keys['secret_key'],
					'response' => $token,
				),
			)
		);

		if( is_wp_error( $response ) ) {
			$this->log( 'error', 'Unsubscribe reCAPTCHA verification request failed.' );
			return false;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if( ! is_array( $body ) || empty( $body['success'] ) ) {
			return false;
		}

		if( isset( $body['score'] ) && (float) $body['score'] < 0.5 ) {
			return false;
		}

		return true;
	}

	/**
	 * @param mixed $lists
	 *
	 * @return array
	 */
	public function normalize_lists( $lists ) {
		if( is_string( $lists ) ) {
			$lists = preg_split( '/[\s,]+/', $lists );
		}

		if( ! is_array( $lists ) ) {
			return array();
		}

		$clean = array();
		foreach( $lists as $list ) {
			$list = strtolower( trim( (string) $list ) );
			if( $list === '' || ! preg_match( '/^[a-z0-9]+$/', $list ) ) {
				continue;
			}
			$clean[] = $list;
		}

		return array_values( array_unique( $clean ) );
	}

	/**
	 * @param string $email
	 *
	 * @return string
	 */
	protected function normalize_email( $email ) {
		return strtolower( trim( (string) $email ) );
	}

	/**
	 * Load lists on the Unsubscribe tab before the settings script reads the cache.
	 */
	public function maybe_prime_list_cache() {
		if( function_exists( 'is_admin' ) && ! is_admin() ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? (string) $_GET['page'] : '';
		if( $page !== 'mailblaze-for-wp-unsubscribe' ) {
			return;
		}

		if( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$this->ensure_lists_loaded();
	}

	/**
	 * Fetch lists when a saved API key has no cached lists yet.
	 *
	 * @return bool
	 */
	public function ensure_lists_loaded() {
		if( ! $this->api_key_is_saved() ) {
			return false;
		}

		if( ! empty( $this->get_available_lists() ) ) {
			return true;
		}

		try {
			$mailblaze = new MB4WP_MailBlaze();
			return (bool) $mailblaze->fetch_lists();
		} catch( Throwable $e ) {
			return false;
		}
	}

	/**
	 * @return bool
	 */
	protected function api_key_is_saved() {
		$options = array();
		if( function_exists( 'mb4wp_get_options' ) ) {
			$options = mb4wp_get_options();
		} else {
			$stored = get_option( 'mb4wp', array() );
			$options = is_array( $stored ) ? $stored : array();
		}

		return ! empty( $options['api_key'] );
	}

	/**
	 * Register the front-end stylesheet. Safe to call more than once.
	 */
	protected function register_unsubscribe_style() {
		if( ! function_exists( 'wp_enqueue_style' ) || ! defined( 'MB4WP_PLUGIN_URL' ) ) {
			return;
		}

		wp_enqueue_style(
			'mb4wp-unsubscribe',
			MB4WP_PLUGIN_URL . 'assets/css/unsubscribe.css',
			array(),
			defined( 'MB4WP_VERSION' ) ? MB4WP_VERSION : false
		);
	}

	/**
	 * Explain account-wide mode, or name the list and its blacklist behaviour.
	 *
	 * @param array $config
	 *
	 * @return string
	 */
	public function render_context_note( array $config ) {
		if( ! isset( $config['mode'] ) || $config['mode'] !== 'list' ) {
			return '<p class="mb4wp-unsubscribe-context">' . esc_html__( 'This unsubscribes the email address from every list in the account.', 'mailblaze-for-wp' ) . '</p>';
		}

		$labels = $this->list_labels( isset( $config['lists'] ) ? $config['lists'] : array() );
		$names = array();
		$blacklist_names = array();
		$unknown_names = array();
		foreach( $labels as $label ) {
			$names[] = $label['name'];
			if( $label['blacklist'] === 'yes' ) {
				$blacklist_names[] = $label['name'];
			} elseif( $label['blacklist'] !== 'no' ) {
				$unknown_names[] = $label['name'];
			}
		}

		if( empty( $names ) ) {
			$names[] = __( 'the selected list', 'mailblaze-for-wp' );
		}

		$name_list = implode( ', ', $names );
		$html = '<p class="mb4wp-unsubscribe-context mb4wp-unsubscribe-list-mode">' . esc_html( sprintf(
			/* translators: %s: list name or names */
			__( 'This unsubscribes the email address from %s.', 'mailblaze-for-wp' ),
			$name_list
		) ) . '</p>';

		if( ! empty( $blacklist_names ) ) {
			$html .= '<p class="mb4wp-unsubscribe-blacklist">' . esc_html( sprintf(
				/* translators: %s: list name or names */
				__( '%s adds unsubscribers to the blacklist, so the address is also blocked for the whole account.', 'mailblaze-for-wp' ),
				implode( ', ', $blacklist_names )
			) ) . '</p>';
		} elseif( ! empty( $unknown_names ) ) {
			$html .= '<p class="mb4wp-unsubscribe-blacklist">' . esc_html( sprintf(
				/* translators: %s: list name or names */
				__( 'If %s is set to add unsubscribers to the blacklist, the address is also blocked for the whole account.', 'mailblaze-for-wp' ),
				implode( ', ', $unknown_names )
			) ) . '</p>';
		}

		return $html;
	}

	/**
	 * @param array $list_ids
	 *
	 * @return array[]
	 */
	protected function list_labels( array $list_ids ) {
		$cached = array();
		foreach( $this->get_available_lists() as $list_id => $list ) {
			$uid = is_object( $list ) && ! empty( $list->id ) ? (string) $list->id : (string) $list_id;
			$name = is_object( $list ) && ! empty( $list->name ) ? (string) $list->name : $uid;
			$flag = '';
			if( is_object( $list ) && isset( $list->subscriber_unsubscribe_blacklist ) ) {
				$flag = strtolower( (string) $list->subscriber_unsubscribe_blacklist );
			}
			$cached[ $uid ] = array(
				'name' => $name,
				'blacklist' => $flag,
			);
		}

		$labels = array();
		foreach( $this->normalize_lists( $list_ids ) as $uid ) {
			if( isset( $cached[ $uid ] ) ) {
				$labels[] = $cached[ $uid ];
				continue;
			}
			$labels[] = array(
				'name' => $uid,
				'blacklist' => '',
			);
		}

		return $labels;
	}

	/**
	 * @return array
	 */
	protected function get_available_lists() {
		if( ! class_exists( 'MB4WP_MailBlaze' ) ) {
			return array();
		}

		$mailblaze = new MB4WP_MailBlaze();
		$lists = $mailblaze->get_cached_lists();
		return is_array( $lists ) ? $lists : array();
	}

	/**
	 * @return string
	 */
	protected function current_url() {
		if( function_exists( 'home_url' ) ) {
			$scheme = ( function_exists( 'is_ssl' ) && is_ssl() ) ? 'https://' : 'http://';
			$host = isset( $_SERVER['HTTP_HOST'] ) ? $_SERVER['HTTP_HOST'] : '';
			$uri = isset( $_SERVER['REQUEST_URI'] ) ? strtok( $_SERVER['REQUEST_URI'], '?' ) : '/';
			if( $host !== '' ) {
				return $scheme . $host . $uri;
			}
			return home_url( '/' );
		}

		return '/';
	}

	/**
	 * @param string $level
	 * @param string $message
	 */
	protected function log( $level, $message ) {
		try {
			$log = mb4wp( 'log' );
			if( is_object( $log ) && method_exists( $log, $level ) ) {
				$log->$level( $message );
			}
		} catch( Exception $e ) {
			// Logging must never break the visitor flow.
		}
	}
}
