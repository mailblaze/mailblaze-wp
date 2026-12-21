<?php

require_once __DIR__ . '/bootstrap.php';

$failures = 0;
$passes = 0;

function mb4wp_assert( $condition, $message ) {
	global $failures, $passes;
	if( $condition ) {
		$passes++;
		echo "PASS  {$message}\n";
		return;
	}

	$failures++;
	echo "FAIL  {$message}\n";
}

function mb4wp_assert_no_api_key_logged() {
	foreach( $GLOBALS['mb4wp_test_logs'] as $entry ) {
		if( strpos( $entry['message'], $GLOBALS['mb4wp_test_api_key'] ) !== false ) {
			return false;
		}
	}

	foreach( $GLOBALS['mb4wp_test_http_calls'] as $call ) {
		if( isset( $call['args']['headers']['authorization'] ) && $call['args']['headers']['authorization'] !== $GLOBALS['mb4wp_test_api_key'] ) {
			return false;
		}
	}

	return true;
}

echo "Mail Blaze WP unsubscribe API tests\n";

// Email normalization
mb4wp_test_reset();
$api = new MB4WP_API( $GLOBALS['mb4wp_test_api_key'] );
mb4wp_assert( $api->normalize_email( '  Person@Example.COM  ' ) === 'person@example.com', 'normalize_email trims and lowercases' );

// Account-level unsubscribe
mb4wp_test_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
	'data' => array(
		'email' => 'person@example.com',
		'processed' => 1,
		'blacklisted' => true,
		'unsubscribed' => true,
	),
), function( $url, $args ) {
	mb4wp_assert( strpos( $url, '/subscribers/unsubscribe' ) !== false, 'account unsubscribe posts to /subscribers/unsubscribe' );
	mb4wp_assert( $args['method'] === 'POST', 'account unsubscribe uses POST' );
	mb4wp_assert( isset( $args['body']['EMAIL'] ) && $args['body']['EMAIL'] === 'person@example.com', 'account unsubscribe sends normalized EMAIL' );
	mb4wp_assert( ! empty( $args['body'] ), 'account unsubscribe sends a non-empty body' );
} );
$mailblaze = new MB4WP_MailBlaze();
mb4wp_assert( $mailblaze->account_unsubscribe( '  Person@Example.COM ' ) === true, 'account unsubscribe succeeds' );
mb4wp_assert( mb4wp_assert_no_api_key_logged(), 'account unsubscribe does not log the API key' );

// Account-level 422 invalid email
mb4wp_test_reset();
mb4wp_test_queue_json( 422, array(
	'status' => 'error',
	'code' => '140.005',
	'error' => 'Please provide a valid email address.',
) );
$mailblaze = new MB4WP_MailBlaze();
mb4wp_assert( $mailblaze->account_unsubscribe( 'not-an-email' ) === false, 'account unsubscribe returns false on 422' );
mb4wp_assert( (string) $mailblaze->get_error_code() === '140.005', 'account unsubscribe surfaces 140.005' );

// Account-level 422 missing email
mb4wp_test_reset();
mb4wp_test_queue_json( 422, array(
	'status' => 'error',
	'code' => '140.004',
	'error' => 'Please provide the subscriber email address.',
) );
$mailblaze = new MB4WP_MailBlaze();
mb4wp_assert( $mailblaze->account_unsubscribe( '' ) === false, 'account unsubscribe returns false on missing email' );
mb4wp_assert( (string) $mailblaze->get_error_code() === '140.004', 'account unsubscribe surfaces 140.004' );

// List-level lookup + PUT unsubscribe
mb4wp_test_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
	'data' => array(
		'subscriber_uid' => 'sub123',
		'status' => 'confirmed',
	),
), function( $url, $args ) {
	mb4wp_assert( strpos( $url, '/lists/listaaa/subscribers/search-by-email?EMAIL=person%40example.com' ) !== false, 'list unsubscribe searches by normalized email' );
	mb4wp_assert( $args['method'] === 'GET', 'search-by-email uses GET' );
} );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
), function( $url, $args ) {
	mb4wp_assert( strpos( $url, '/lists/listaaa/subscribers/sub123/unsubscribe' ) !== false, 'list unsubscribe PUTs the subscriber UID path' );
	mb4wp_assert( $args['method'] === 'PUT', 'list unsubscribe uses PUT' );
	mb4wp_assert( ! empty( $args['body'] ), 'list unsubscribe PUT sends a non-empty body' );
} );
$mailblaze = new MB4WP_MailBlaze();
mb4wp_assert( $mailblaze->list_unsubscribe( 'listaaa', ' Person@Example.COM ' ) === true, 'list unsubscribe succeeds after UID lookup' );

// Not found is a visitor-facing success
mb4wp_test_reset();
mb4wp_test_queue_json( 404, array(
	'status' => 'error',
	'code' => '140.003',
	'error' => 'The subscriber does not exist in this list.',
) );
$mailblaze = new MB4WP_MailBlaze();
mb4wp_assert( $mailblaze->list_unsubscribe( 'listaaa', 'missing@example.com' ) === true, 'list unsubscribe treats not-found as success' );

// Already unsubscribed is a visitor-facing success and skips PUT
mb4wp_test_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
	'data' => array(
		'subscriber_uid' => 'sub123',
		'status' => 'unsubscribed',
	),
) );
$mailblaze = new MB4WP_MailBlaze();
mb4wp_assert( $mailblaze->list_unsubscribe( 'listaaa', 'person@example.com' ) === true, 'list unsubscribe treats already unsubscribed as success' );
mb4wp_assert( count( $GLOBALS['mb4wp_test_http_calls'] ) === 1, 'already unsubscribed does not call PUT' );

// Timeout / unreachable
mb4wp_test_reset();
mb4wp_test_queue_error( 'http_request_failed', 'Connection timed out' );
$mailblaze = new MB4WP_MailBlaze();
mb4wp_assert( $mailblaze->account_unsubscribe( 'person@example.com' ) === false, 'account unsubscribe handles timeout without fatal error' );
mb4wp_assert( $mailblaze->has_error(), 'timeout records an error' );

mb4wp_test_reset();
mb4wp_test_queue_error( 'http_request_failed', 'Connection timed out' );
$mailblaze = new MB4WP_MailBlaze();
mb4wp_assert( $mailblaze->list_unsubscribe( 'listaaa', 'person@example.com' ) === false, 'list unsubscribe handles timeout without fatal error' );

// Partial list membership
mb4wp_test_reset();
mb4wp_test_queue_json( 404, array(
	'status' => 'error',
	'code' => '140.003',
	'error' => 'The subscriber does not exist in this list.',
) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
	'data' => array(
		'subscriber_uid' => 'sub999',
		'status' => 'confirmed',
	),
) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
) );
$mailblaze = new MB4WP_MailBlaze();
$first = $mailblaze->list_unsubscribe( 'listaaa', 'person@example.com' );
$second = $mailblaze->list_unsubscribe( 'listbbb', 'person@example.com' );
mb4wp_assert( $first === true && $second === true, 'partial list membership succeeds for present and absent lists' );

// Cross-list lookup
mb4wp_test_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'records' => array(
			array( 'general' => array( 'list_uid' => 'listaaa', 'name' => 'Alpha' ) ),
			array( 'general' => array( 'list_uid' => 'listbbb', 'name' => 'Beta' ) ),
		),
		'next_page' => null,
	),
) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'subscriber_uid' => 'sub123',
		'status' => 'confirmed',
	),
) );
mb4wp_test_queue_json( 404, array(
	'status' => 'error',
	'code' => '140.003',
	'error' => 'The subscriber does not exist in this list.',
) );
$mailblaze = new MB4WP_MailBlaze();
$matches = $mailblaze->find_subscriber_across_lists( 'Person@Example.COM' );
mb4wp_assert( count( $matches ) === 1, 'cross-list lookup returns only lists that contain the address' );
mb4wp_assert( $matches[0]['list_uid'] === 'listaaa' && $matches[0]['list_name'] === 'Alpha', 'cross-list lookup returns list UID and name' );
mb4wp_assert( $matches[0]['subscriber_uid'] === 'sub123' && $matches[0]['status'] === 'confirmed', 'cross-list lookup returns UID and status' );

// Subscriber details and fields helpers
mb4wp_test_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'record' => array(
			'subscriber_uid' => 'sub123',
			'email' => 'person@example.com',
			'FNAME' => 'Pat',
		),
	),
) );
$mailblaze = new MB4WP_MailBlaze();
$details = $mailblaze->get_subscriber_details( 'listaaa', 'sub123' );
mb4wp_assert( is_object( $details ) && $details->FNAME === 'Pat', 'subscriber details helper returns custom fields' );

mb4wp_test_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'records' => array(
			array( 'tag' => 'FNAME', 'label' => 'First name' ),
		),
	),
) );
$fields = $mailblaze->get_list_fields( 'listaaa' );
mb4wp_assert( is_array( $fields ) && $fields[0]->tag === 'FNAME', 'list fields helper returns field tags' );

// Subscribe regression: existing member lookup still uses search-by-email and add still posts
mb4wp_test_reset();
mb4wp_test_queue_json( 404, array(
	'status' => 'error',
	'code' => '140.003',
	'error' => 'The subscriber does not exist in this list.',
) );
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'code' => '000.000',
	'data' => array(
		'record' => array(
			'status' => 'unconfirmed',
			'subscriber_uid' => 'newsub',
		),
	),
), function( $url, $args ) {
	mb4wp_assert( strpos( $url, '/lists/listaaa/subscribers' ) !== false, 'subscribe still posts to list subscribers' );
	mb4wp_assert( $args['method'] === 'POST', 'subscribe still uses POST' );
	mb4wp_assert( isset( $args['body']['EMAIL'] ) && $args['body']['EMAIL'] === 'new@example.com', 'subscribe still sends EMAIL' );
	mb4wp_assert( ! isset( $args['body']['status'] ), 'subscribe still strips status before POST' );
} );
$mailblaze = new MB4WP_MailBlaze();
$subscribe = $mailblaze->list_subscribe( 'listaaa', 'new@example.com', array( 'EMAIL' => 'new@example.com' ) );
mb4wp_assert( is_object( $subscribe ) && $subscribe->status === 'success', 'subscribe regression still succeeds for a new address' );

echo "\n{$passes} passed, {$failures} failed\n";
exit( $failures > 0 ? 1 : 0 );
