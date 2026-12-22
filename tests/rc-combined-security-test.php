<?php
/**
 * Combined v1.3.0 RC regression: features from MBDI-1343–1346 load together,
 * and the security checks that span admin, shortcode, and packaging.
 */

require_once __DIR__ . '/bootstrap.php';

define( 'MB4WP_TESTING', true );

$GLOBALS['mb4wp_test_options'] = array();
$GLOBALS['mb4wp_test_transients'] = array();
$GLOBALS['mb4wp_test_mails'] = array();
$GLOBALS['mb4wp_test_mail_ok'] = true;
$GLOBALS['mb4wp_test_nonces'] = array( 'valid-nonce' => true );
$GLOBALS['mb4wp_test_current_cap'] = true;
$GLOBALS['mb4wp_test_denied'] = false;
$GLOBALS['mb4wp_test_user_login'] = 'adminuser';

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
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if( ! function_exists( 'esc_html' ) ) {
	function esc_html( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if( ! function_exists( 'esc_textarea' ) ) {
	function esc_textarea( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $text ) {
		return trim( strip_tags( (string) $text ) );
	}
}
if( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/', '', (string) $key ) );
	}
}
if( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return $value;
	}
}
if( ! function_exists( 'admin_url' ) ) {
	function admin_url( $path = '' ) {
		return 'https://example.test/wp-admin/' . ltrim( $path, '/' );
	}
}
if( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $cap ) {
		return ! empty( $GLOBALS['mb4wp_test_current_cap'] ) && $cap === 'manage_options';
	}
}
if( ! function_exists( 'wp_verify_nonce' ) ) {
	function wp_verify_nonce( $nonce, $action = -1 ) {
		return ! empty( $GLOBALS['mb4wp_test_nonces'][ $nonce ] );
	}
}
if( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( $action = -1 ) {
		return 'valid-nonce';
	}
}
if( ! function_exists( 'wp_salt' ) ) {
	function wp_salt( $scheme = 'auth' ) {
		return 'test-salt-' . $scheme;
	}
}
if( ! function_exists( 'get_option' ) ) {
	function get_option( $key, $default = false ) {
		return array_key_exists( $key, $GLOBALS['mb4wp_test_options'] ) ? $GLOBALS['mb4wp_test_options'][ $key ] : $default;
	}
}
if( ! function_exists( 'update_option' ) ) {
	function update_option( $key, $value, $autoload = true ) {
		$GLOBALS['mb4wp_test_options'][ $key ] = $value;
		return true;
	}
}
if( ! function_exists( 'get_transient' ) ) {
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
}
if( ! function_exists( 'set_transient' ) ) {
	function set_transient( $key, $value, $ttl = 0 ) {
		$GLOBALS['mb4wp_test_transients'][ $key ] = array(
			'value' => $value,
			'expires' => $ttl ? time() + (int) $ttl : 0,
		);
		return true;
	}
}
if( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $key ) {
		unset( $GLOBALS['mb4wp_test_transients'][ $key ] );
		return true;
	}
}
if( ! function_exists( 'wp_mail' ) ) {
	function wp_mail( $to, $subject, $message, $headers = '', $attachments = array() ) {
		$GLOBALS['mb4wp_test_mails'][] = array(
			'to' => $to,
			'subject' => $subject,
			'message' => $message,
		);
		return ! empty( $GLOBALS['mb4wp_test_mail_ok'] );
	}
}
if( ! function_exists( 'home_url' ) ) {
	function home_url( $path = '' ) {
		return 'https://example.test' . $path;
	}
}
if( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in() {
		return false;
	}
}
if( ! function_exists( 'wp_get_current_user' ) ) {
	function wp_get_current_user() {
		return (object) array(
			'user_login' => $GLOBALS['mb4wp_test_user_login'],
			'user_email' => '',
		);
	}
}
if( ! function_exists( 'is_admin' ) ) {
	function is_admin() {
		return false;
	}
}
if( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return (string) $url;
	}
}
if( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' );
	}
}
if( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $args, $url = '' ) {
		return $url . ( strpos( $url, '?' ) === false ? '?' : '&' ) . http_build_query( $args );
	}
}
if( ! function_exists( 'wp_safe_redirect' ) ) {
	function wp_safe_redirect( $url ) {
		$GLOBALS['mb4wp_test_redirect'] = $url;
		return true;
	}
}
if( ! function_exists( 'selected' ) ) {
	function selected( $selected, $current = true, $echo = true ) {
		$result = ( (string) $selected === (string) $current ) ? ' selected="selected"' : '';
		if( $echo ) {
			echo $result;
		}
		return $result;
	}
}
if( ! function_exists( 'checked' ) ) {
	function checked( $checked, $current = true, $echo = true ) {
		$result = ( $checked == $current ) ? ' checked="checked"' : '';
		if( $echo ) {
			echo $result;
		}
		return $result;
	}
}
if( ! function_exists( 'wp_nonce_field' ) ) {
	function wp_nonce_field( $action, $name ) {
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="valid-nonce" />';
	}
}
if( ! function_exists( 'submit_button' ) ) {
	function submit_button( $text ) {
		echo '<input type="submit" value="' . esc_attr( $text ) . '" />';
	}
}
if( ! function_exists( '_e' ) ) {
	function _e( $text, $domain = null ) {
		echo $text;
	}
}
if( ! function_exists( 'get_locale' ) ) {
	function get_locale() {
		return 'en_US';
	}
}
if( ! function_exists( 'add_action' ) ) {
	function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		return true;
	}
}
if( ! function_exists( 'do_action' ) ) {
	function do_action( $tag ) {
		return true;
	}
}
if( ! function_exists( 'wp_die' ) ) {
	function wp_die( $message = '' ) {
		$GLOBALS['mb4wp_test_denied'] = true;
		throw new RuntimeException( 'wp_die' );
	}
}
if( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}
$_SERVER['HTTP_HOST'] = 'example.test';

require_once MB4WP_PLUGIN_DIR . 'includes/admin/class-admin-messages.php';
require_once MB4WP_PLUGIN_DIR . 'includes/admin/class-admin-tools.php';
require_once MB4WP_PLUGIN_DIR . 'includes/admin/class-admin-subscribers.php';
require_once MB4WP_PLUGIN_DIR . 'includes/class-unsubscribe-shortcode.php';
require_once MB4WP_PLUGIN_DIR . 'includes/forms/class-output-manager.php';
require_once MB4WP_PLUGIN_DIR . 'includes/update-checker.php';

$failures = 0;
$passes = 0;

function mb4wp_rc_assert( $condition, $message ) {
	global $failures, $passes;
	if( $condition ) {
		$passes++;
		echo "PASS  {$message}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$message}\n";
}

function mb4wp_rc_contains_raw( $haystack, $needle ) {
	return strpos( (string) $haystack, (string) $needle ) !== false;
}

echo "Mail Blaze WP v1.3.0 RC combined security tests\n";

mb4wp_rc_assert( class_exists( 'MB4WP_Admin_Subscribers' ), 'admin subscribers class loads with the shortcode and updater' );
mb4wp_rc_assert( class_exists( 'MB4WP_Unsubscribe_Shortcode' ), 'unsubscribe shortcode class loads on the combined RC' );
mb4wp_rc_assert( function_exists( 'mb4wp_register_update_checker' ), 'update checker registers on the combined RC' );
mb4wp_rc_assert( MB4WP_Form_Output_Manager::SHORTCODE === 'mb4wp_form', '[mb4wp_form] shortcode name is unchanged' );
mb4wp_rc_assert( function_exists( 'mb4wp_show_form' ) || is_readable( MB4WP_PLUGIN_DIR . 'includes/forms/functions.php' ), 'mb4wp_show_form remains available' );

$header = file_get_contents( MB4WP_PLUGIN_DIR . 'mailblaze-wp.php' );
$readme = file_get_contents( MB4WP_PLUGIN_DIR . 'readme.txt' );
mb4wp_rc_assert( strpos( $header, 'Version: 1.3.0' ) !== false, 'plugin header is 1.3.0' );
mb4wp_rc_assert( strpos( $header, "define( 'MB4WP_VERSION', '1.3.0' );" ) !== false, 'MB4WP_VERSION is 1.3.0' );
mb4wp_rc_assert( strpos( $readme, 'Stable tag: 1.3.0' ) !== false, 'readme stable tag is 1.3.0' );
mb4wp_rc_assert( strpos( $header, 'MB4WP_Admin_Subscribers' ) !== false, 'combined bootstrap loads the Subscribers screen' );
mb4wp_rc_assert( strpos( $header, 'MB4WP_Unsubscribe_Shortcode' ) !== false, 'combined bootstrap loads the unsubscribe shortcode' );
mb4wp_rc_assert( strpos( $header, 'mb4wp_register_update_checker' ) !== false, 'combined bootstrap registers the updater' );

$integrations = array(
	'contact-form-7' => 'integrations/contact-form-7/class-contact-form-7.php',
	'woocommerce' => 'integrations/woocommerce/class-woocommerce.php',
	'gravity-forms' => 'integrations/gravity-forms/class-gravity-forms.php',
	'wpforms' => 'integrations/wpforms/class-wpforms.php',
);
foreach( $integrations as $slug => $relative ) {
	mb4wp_rc_assert( is_readable( MB4WP_PLUGIN_DIR . $relative ), $slug . ' integration file is present' );
}

$js_files = array(
	'assets/js/unsubscribe.js',
	'assets/js/subscribers-admin.js',
);
foreach( $js_files as $js ) {
	$contents = file_get_contents( MB4WP_PLUGIN_DIR . $js );
	mb4wp_rc_assert( stripos( $contents, 'api_key' ) === false && stripos( $contents, 'api-key' ) === false, $js . ' does not contain an API key' );
}

$screen = new MB4WP_Admin_Subscribers(
	new MB4WP_Admin_Messages(),
	new MB4WP_MailBlaze(),
	new MB4WP_Admin_Tools()
);

$xss_email = '"><script>alert(1)</script>@example.com';
$xss_name = '<img src=x onerror=alert(1)>';
$xss_list = 'List <script>alert(2)</script>';
$xss_field = '"><svg/onload=alert(3)>';

ob_start();
$screen->render_field_input(
	(object) array(
		'tag' => 'COMPANY',
		'label' => $xss_name,
		'required' => 'no',
		'type' => (object) array( 'identifier' => 'text' ),
	),
	$xss_field
);
$field_html = ob_get_clean();
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $field_html, $xss_field ), 'custom field values are escaped in the edit form' );
mb4wp_rc_assert( mb4wp_rc_contains_raw( $field_html, esc_attr( $xss_field ) ), 'escaped custom field value is present' );

ob_start();
$screen->render_field_input(
	(object) array(
		'tag' => 'BIO',
		'label' => 'Bio',
		'required' => 'no',
		'type' => (object) array( 'identifier' => 'textarea' ),
	),
	$xss_name
);
$textarea_html = ob_get_clean();
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $textarea_html, '<img src=x' ), 'textarea custom field values are escaped' );

$search = array(
	'email' => $xss_email,
	'found' => true,
	'error' => '',
	'not_found_message' => '',
	'rows' => array(
		array(
			'list_uid' => 'listaaa',
			'list_name' => $xss_list,
			'status' => 'confirmed',
			'subscriber_uid' => 'sub123',
			'details' => (object) array(
				'FNAME' => $xss_name,
				'LNAME' => 'Lee',
				'COMPANY' => $xss_field,
			),
			'fields' => array(
				(object) array(
					'tag' => 'COMPANY',
					'label' => $xss_name,
					'required' => 'no',
					'type' => (object) array( 'identifier' => 'text' ),
				),
			),
		),
	),
);
$lists = array( 'listaaa' => $xss_list );
$edit_list_uid = 'listaaa';
$admin = $screen;
$messages = new MB4WP_Admin_Messages();
ob_start();
include MB4WP_PLUGIN_DIR . 'includes/views/subscribers.php';
$view_html = ob_get_clean();
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $view_html, '<script>alert(1)</script>' ), 'subscriber email XSS is escaped in the admin view' );
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $view_html, '<script>alert(2)</script>' ), 'list name XSS is escaped in the admin view' );
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $view_html, '<img src=x onerror=alert(1)>' ), 'subscriber name XSS is escaped in the admin view' );
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $view_html, $GLOBALS['mb4wp_test_api_key'] ), 'admin subscribers view does not expose the API key' );

$opts = array(
	'mode' => 'account',
	'lists' => array( 'listaaa' ),
	'confirm' => 0,
	'success_message' => $xss_name,
	'confirmation_message' => $xss_field,
	'redirect_url' => 'https://example.test/thanks',
);
$lists = array(
	'listaaa' => (object) array(
		'id' => 'listaaa',
		'name' => $xss_list,
	),
);
ob_start();
include MB4WP_PLUGIN_DIR . 'includes/views/unsubscribe-settings.php';
$settings_html = ob_get_clean();
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $settings_html, '<img src=x onerror=alert(1)>' ), 'unsubscribe success message XSS is escaped' );
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $settings_html, '<script>alert(2)</script>' ), 'unsubscribe settings list name XSS is escaped' );
mb4wp_rc_assert( ! mb4wp_rc_contains_raw( $settings_html, $GLOBALS['mb4wp_test_api_key'] ), 'unsubscribe settings view does not expose the API key' );

$handler = new MB4WP_Unsubscribe_Shortcode();
$html = $handler->render_shortcode( array() );
mb4wp_rc_assert( strpos( $html, 'mb4wp-unsubscribe-form' ) !== false, 'combined RC still renders the unsubscribe shortcode form' );
mb4wp_rc_assert( strpos( $html, $GLOBALS['mb4wp_test_api_key'] ) === false, 'shortcode HTML does not expose the API key' );
mb4wp_rc_assert( strpos( $html, 'mb4wp_unsub_website' ) !== false, 'shortcode form includes the honeypot field' );

$missing = $handler->process_submission( array(
	'EMAIL' => 'person@example.com',
	'mb4wp_unsubscribe_nonce' => '',
	'mb4wp_unsub_mode' => 'account',
	'mb4wp_unsub_lists' => '',
	'mb4wp_unsub_confirm' => 'no',
	'mb4wp_unsub_sig' => '',
) );
mb4wp_rc_assert( $missing['type'] === 'error' && empty( $GLOBALS['mb4wp_test_http_calls'] ), 'combined RC rejects a public unsubscribe POST with a missing nonce' );

update_option( 'mb4wp_unsubscribe', array(
	'mode' => 'account',
	'confirm' => 1,
) );
$confirm = $handler->process_submission( array(
	'EMAIL' => 'foreign@example.com',
	'mb4wp_unsubscribe_nonce' => 'valid-nonce',
	'mb4wp_unsub_mode' => 'account',
	'mb4wp_unsub_lists' => '',
	'mb4wp_unsub_confirm' => 'yes',
	'mb4wp_unsub_sig' => '',
	'mb4wp_unsub_website' => '',
) );
mb4wp_rc_assert( $confirm['message'] === "If that email address is subscribed, we've sent a confirmation email.", 'confirmation mode keeps the neutral message' );
mb4wp_rc_assert( empty( $GLOBALS['mb4wp_test_http_calls'] ), 'confirmation mode does not unsubscribe a foreign email before the link is clicked' );

$_POST = array(
	'mb4wp_unsubscribe_settings_submit' => '1',
	'mb4wp_unsubscribe_settings_nonce' => 'bad-nonce',
	'mb4wp_unsubscribe' => array(
		'mode' => 'list',
		'confirm' => '1',
	),
);
$before = get_option( 'mb4wp_unsubscribe' );
$handler->maybe_save_settings();
mb4wp_rc_assert( get_option( 'mb4wp_unsubscribe' ) === $before, 'invalid unsubscribe settings nonce does not save settings' );

$GLOBALS['mb4wp_test_current_cap'] = false;
$GLOBALS['mb4wp_test_denied'] = false;
$settings_blocked = false;
try {
	$handler->show_settings_page();
} catch( RuntimeException $e ) {
	$settings_blocked = true;
}
mb4wp_rc_assert( $settings_blocked && ! empty( $GLOBALS['mb4wp_test_denied'] ), 'unsubscribe settings page is blocked without manage_options' );

$_GET['page'] = 'mailblaze-for-wp-subscribers';
$_POST = array(
	'mb4wp_subscriber_action' => 'account_unsubscribe',
	'email' => 'person@example.com',
	'_mb4wp_nonce' => 'valid-nonce',
);
$GLOBALS['mb4wp_test_denied'] = false;
$screen->handle_request();
mb4wp_rc_assert( ! empty( $GLOBALS['mb4wp_test_denied'] ), 'combined RC blocks subscriber actions without manage_options' );

echo "\n{$passes} passed, {$failures} failed\n";
exit( $failures > 0 ? 1 : 0 );
