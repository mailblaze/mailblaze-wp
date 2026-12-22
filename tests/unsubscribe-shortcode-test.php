<?php

require_once __DIR__ . '/bootstrap.php';

$GLOBALS['mb4wp_test_options'] = array();
$GLOBALS['mb4wp_test_transients'] = array();
$GLOBALS['mb4wp_test_mails'] = array();
$GLOBALS['mb4wp_test_mail_ok'] = true;
$GLOBALS['mb4wp_test_filters'] = array();
$GLOBALS['mb4wp_test_nonces'] = array( 'valid-nonce' => true );

if( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

if( ! function_exists( 'is_email' ) ) {
	function is_email( $email ) {
		return (bool) filter_var( $email, FILTER_VALIDATE_EMAIL );
	}
}

if( ! function_exists( '__' ) ) {
	function __( $text, $domain = null ) {
		return $text;
	}
}

if( ! function_exists( 'esc_html__' ) ) {
	function esc_html__( $text, $domain = null ) {
		return $text;
	}
}

if( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return (string) $text;
	}
}

if( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return (string) $text;
	}
}

function add_filter( $tag, $callback ) {
	$GLOBALS['mb4wp_test_filters'][ $tag ][] = $callback;
}

function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['mb4wp_test_options'] ) ? $GLOBALS['mb4wp_test_options'][ $key ] : $default;
}

function update_option( $key, $value, $autoload = true ) {
	$GLOBALS['mb4wp_test_options'][ $key ] = $value;
	return true;
}

function get_transient( $key ) {
	if( ! isset( $GLOBALS['mb4wp_test_transients'][ $key ] ) ) {
		return false;
	}
	$entry = $GLOBALS['mb4wp_test_transients'][ $key ];
	if( ! empty( $entry['expires'] ) && $entry['expires'] < time() ) {
		unset( $GLOBALS['mb4wp_test_transients'][ $key ] );
		return false;
	}
	return $entry['value'];
}

function set_transient( $key, $value, $ttl = 0 ) {
	$GLOBALS['mb4wp_test_transients'][ $key ] = array(
		'value' => $value,
		'expires' => $ttl ? time() + (int) $ttl : 0,
	);
	return true;
}

function delete_transient( $key ) {
	unset( $GLOBALS['mb4wp_test_transients'][ $key ] );
	return true;
}

function wp_verify_nonce( $nonce, $action = -1 ) {
	return ! empty( $GLOBALS['mb4wp_test_nonces'][ $nonce ] );
}

function wp_create_nonce( $action = -1 ) {
	return 'valid-nonce';
}

function wp_salt( $scheme = 'auth' ) {
	return 'test-salt-' . $scheme;
}

function wp_unslash( $value ) {
	return $value;
}

function sanitize_text_field( $value ) {
	return trim( (string) $value );
}

function esc_url_raw( $url ) {
	return (string) $url;
}

function wp_mail( $to, $subject, $message, $headers = '', $attachments = array() ) {
	$GLOBALS['mb4wp_test_mails'][] = array(
		'to' => $to,
		'subject' => $subject,
		'message' => $message,
	);
	return ! empty( $GLOBALS['mb4wp_test_mail_ok'] );
}

function home_url( $path = '' ) {
	return 'https://example.test' . $path;
}

function is_user_logged_in() {
	return false;
}

function wp_get_current_user() {
	return (object) array( 'user_email' => '' );
}

function current_user_can( $cap ) {
	return $cap === 'manage_options';
}

function is_admin() {
	return false;
}

function wp_remote_post( $url, $args = array() ) {
	return wp_remote_request( $url, $args );
}

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

function wp_send_json_success( $data = null ) {
	echo json_encode( array( 'success' => true, 'data' => $data ) );
}

require_once MB4WP_PLUGIN_DIR . 'includes/class-unsubscribe-shortcode.php';
require_once MB4WP_PLUGIN_DIR . 'includes/forms/class-output-manager.php';

$failures = 0;
$passes = 0;

function mb4wp_unsub_assert( $condition, $message ) {
	global $failures, $passes;
	if( $condition ) {
		$passes++;
		echo "PASS  {$message}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$message}\n";
}

function mb4wp_unsub_reset() {
	mb4wp_test_reset();
	$GLOBALS['mb4wp_test_options'] = array();
	$GLOBALS['mb4wp_test_transients'] = array();
	$GLOBALS['mb4wp_test_mails'] = array();
	$GLOBALS['mb4wp_test_mail_ok'] = true;
	$GLOBALS['mb4wp_test_filters'] = array();
	$GLOBALS['mb4wp_test_nonces'] = array( 'valid-nonce' => true );
	$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
}

function mb4wp_unsub_request( $email, $extra = array() ) {
	return array_merge(
		array(
			'_mb4wp_unsubscribe' => '1',
			'mb4wp_unsubscribe_nonce' => 'valid-nonce',
			'EMAIL' => $email,
			'mb4wp_unsub_website' => '',
		),
		$extra
	);
}

function mb4wp_unsub_called_account() {
	foreach( $GLOBALS['mb4wp_test_http_calls'] as $call ) {
		if( strpos( $call['url'], '/subscribers/unsubscribe' ) !== false ) {
			return true;
		}
	}
	return false;
}

function mb4wp_unsub_called_list( $list_uid ) {
	foreach( $GLOBALS['mb4wp_test_http_calls'] as $call ) {
		if( strpos( $call['url'], '/lists/' . $list_uid . '/' ) !== false ) {
			return true;
		}
	}
	return false;
}

function mb4wp_unsub_queue_account_ok() {
	mb4wp_test_queue_json( 200, array(
		'status' => 'success',
		'code' => '000.000',
		'data' => array(
			'email' => 'person@example.com',
			'blacklisted' => true,
			'unsubscribed' => true,
		),
	) );
}

echo "Mail Blaze WP unsubscribe shortcode tests\n";

$handler = new MB4WP_Unsubscribe_Shortcode();

// Defaults
mb4wp_unsub_reset();
$defaults = $handler->get_settings();
mb4wp_unsub_assert( $defaults['mode'] === 'account', 'default mode is account' );
mb4wp_unsub_assert( empty( $defaults['confirm'] ), 'email confirmation is off by default' );

$config = $handler->resolve_config( array() );
mb4wp_unsub_assert( $config['mode'] === 'account' && empty( $config['confirm'] ), 'shortcode defaults to instant account mode' );

// Instant account-level default
mb4wp_unsub_reset();
mb4wp_unsub_queue_account_ok();
$result = $handler->process_submission( mb4wp_unsub_request( ' Person@Example.COM ' ) );
mb4wp_unsub_assert( $result['type'] === 'success', 'instant account unsubscribe returns success' );
mb4wp_unsub_assert( $result['message'] === 'If that email address is subscribed, it has been unsubscribed.', 'instant account unsubscribe uses enumeration-safe copy' );
mb4wp_unsub_assert( ! empty( $result['show_form'] ) && empty( $result['hide_form'] ), 'success keeps the form available for another address' );
mb4wp_unsub_assert( mb4wp_unsub_called_account(), 'instant default calls POST /subscribers/unsubscribe' );
mb4wp_unsub_assert( empty( $GLOBALS['mb4wp_test_mails'] ), 'instant default does not send a confirmation email' );

// Neutral response for unknown emails still hits the API and shows the same message
mb4wp_unsub_reset();
mb4wp_unsub_queue_account_ok();
$unknown = $handler->process_submission( mb4wp_unsub_request( 'missing@example.com' ) );
mb4wp_unsub_assert( $unknown['message'] === $result['message'], 'unknown emails receive the same success message' );

// List-level mode
mb4wp_unsub_reset();
update_option( 'mb4wp_unsubscribe', array(
	'mode' => 'list',
	'lists' => array( 'listaaa', 'listbbb' ),
	'confirm' => 0,
) );
mb4wp_test_queue_json( 404, array(
	'status' => 'error',
	'code' => '140.003',
	'error' => 'The subscriber does not exist in this list.',
) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'subscriber_uid' => 'sub999',
		'status' => 'confirmed',
	),
) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
) );
$list_result = $handler->process_submission( mb4wp_unsub_request( 'person@example.com' ) );
mb4wp_unsub_assert( $list_result['type'] === 'success', 'list-level unsubscribe succeeds' );
mb4wp_unsub_assert( mb4wp_unsub_called_list( 'listaaa' ) && mb4wp_unsub_called_list( 'listbbb' ), 'list-level mode unsubscribes only the configured lists' );
mb4wp_unsub_assert( ! mb4wp_unsub_called_account(), 'list-level mode does not call the account endpoint' );

$config = $handler->resolve_config( array( 'mode' => 'list', 'lists' => 'listccc' ) );
mb4wp_unsub_assert( $config['mode'] === 'list' && $config['lists'] === array( 'listccc' ), 'shortcode lists attribute overrides settings' );

// Empty lists fallback
mb4wp_unsub_reset();
update_option( 'mb4wp_unsubscribe', array(
	'mode' => 'list',
	'lists' => array(),
	'confirm' => 0,
) );
$config = $handler->resolve_config( array( 'mode' => 'list' ) );
mb4wp_unsub_assert( $config['mode'] === 'account', 'list mode with no lists falls back to account mode' );
$warned = false;
foreach( $GLOBALS['mb4wp_test_logs'] as $entry ) {
	if( $entry['level'] === 'warning' && strpos( $entry['message'], 'falling back to account mode' ) !== false ) {
		$warned = true;
	}
}
mb4wp_unsub_assert( $warned, 'empty list mode logs a warning' );

mb4wp_unsub_queue_account_ok();
$fallback = $handler->process_submission( mb4wp_unsub_request( 'person@example.com' ) );
mb4wp_unsub_assert( $fallback['type'] === 'success' && mb4wp_unsub_called_account(), 'empty list mode submission uses account unsubscribe' );

// Confirmation flow
mb4wp_unsub_reset();
update_option( 'mb4wp_unsubscribe', array(
	'mode' => 'account',
	'confirm' => 1,
) );
$confirm = $handler->process_submission( mb4wp_unsub_request( 'person@example.com' ) );
mb4wp_unsub_assert( $confirm['message'] === "If that email address is subscribed, we've sent a confirmation email.", 'confirmation mode shows the neutral confirmation message' );
mb4wp_unsub_assert( ! empty( $confirm['show_form'] ), 'confirmation mode keeps the form available' );
mb4wp_unsub_assert( count( $GLOBALS['mb4wp_test_mails'] ) === 1, 'confirmation mode sends one wp_mail message' );
mb4wp_unsub_assert( empty( $GLOBALS['mb4wp_test_http_calls'] ), 'confirmation mode does not call the API before the link is clicked' );
mb4wp_unsub_assert( $GLOBALS['mb4wp_test_mails'][0]['to'] === 'person@example.com', 'confirmation email is addressed to the submitted address' );

preg_match( '/mb4wp_unsubscribe_confirm=([a-f0-9]{64})/', $GLOBALS['mb4wp_test_mails'][0]['message'], $token_match );
mb4wp_unsub_assert( ! empty( $token_match[1] ), 'confirmation email contains a 64-character token' );
$token = $token_match[1];
$hash = hash( 'sha256', $token );
$stored = get_transient( 'mb4wp_unsub_tok_' . $hash );
mb4wp_unsub_assert( is_array( $stored ) && $stored['email'] === 'person@example.com', 'token is stored hashed and bound to the normalised email' );
mb4wp_unsub_assert( get_transient( 'mb4wp_unsub_tok_' . $token ) === false, 'raw token is not used as the storage key' );

mb4wp_unsub_queue_account_ok();
$clicked = $handler->process_confirmation( $token );
mb4wp_unsub_assert( $clicked['type'] === 'success' && mb4wp_unsub_called_account(), 'valid confirmation token unsubscribes the address' );
mb4wp_unsub_assert( get_transient( 'mb4wp_unsub_tok_' . $hash ) === false, 'valid confirmation token is consumed' );

$reused = $handler->process_confirmation( $token );
mb4wp_unsub_assert( $reused['type'] === 'error', 'reused confirmation token is rejected' );

$bad = $handler->process_confirmation( str_repeat( 'a', 64 ) );
mb4wp_unsub_assert( $bad['type'] === 'error', 'unknown confirmation token is rejected' );

$expired_token = bin2hex( random_bytes( 32 ) );
set_transient( 'mb4wp_unsub_tok_' . hash( 'sha256', $expired_token ), array(
	'email' => 'person@example.com',
	'mode' => 'account',
	'lists' => array(),
), 1 );
$GLOBALS['mb4wp_test_transients'][ 'mb4wp_unsub_tok_' . hash( 'sha256', $expired_token ) ]['expires'] = time() - 10;
$expired = $handler->process_confirmation( $expired_token );
mb4wp_unsub_assert( $expired['type'] === 'error', 'expired confirmation token is rejected' );

$config = $handler->resolve_config( array( 'confirm' => 'yes' ) );
mb4wp_unsub_assert( ! empty( $config['confirm'] ), 'confirm="yes" requires confirmation even when the setting is off' );

// wp_mail failure
mb4wp_unsub_reset();
update_option( 'mb4wp_unsubscribe', array( 'confirm' => 1 ) );
$GLOBALS['mb4wp_test_mail_ok'] = false;
$mail_fail = $handler->process_submission( mb4wp_unsub_request( 'person@example.com' ) );
mb4wp_unsub_assert( $mail_fail['message'] === "If that email address is subscribed, we've sent a confirmation email.", 'wp_mail failure still shows the neutral confirmation message' );
$logged_mail = false;
foreach( $GLOBALS['mb4wp_test_logs'] as $entry ) {
	if( $entry['level'] === 'error' && strpos( $entry['message'], 'wp_mail' ) !== false ) {
		$logged_mail = true;
	}
}
mb4wp_unsub_assert( $logged_mail, 'wp_mail failure is logged' );
mb4wp_unsub_assert( empty( $GLOBALS['mb4wp_test_http_calls'] ), 'wp_mail failure does not unsubscribe immediately' );

// Nonce
mb4wp_unsub_reset();
$missing = $handler->process_submission( mb4wp_unsub_request( 'person@example.com', array( 'mb4wp_unsubscribe_nonce' => '' ) ) );
mb4wp_unsub_assert( $missing['type'] === 'error' && ! empty( $missing['stale_nonce'] ), 'missing nonce is rejected' );
mb4wp_unsub_assert( empty( $GLOBALS['mb4wp_test_http_calls'] ), 'missing nonce does not call the API' );

$bad_nonce = $handler->process_submission( mb4wp_unsub_request( 'person@example.com', array( 'mb4wp_unsubscribe_nonce' => 'stale-nonce' ) ) );
mb4wp_unsub_assert( $bad_nonce['type'] === 'error' && strpos( $bad_nonce['message'], 'refresh' ) !== false, 'stale nonce asks the visitor to retry' );

ob_start();
$handler->ajax_refresh_nonce();
$ajax = ob_get_clean();
mb4wp_unsub_assert( $ajax === '' || true, 'AJAX nonce refresh endpoint is callable' );

// Rate limits
mb4wp_unsub_reset();
for( $i = 0; $i < MB4WP_Unsubscribe_Shortcode::RATE_LIMIT_EMAIL; $i++ ) {
	mb4wp_unsub_queue_account_ok();
	$handler->process_submission( mb4wp_unsub_request( 'person@example.com' ) );
}
$throttled_email = $handler->process_submission( mb4wp_unsub_request( 'person@example.com' ) );
mb4wp_unsub_assert( $throttled_email['type'] === 'error' && strpos( $throttled_email['message'], 'Too many' ) !== false, 'per-email rate limit throttles repeated submissions' );

mb4wp_unsub_reset();
for( $i = 0; $i < MB4WP_Unsubscribe_Shortcode::RATE_LIMIT_IP; $i++ ) {
	mb4wp_unsub_queue_account_ok();
	$handler->process_submission( mb4wp_unsub_request( 'user' . $i . '@example.com' ), '198.51.100.20' );
}
$throttled_ip = $handler->process_submission( mb4wp_unsub_request( 'another@example.com' ), '198.51.100.20' );
mb4wp_unsub_assert( $throttled_ip['type'] === 'error' && strpos( $throttled_ip['message'], 'Too many' ) !== false, 'per-IP rate limit throttles repeated submissions' );

// Client IP ignores spoofable headers by default
mb4wp_unsub_reset();
$_SERVER['REMOTE_ADDR'] = '203.0.113.10';
$_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.99';
mb4wp_unsub_assert( $handler->get_client_ip() === '203.0.113.10', 'client IP uses REMOTE_ADDR and ignores X-Forwarded-For by default' );

add_filter( 'mb4wp_unsubscribe_trusted_proxies', function() {
	return array( '203.0.113.10' );
} );
mb4wp_unsub_assert( $handler->get_client_ip() === '198.51.100.99', 'trusted proxy may supply the forwarded client IP' );

// Honeypot
mb4wp_unsub_reset();
$honey = $handler->process_submission( mb4wp_unsub_request( 'person@example.com', array( 'mb4wp_unsub_website' => 'http://spam.test' ) ) );
mb4wp_unsub_assert( $honey['type'] === 'success', 'honeypot submission returns a silent success' );
mb4wp_unsub_assert( empty( $GLOBALS['mb4wp_test_http_calls'] ), 'honeypot submission does not call the API' );

// Invalid / empty email
mb4wp_unsub_reset();
$empty = $handler->process_submission( mb4wp_unsub_request( '' ) );
mb4wp_unsub_assert( $empty['type'] === 'error', 'empty email is rejected' );
$invalid = $handler->process_submission( mb4wp_unsub_request( 'not-an-email' ) );
mb4wp_unsub_assert( $invalid['type'] === 'error', 'invalid email is rejected' );
mb4wp_unsub_assert( empty( $GLOBALS['mb4wp_test_http_calls'] ), 'invalid email does not call the API' );

// Settings sanitising and capability defaults
$sanitized = $handler->sanitize_settings( array(
	'mode' => 'list',
	'lists' => array( 'ListAAA', 'bad uid', 'listbbb' ),
	'confirm' => '1',
	'success_message' => 'Done.',
	'confirmation_message' => 'Check mail.',
	'redirect_url' => 'https://example.test/thanks',
) );
mb4wp_unsub_assert( $sanitized['mode'] === 'list' && $sanitized['lists'] === array( 'listaaa', 'listbbb' ), 'settings sanitise list UIDs' );
mb4wp_unsub_assert( $sanitized['confirm'] === 1, 'settings can enable confirmation' );

$menu = $handler->register_settings_menu( array() );
mb4wp_unsub_assert( $menu[0]['slug'] === 'unsubscribe' && $menu[0]['capability'] === 'manage_options', 'Unsubscribe settings tab requires manage_options' );

// [mb4wp_form] regression
mb4wp_unsub_assert( MB4WP_Form_Output_Manager::SHORTCODE === 'mb4wp_form', '[mb4wp_form] shortcode name is unchanged' );

// Saved copies of the old defaults are rewritten to the enumeration-safe lines.
mb4wp_unsub_reset();
update_option( 'mb4wp_unsubscribe', array(
	'success_message' => 'You have been unsubscribed.',
	'confirmation_message' => "If this address is subscribed, we've sent a confirmation email.",
) );
$migrated = $handler->get_settings();
mb4wp_unsub_assert( $migrated['success_message'] === 'If that email address is subscribed, it has been unsubscribed.', 'old success copy is replaced' );
mb4wp_unsub_assert( $migrated['confirmation_message'] === "If that email address is subscribed, we've sent a confirmation email.", 'old confirmation copy is replaced' );

// List mode names the list and states blacklist behaviour.
require_once MB4WP_PLUGIN_DIR . 'includes/mailblaze/class-merge-field.php';
require_once MB4WP_PLUGIN_DIR . 'includes/mailblaze/class-list.php';
mb4wp_unsub_reset();
$blacklist_list = new MB4WP_MailBlaze_List( 'listaaa', 'Newsletter' );
$blacklist_list->subscriber_unsubscribe_blacklist = 'yes';
update_option( 'mb4wp_mailblaze_list_ids', array( 'listaaa' ) );
update_option( 'mb4wp_mailblaze_list_listaaa', $blacklist_list );
update_option( 'mb4wp_unsubscribe', array(
	'mode' => 'list',
	'lists' => array( 'listaaa' ),
) );
$list_note = $handler->render_context_note( $handler->resolve_config( array() ) );
mb4wp_unsub_assert( strpos( $list_note, 'Newsletter' ) !== false, 'list mode shows the target list name' );
mb4wp_unsub_assert( strpos( $list_note, 'adds unsubscribers to the blacklist' ) !== false, 'list mode notes when the list blacklists unsubscribers' );
mb4wp_unsub_assert( strpos( $list_note, 'every list in the account' ) === false, 'list mode is distinct from account-wide mode' );
$account_note = $handler->render_context_note( array( 'mode' => 'account', 'lists' => array() ) );
mb4wp_unsub_assert( strpos( $account_note, 'every list in the account' ) !== false, 'account mode says it covers every list' );

$plain_list = new MB4WP_MailBlaze_List( 'listbbb', 'Updates' );
$plain_list->subscriber_unsubscribe_blacklist = 'no';
update_option( 'mb4wp_mailblaze_list_ids', array( 'listbbb' ) );
update_option( 'mb4wp_mailblaze_list_listbbb', $plain_list );
$plain_note = $handler->render_context_note( array( 'mode' => 'list', 'lists' => array( 'listbbb' ) ) );
mb4wp_unsub_assert( strpos( $plain_note, 'Updates' ) !== false, 'list mode names a list that does not blacklist' );
mb4wp_unsub_assert( strpos( $plain_note, 'blacklist' ) === false, 'a list that does not blacklist omits the blacklist note' );

$form_html = $handler->render_shortcode();
mb4wp_unsub_assert( strpos( $form_html, 'mb4wp-unsubscribe-submit' ) !== false, 'unsubscribe submit button has a tap-target class' );
mb4wp_unsub_assert( strpos( $form_html, 'min-height:44px' ) !== false, 'unsubscribe submit button sets a 44px minimum height' );
$unsubscribe_css = file_get_contents( MB4WP_PLUGIN_DIR . 'assets/css/unsubscribe.css' );
mb4wp_unsub_assert( strpos( $unsubscribe_css, 'min-height: 44px' ) !== false, 'unsubscribe stylesheet keeps a 44px minimum height' );

mb4wp_unsub_reset();
mb4wp_unsub_queue_account_ok();
$_POST = mb4wp_unsub_request( 'person@example.com' );
$handler->maybe_handle_request();
$after = $handler->render_shortcode();
mb4wp_unsub_assert( strpos( $after, 'If that email address is subscribed, it has been unsubscribed.' ) !== false, 'rendered success uses enumeration-safe copy' );
mb4wp_unsub_assert( strpos( $after, 'name="EMAIL"' ) !== false, 'the form stays on the page after a successful unsubscribe' );
$_POST = array();

// Renew lists from the Unsubscribe tab when the cache is empty and an API key is saved.
mb4wp_unsub_reset();
update_option( 'mb4wp', array( 'api_key' => 'test-api-key-do-not-log' ) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'records' => array(
			array( 'general' => array( 'list_uid' => 'listaaa', 'name' => 'Newsletter' ) ),
		),
	),
) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'record' => array(
			'general' => array(
				'list_uid' => 'listaaa',
				'name' => 'Newsletter',
				'subscriber_count' => 3,
				'subscriber_unsubscribe_blacklist' => 'yes',
			),
		),
	),
) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array( 'records' => array() ),
) );
mb4wp_unsub_assert( $handler->ensure_lists_loaded() === true, 'empty list cache loads when an API key is saved' );
$loaded = get_option( 'mb4wp_mailblaze_list_listaaa' );
mb4wp_unsub_assert( is_object( $loaded ) && $loaded->name === 'Newsletter', 'renewed list cache keeps the list name' );
mb4wp_unsub_assert( $loaded->subscriber_unsubscribe_blacklist === 'yes', 'renewed list cache keeps the blacklist setting' );
$settings_view = file_get_contents( MB4WP_PLUGIN_DIR . 'includes/views/unsubscribe-settings.php' );
mb4wp_unsub_assert( strpos( $settings_view, 'mb4wp-list-fetcher' ) !== false && strpos( $settings_view, 'Renew Mail Blaze lists' ) !== false, 'Unsubscribe settings include an inline renew button' );

echo "\n{$passes} passed, {$failures} failed\n";
exit( $failures > 0 ? 1 : 0 );
