<?php

require_once __DIR__ . '/bootstrap.php';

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

if( ! function_exists( 'do_action' ) ) {
	function do_action( ...$args ) {
		return null;
	}
}

if( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value, ...$args ) {
		return $value;
	}
}

require_once MB4WP_PLUGIN_DIR . 'includes/class-array-bag.php';
require_once MB4WP_PLUGIN_DIR . 'includes/forms/class-form-message.php';
require_once MB4WP_PLUGIN_DIR . 'includes/forms/class-form.php';
require_once MB4WP_PLUGIN_DIR . 'includes/forms/class-form-listener.php';

$failures = 0;
$passes = 0;

function mb4wp_form_assert( $condition, $message ) {
	global $failures, $passes;
	if( $condition ) {
		$passes++;
		echo "PASS  {$message}\n";
		return;
	}
	$failures++;
	echo "FAIL  {$message}\n";
}

function mb4wp_make_form( $settings = array(), $action = 'unsubscribe' ) {
	$post = (object) array(
		'post_title' => 'Test form',
		'post_content' => '',
	);
	$defaults = include MB4WP_PLUGIN_DIR . 'config/default-form-settings.php';
	$settings = array_merge( $defaults, $settings );
	$messages = include MB4WP_PLUGIN_DIR . 'config/default-form-messages.php';
	$form = new MB4WP_Form( 42, $post, array(
		'_mb4wp_settings' => array( $settings ),
	) );
	$form->messages = array();
	foreach( $messages as $key => $message ) {
		$form->messages[ $key ] = $message['text'];
	}
	$form->set_config( array(
		'action' => $action,
		'lists' => isset( $settings['lists'] ) ? $settings['lists'] : array(),
	) );
	return $form;
}

echo "Mail Blaze WP form unsubscribe tests\n";

$form = mb4wp_make_form();
mb4wp_form_assert( $form->get_unsubscribe_scope() === 'account', 'unsubscribe scope defaults to account' );

$form = mb4wp_make_form( array( 'unsubscribe_scope' => 'list', 'lists' => array( 'listaaa' ) ) );
mb4wp_form_assert( $form->get_unsubscribe_scope() === 'list', 'unsubscribe scope can be set to list' );

// Account-level form processing
mb4wp_test_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
	'data' => array(
		'email' => 'person@example.com',
		'blacklisted' => true,
		'unsubscribed' => true,
	),
) );
$form = mb4wp_make_form( array( 'lists' => array( 'listaaa' ) ) );
$form->handle_request( array(
	'EMAIL' => ' Person@Example.COM ',
	'_mb4wp_action' => 'unsubscribe',
) );
$listener = new MB4WP_Form_Listener();
$listener->process_unsubscribe_form( $form );
mb4wp_form_assert( $form->last_event === 'unsubscribed', 'account-level form unsubscribe sets unsubscribed event' );
mb4wp_form_assert( ! empty( $form->notices ), 'account-level form unsubscribe keeps the success notice' );
$posted_account = false;
foreach( $GLOBALS['mb4wp_test_http_calls'] as $call ) {
	if( strpos( $call['url'], '/subscribers/unsubscribe' ) !== false ) {
		$posted_account = true;
	}
}
mb4wp_form_assert( $posted_account, 'default unsubscribe form uses account-level endpoint' );

// List-level form processing across mixed membership
mb4wp_test_reset();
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
$form = mb4wp_make_form( array(
	'unsubscribe_scope' => 'list',
	'lists' => array( 'listaaa', 'listbbb' ),
) );
$form->handle_request( array(
	'EMAIL' => 'person@example.com',
	'_mb4wp_action' => 'unsubscribe',
) );
$listener = new MB4WP_Form_Listener();
$listener->process_unsubscribe_form( $form );
mb4wp_form_assert( $form->last_event === 'unsubscribed', 'list-level form unsubscribe succeeds with partial membership' );

// API error keeps the normal error notice
mb4wp_test_reset();
mb4wp_test_queue_error( 'http_request_failed', 'Connection timed out' );
$form = mb4wp_make_form();
$form->handle_request( array(
	'EMAIL' => 'person@example.com',
	'_mb4wp_action' => 'unsubscribe',
) );
$listener = new MB4WP_Form_Listener();
$listener->process_unsubscribe_form( $form );
mb4wp_form_assert( $form->last_event !== 'unsubscribed', 'timeout does not mark the form unsubscribed' );
$has_error_notice = false;
foreach( $form->notices as $notice ) {
	if( isset( $notice->type ) && $notice->type === 'error' ) {
		$has_error_notice = true;
	}
}
mb4wp_form_assert( $has_error_notice, 'timeout shows the form error notice' );

echo "\n{$passes} passed, {$failures} failed\n";
exit( $failures > 0 ? 1 : 0 );
