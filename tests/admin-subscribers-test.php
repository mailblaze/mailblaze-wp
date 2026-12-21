<?php

require_once __DIR__ . '/bootstrap.php';

define( 'MB4WP_TESTING', true );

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

$GLOBALS['mb4wp_test_current_cap'] = true;
$GLOBALS['mb4wp_test_valid_nonce'] = 'valid-nonce';
$GLOBALS['mb4wp_test_denied'] = false;
$GLOBALS['mb4wp_test_transients'] = array();
$GLOBALS['mb4wp_test_options'] = array();
$GLOBALS['mb4wp_test_user_login'] = 'adminuser';

function current_user_can( $cap ) {
	return ! empty( $GLOBALS['mb4wp_test_current_cap'] ) && $cap === 'manage_options';
}

function wp_verify_nonce( $nonce, $action ) {
	return $nonce === $GLOBALS['mb4wp_test_valid_nonce'] && $action === 'mb4wp_admin_subscribers';
}

function wp_get_current_user() {
	return (object) array( 'user_login' => $GLOBALS['mb4wp_test_user_login'] );
}

function get_transient( $key ) {
	return isset( $GLOBALS['mb4wp_test_transients'][ $key ] ) ? $GLOBALS['mb4wp_test_transients'][ $key ] : false;
}

function set_transient( $key, $value, $ttl = 0 ) {
	$GLOBALS['mb4wp_test_transients'][ $key ] = $value;
	return true;
}

function get_option( $key, $default = false ) {
	return array_key_exists( $key, $GLOBALS['mb4wp_test_options'] ) ? $GLOBALS['mb4wp_test_options'][ $key ] : $default;
}

function update_option( $key, $value, $autoload = true ) {
	$GLOBALS['mb4wp_test_options'][ $key ] = $value;
	return true;
}

require_once MB4WP_PLUGIN_DIR . 'includes/admin/class-admin-messages.php';
require_once MB4WP_PLUGIN_DIR . 'includes/admin/class-admin-tools.php';
require_once MB4WP_PLUGIN_DIR . 'includes/admin/class-admin-subscribers.php';

$failures = 0;
$passes = 0;

function mb4wp_admin_assert( $condition, $message ) {
	global $failures, $passes;
	if( $condition ) {
		$passes++;
		echo "PASS  {$message}\n";
		return;
	}

	$failures++;
	echo "FAIL  {$message}\n";
}

function mb4wp_admin_reset() {
	mb4wp_test_reset();
	$GLOBALS['mb4wp_test_current_cap'] = true;
	$GLOBALS['mb4wp_test_denied'] = false;
	$GLOBALS['mb4wp_test_transients'] = array();
	$GLOBALS['mb4wp_test_options'] = array();
	$_GET = array();
	$_POST = array();
}

function mb4wp_admin_make_screen() {
	return new MB4WP_Admin_Subscribers(
		new MB4WP_Admin_Messages(),
		new MB4WP_MailBlaze(),
		new MB4WP_Admin_Tools()
	);
}

function mb4wp_admin_log_contains( $needle ) {
	foreach( $GLOBALS['mb4wp_test_logs'] as $entry ) {
		if( strpos( $entry['message'], $needle ) !== false ) {
			return true;
		}
	}
	return false;
}

function mb4wp_admin_no_api_key_logged() {
	foreach( $GLOBALS['mb4wp_test_logs'] as $entry ) {
		if( strpos( $entry['message'], $GLOBALS['mb4wp_test_api_key'] ) !== false ) {
			return false;
		}
	}
	return true;
}

function mb4wp_queue_lists_page( $records, $next_page = null ) {
	mb4wp_test_queue_json( 200, array(
		'status' => 'success',
		'data' => array(
			'records' => $records,
			'next_page' => $next_page,
		),
	) );
}

function mb4wp_queue_search_hit( $uid, $status ) {
	mb4wp_test_queue_json( 200, array(
		'status' => 'success',
		'data' => array(
			'subscriber_uid' => $uid,
			'status' => $status,
		),
	) );
}

function mb4wp_queue_search_miss() {
	mb4wp_test_queue_json( 404, array(
		'status' => 'error',
		'code' => '140.003',
		'error' => 'The subscriber does not exist in this list.',
	) );
}

function mb4wp_queue_details( $uid, $email, $extra = array() ) {
	$record = array_merge( array(
		'subscriber_uid' => $uid,
		'email' => $email,
		'FNAME' => 'Pat',
		'LNAME' => 'Lee',
	), $extra );
	mb4wp_test_queue_json( 200, array(
		'status' => 'success',
		'data' => array(
			'record' => $record,
		),
	) );
}

function mb4wp_queue_fields( $fields ) {
	mb4wp_test_queue_json( 200, array(
		'status' => 'success',
		'data' => array(
			'records' => $fields,
		),
	) );
}

echo "Mail Blaze WP admin subscribers tests\n";

// Capability checks
mb4wp_admin_reset();
$screen = mb4wp_admin_make_screen();
mb4wp_admin_assert( $screen->user_can_manage() === true, 'manage_options users can manage subscribers' );
$GLOBALS['mb4wp_test_current_cap'] = false;
mb4wp_admin_assert( $screen->user_can_manage() === false, 'users without manage_options cannot manage subscribers' );
$_GET['page'] = 'mailblaze-for-wp-subscribers';
$screen->handle_request();
mb4wp_admin_assert( ! empty( $GLOBALS['mb4wp_test_denied'] ), 'handle_request denies users without manage_options' );
$result = $screen->dispatch_action( 'account_unsubscribe', array( 'email' => 'person@example.com' ) );
mb4wp_admin_assert( empty( $result['ok'] ), 'actions are rejected without manage_options' );
mb4wp_admin_assert( mb4wp_admin_log_contains( 'result=forbidden' ), 'capability failure is audited' );

$items = $screen->add_menu_item( array() );
mb4wp_admin_assert( isset( $items['subscribers']['capability'] ) && $items['subscribers']['capability'] === 'manage_options', 'submenu capability is manage_options' );
mb4wp_admin_assert( $items['subscribers']['slug'] === 'subscribers', 'submenu slug is subscribers' );

// Nonce rejection
mb4wp_admin_reset();
$screen = mb4wp_admin_make_screen();
mb4wp_admin_assert( $screen->verify_nonce( 'valid-nonce' ) === true, 'valid admin nonce is accepted' );
mb4wp_admin_assert( $screen->verify_nonce( 'bad-nonce' ) === false, 'invalid admin nonce is rejected' );
$_GET['page'] = 'mailblaze-for-wp-subscribers';
$_POST['mb4wp_subscriber_action'] = 'account_unsubscribe';
$_POST['email'] = 'person@example.com';
$_POST['_mb4wp_nonce'] = 'bad-nonce';
$screen->handle_request();
mb4wp_admin_assert( mb4wp_admin_log_contains( 'action=nonce_rejected' ), 'invalid nonce is audited' );
mb4wp_admin_assert( count( $GLOBALS['mb4wp_test_http_calls'] ) === 0, 'invalid nonce does not call the API' );

// Search found, including + and uppercase normalisation
mb4wp_admin_reset();
mb4wp_queue_lists_page( array(
	array( 'general' => array( 'list_uid' => 'listaaa', 'name' => 'Alpha' ) ),
	array( 'general' => array( 'list_uid' => 'listbbb', 'name' => 'Beta' ) ),
) );
mb4wp_queue_search_hit( 'sub123', 'confirmed' );
mb4wp_queue_search_miss();
mb4wp_queue_details( 'sub123', 'plus+tag@example.com', array( 'COMPANY' => 'Acme' ) );
mb4wp_queue_fields( array(
	array( 'tag' => 'FNAME', 'label' => 'First name', 'required' => 'no', 'type' => array( 'identifier' => 'text' ) ),
	array( 'tag' => 'COMPANY', 'label' => 'Company', 'required' => 'no', 'type' => array( 'identifier' => 'text' ) ),
) );
$screen = mb4wp_admin_make_screen();
$search = $screen->search( '  Plus+Tag@Example.COM  ' );
mb4wp_admin_assert( $search['email'] === 'plus+tag@example.com', 'search normalises +, uppercase, and spaces' );
mb4wp_admin_assert( ! empty( $search['found'] ) && count( $search['rows'] ) === 1, 'search returns one row per matching list' );
mb4wp_admin_assert( $search['rows'][0]['list_name'] === 'Alpha' && $search['rows'][0]['status'] === 'confirmed', 'search row includes list name and status' );
mb4wp_admin_assert( is_object( $search['rows'][0]['details'] ) && $search['rows'][0]['details']->FNAME === 'Pat', 'search loads full subscriber details' );
mb4wp_admin_assert( strpos( $GLOBALS['mb4wp_test_http_calls'][1]['url'], 'EMAIL=plus%2Btag%40example.com' ) !== false, 'search-by-email encodes + addresses' );

// Search not found
mb4wp_admin_reset();
mb4wp_queue_lists_page( array(
	array( 'general' => array( 'list_uid' => 'listaaa', 'name' => 'Alpha' ) ),
) );
mb4wp_queue_search_miss();
$screen = mb4wp_admin_make_screen();
$search = $screen->search( 'missing@example.com' );
mb4wp_admin_assert( empty( $search['found'] ) && $search['not_found_message'] === 'Not found on any list', 'unknown address shows Not found on any list' );

// List pagination beyond 150 lists
mb4wp_admin_reset();
$page_one = array();
for( $i = 1; $i <= 150; $i++ ) {
	$page_one[] = array( 'general' => array( 'list_uid' => 'list' . $i, 'name' => 'List ' . $i ) );
}
mb4wp_queue_lists_page( $page_one, 2 );
mb4wp_queue_lists_page( array(
	array( 'general' => array( 'list_uid' => 'list151', 'name' => 'List 151' ) ),
), null );
for( $i = 1; $i <= 150; $i++ ) {
	mb4wp_queue_search_miss();
}
mb4wp_queue_search_hit( 'sub151', 'unconfirmed' );
mb4wp_queue_details( 'sub151', 'many@example.com' );
mb4wp_queue_fields( array() );
$screen = mb4wp_admin_make_screen();
$search = $screen->search( 'many@example.com' );
mb4wp_admin_assert( ! empty( $search['found'] ) && $search['rows'][0]['list_uid'] === 'list151', 'search paginates past 150 lists' );
mb4wp_admin_assert( strpos( $GLOBALS['mb4wp_test_http_calls'][0]['url'], 'page=1' ) !== false, 'list pagination starts at page 1' );
mb4wp_admin_assert( strpos( $GLOBALS['mb4wp_test_http_calls'][1]['url'], 'page=2' ) !== false, 'list pagination follows next_page' );

$choices_reset_needed = true;
mb4wp_admin_reset();
mb4wp_queue_lists_page( $page_one, 2 );
mb4wp_queue_lists_page( array(
	array( 'general' => array( 'list_uid' => 'list151', 'name' => 'List 151' ) ),
), null );
$screen = mb4wp_admin_make_screen();
$choices = $screen->get_list_choices();
mb4wp_admin_assert( count( $choices ) === 151 && isset( $choices['list151'] ), 'add-to-list choices include paginated lists' );

// Account unsubscribe, including a second safe run
mb4wp_admin_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array( 'unsubscribed' => true, 'blacklisted' => true ),
), function( $url, $args ) {
	mb4wp_admin_assert( strpos( $url, '/subscribers/unsubscribe' ) !== false, 'account unsubscribe posts to /subscribers/unsubscribe' );
	mb4wp_admin_assert( $args['body']['EMAIL'] === 'person@example.com', 'account unsubscribe sends normalised EMAIL' );
} );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'account_unsubscribe', array( 'email' => ' Person@Example.COM ' ) );
mb4wp_admin_assert( ! empty( $result['ok'] ), 'account unsubscribe succeeds' );
mb4wp_admin_assert( mb4wp_admin_log_contains( 'action=account_unsubscribe' ) && mb4wp_admin_log_contains( 'user=adminuser' ), 'account unsubscribe audit includes WP user and action' );
mb4wp_admin_assert( mb4wp_admin_no_api_key_logged(), 'account unsubscribe audit does not log the API key' );

$GLOBALS['mb4wp_test_transients'] = array();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array( 'unsubscribed' => true, 'blacklisted' => true ),
) );
$screen_again = mb4wp_admin_make_screen();
$result = $screen_again->dispatch_action( 'account_unsubscribe', array( 'email' => 'person@example.com' ) );
mb4wp_admin_assert( ! empty( $result['ok'] ), 'running account unsubscribe again is safe and shows success' );

// List unsubscribe
mb4wp_admin_reset();
mb4wp_queue_search_hit( 'sub123', 'confirmed' );
mb4wp_test_queue_json( 200, array( 'status' => 'success' ), function( $url, $args ) {
	mb4wp_admin_assert( strpos( $url, '/lists/listaaa/subscribers/sub123/unsubscribe' ) !== false, 'list unsubscribe uses subscriber UID path' );
	mb4wp_admin_assert( $args['method'] === 'PUT', 'list unsubscribe uses PUT' );
} );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'list_unsubscribe', array(
	'email' => 'person@example.com',
	'list_uid' => 'listaaa',
) );
mb4wp_admin_assert( ! empty( $result['ok'] ), 'list unsubscribe succeeds' );

// Add to list: new address
mb4wp_admin_reset();
mb4wp_queue_search_miss();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'record' => array(
			'status' => 'unconfirmed',
			'subscriber_uid' => 'newsub',
		),
	),
), function( $url, $args ) {
	mb4wp_admin_assert( $args['method'] === 'POST', 'add to list uses POST' );
	mb4wp_admin_assert( $args['body']['EMAIL'] === 'new@example.com', 'add to list sends EMAIL' );
	mb4wp_admin_assert( $args['body']['FNAME'] === 'Pat', 'add to list sends optional first name' );
} );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'add_to_list', array(
	'email' => 'new@example.com',
	'list_uid' => 'listaaa',
	'FNAME' => 'Pat',
	'LNAME' => '',
) );
mb4wp_admin_assert( ! empty( $result['ok'] ), 'add to list succeeds for a new address' );

// Add to list: unsubscribed blocked
mb4wp_admin_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'subscriber_uid' => 'sub123',
		'status' => 'unsubscribed',
	),
) );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'add_to_list', array(
	'email' => 'person@example.com',
	'list_uid' => 'listaaa',
) );
mb4wp_admin_assert( empty( $result['ok'] ), 'unsubscribed addresses are not re-added' );
mb4wp_admin_assert( strpos( $result['message'], 'previously unsubscribed' ) !== false, 'unsubscribed add shows the existing plugin message' );
mb4wp_admin_assert( count( $GLOBALS['mb4wp_test_http_calls'] ) === 1, 'unsubscribed add does not POST a new subscriber' );

// Add to list: blacklisted blocked
mb4wp_admin_reset();
mb4wp_test_queue_json( 200, array(
	'status' => 'success',
	'data' => array(
		'subscriber_uid' => 'sub123',
		'status' => 'blacklisted',
	),
) );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'add_to_list', array(
	'email' => 'person@example.com',
	'list_uid' => 'listaaa',
) );
mb4wp_admin_assert( empty( $result['ok'] ), 'blacklisted addresses are not re-added' );
mb4wp_admin_assert( strpos( $result['message'], 'Previously not able to send successfully' ) !== false, 'blacklisted add shows the existing plugin message' );

// Edit details: changed-only fields and custom types
mb4wp_admin_reset();
mb4wp_queue_details( 'sub123', 'person@example.com', array(
	'COMPANY' => 'Acme',
	'AGE' => '30',
	'START' => '2026-01-02',
	'MEET' => '2026-01-02 09:00:00',
	'COLOR' => 'Blue',
	'INTERESTS' => 'News,Events',
	'BIO' => 'Hello',
) );
mb4wp_queue_fields( array(
	array( 'tag' => 'FNAME', 'label' => 'First name', 'required' => 'yes', 'type' => array( 'identifier' => 'text' ) ),
	array( 'tag' => 'LNAME', 'label' => 'Last name', 'required' => 'no', 'type' => array( 'identifier' => 'text' ) ),
	array( 'tag' => 'COMPANY', 'label' => 'Company', 'required' => 'no', 'type' => array( 'identifier' => 'text' ) ),
	array( 'tag' => 'AGE', 'label' => 'Age', 'required' => 'no', 'type' => array( 'identifier' => 'number' ) ),
	array( 'tag' => 'START', 'label' => 'Start', 'required' => 'no', 'type' => array( 'identifier' => 'date' ) ),
	array( 'tag' => 'MEET', 'label' => 'Meet', 'required' => 'no', 'type' => array( 'identifier' => 'datetime' ) ),
	array( 'tag' => 'COLOR', 'label' => 'Color', 'required' => 'no', 'type' => array( 'identifier' => 'dropdown' ), 'options' => array( 'Blue' => 'Blue', 'Green' => 'Green' ) ),
	array( 'tag' => 'INTERESTS', 'label' => 'Interests', 'required' => 'no', 'type' => array( 'identifier' => 'checkbox' ), 'options' => array( 'News' => 'News', 'Events' => 'Events', 'Offers' => 'Offers' ) ),
	array( 'tag' => 'BIO', 'label' => 'Bio', 'required' => 'no', 'type' => array( 'identifier' => 'textarea' ) ),
) );
mb4wp_test_queue_json( 200, array( 'status' => 'success' ), function( $url, $args ) {
	mb4wp_admin_assert( $args['method'] === 'PUT', 'edit details uses PUT' );
	mb4wp_admin_assert( isset( $args['body']['EMAIL'] ) && $args['body']['EMAIL'] === 'person@example.com', 'edit details sends EMAIL' );
	mb4wp_admin_assert( isset( $args['body']['FNAME'] ) && $args['body']['FNAME'] === 'Patricia', 'edit details sends the changed first name' );
	mb4wp_admin_assert( isset( $args['body']['COLOR'] ) && $args['body']['COLOR'] === 'Green', 'edit details sends the changed dropdown value' );
	mb4wp_admin_assert( isset( $args['body']['INTERESTS'] ) && $args['body']['INTERESTS'] === 'News,Offers', 'edit details sends changed checkbox values' );
	mb4wp_admin_assert( ! isset( $args['body']['LNAME'] ), 'edit details omits unchanged last name' );
	mb4wp_admin_assert( ! isset( $args['body']['COMPANY'] ), 'edit details omits unchanged custom text' );
	mb4wp_admin_assert( ! isset( $args['body']['AGE'] ), 'edit details omits unchanged number' );
	mb4wp_admin_assert( ! isset( $args['body']['BIO'] ), 'edit details omits unchanged textarea' );
} );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'edit_details', array(
	'email' => 'person@example.com',
	'list_uid' => 'listaaa',
	'subscriber_uid' => 'sub123',
	'fields' => array(
		'FNAME' => 'Patricia',
		'LNAME' => 'Lee',
		'COMPANY' => 'Acme',
		'AGE' => '30',
		'START' => '2026-01-02',
		'MEET' => '2026-01-02 09:00:00',
		'COLOR' => 'Green',
		'INTERESTS' => array( 'Offers', 'News' ),
		'BIO' => 'Hello',
	),
) );
mb4wp_admin_assert( ! empty( $result['ok'] ), 'edit details saves changed fields only' );

// Required field left empty
mb4wp_admin_reset();
mb4wp_queue_details( 'sub123', 'person@example.com' );
mb4wp_queue_fields( array(
	array( 'tag' => 'FNAME', 'label' => 'First name', 'required' => 'yes', 'type' => array( 'identifier' => 'text' ) ),
) );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'edit_details', array(
	'email' => 'person@example.com',
	'list_uid' => 'listaaa',
	'subscriber_uid' => 'sub123',
	'fields' => array(
		'FNAME' => '',
		'LNAME' => 'Lee',
	),
) );
mb4wp_admin_assert( empty( $result['ok'] ), 'required field left empty is rejected' );
mb4wp_admin_assert( strpos( $result['message'], 'First name' ) !== false, 'required field error names the field' );
mb4wp_admin_assert( count( $GLOBALS['mb4wp_test_http_calls'] ) === 2, 'required field validation does not PUT' );

// Custom field tags differ per list: edit is scoped to posted list UID
mb4wp_admin_reset();
mb4wp_queue_details( 'sub999', 'person@example.com', array( 'TEAM' => 'A' ) );
mb4wp_queue_fields( array(
	array( 'tag' => 'TEAM', 'label' => 'Team', 'required' => 'no', 'type' => array( 'identifier' => 'text' ) ),
) );
mb4wp_test_queue_json( 200, array( 'status' => 'success' ), function( $url, $args ) {
	mb4wp_admin_assert( strpos( $url, '/lists/listbbb/subscribers/sub999' ) !== false, 'edit details applies to the chosen list only' );
	mb4wp_admin_assert( isset( $args['body']['TEAM'] ) && $args['body']['TEAM'] === 'B', 'edit details updates the chosen list field tag' );
} );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'edit_details', array(
	'email' => 'person@example.com',
	'list_uid' => 'listbbb',
	'subscriber_uid' => 'sub999',
	'fields' => array(
		'FNAME' => 'Pat',
		'LNAME' => 'Lee',
		'TEAM' => 'B',
	),
) );
mb4wp_admin_assert( ! empty( $result['ok'] ), 'edit details succeeds on the selected list' );

// Double submit
mb4wp_admin_reset();
mb4wp_test_queue_json( 200, array( 'status' => 'success', 'data' => array( 'unsubscribed' => true ) ) );
$screen = mb4wp_admin_make_screen();
$first = $screen->dispatch_action( 'account_unsubscribe', array( 'email' => 'person@example.com' ) );
$second = $screen->dispatch_action( 'account_unsubscribe', array( 'email' => 'person@example.com' ) );
mb4wp_admin_assert( ! empty( $first['ok'] ), 'first account unsubscribe submit succeeds' );
mb4wp_admin_assert( ! empty( $second['duplicate'] ), 'repeated submit is ignored as a duplicate' );
mb4wp_admin_assert( count( $GLOBALS['mb4wp_test_http_calls'] ) === 1, 'duplicate submit does not call the API again' );

// API error handling
mb4wp_admin_reset();
mb4wp_test_queue_json( 500, array(
	'status' => 'error',
	'code' => '000.500',
	'error' => 'Unexpected Mail Blaze error.',
) );
$screen = mb4wp_admin_make_screen();
$search = $screen->search( 'person@example.com' );
mb4wp_admin_assert( ! empty( $search['error'] ), 'search API errors return a clear admin message' );
mb4wp_admin_assert( mb4wp_admin_log_contains( 'Cross-list subscriber lookup failed' ), 'search API errors are logged' );

mb4wp_admin_reset();
mb4wp_test_queue_error( 'http_request_failed', 'Connection timed out' );
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'account_unsubscribe', array( 'email' => 'person@example.com' ) );
mb4wp_admin_assert( empty( $result['ok'] ), 'account unsubscribe API timeout shows an error' );
mb4wp_admin_assert( strpos( $result['message'], 'Error:' ) !== false, 'API timeout notice is an admin error' );
mb4wp_admin_assert( mb4wp_admin_no_api_key_logged(), 'API error logging does not include the API key' );

mb4wp_admin_reset();
$screen = mb4wp_admin_make_screen();
mb4wp_admin_assert( $screen->field_type( (object) array( 'type' => (object) array( 'identifier' => 'multiselect' ) ) ) === 'multiselect', 'multiselect field type is recognised' );
mb4wp_admin_assert( $screen->field_type( (object) array( 'type' => (object) array( 'identifier' => 'textarea' ) ) ) === 'textarea', 'textarea field type is recognised' );

mb4wp_admin_assert( $screen->status_label( 'unconfirmed' ) === 'Waiting for confirmation', 'unconfirmed status uses a plain label' );
mb4wp_admin_assert( $screen->status_label( 'confirmed' ) === 'Subscribed', 'confirmed status uses a plain label' );
mb4wp_admin_assert( $screen->status_label( 'unsubscribed' ) === 'Unsubscribed', 'unsubscribed status uses a plain label' );

// Edit details happy path: changed field, required fields kept, success notice, refreshed value.
mb4wp_admin_reset();
mb4wp_queue_details( 'sub123', 'person@example.com', array(
	'FNAME' => 'Ux',
	'LNAME' => 'Lee',
	'PHONE' => '555',
) );
mb4wp_queue_fields( array(
	array( 'tag' => 'FNAME', 'label' => 'First name', 'required' => 'yes', 'type' => array( 'identifier' => 'text' ) ),
	array( 'tag' => 'LNAME', 'label' => 'Last name', 'required' => 'no', 'type' => array( 'identifier' => 'text' ) ),
	array( 'tag' => 'PHONE', 'label' => 'Phone', 'required' => 'yes', 'type' => array( 'identifier' => 'text' ) ),
) );
mb4wp_test_queue_json( 200, array( 'status' => 'success' ), function( $url, $args ) {
	mb4wp_admin_assert( $args['method'] === 'PUT', 'edit details happy path uses PUT' );
	mb4wp_admin_assert( isset( $args['body']['EMAIL'] ) && $args['body']['EMAIL'] === 'person@example.com', 'edit details happy path sends EMAIL' );
	mb4wp_admin_assert( isset( $args['body']['FNAME'] ) && $args['body']['FNAME'] === 'Ux Edited', 'edit details happy path sends the edited first name' );
	mb4wp_admin_assert( isset( $args['body']['PHONE'] ) && $args['body']['PHONE'] === '555', 'edit details happy path keeps an unchanged required field' );
	mb4wp_admin_assert( ! isset( $args['body']['LNAME'] ), 'edit details happy path omits an unchanged optional field' );
} );
$_GET = array(
	'page' => 'mailblaze-for-wp-subscribers',
);
$_POST = array(
	'mb4wp_subscriber_action' => 'edit_details',
	'_mb4wp_nonce' => 'valid-nonce',
	'email' => 'person@example.com',
	'list_uid' => 'listaaa',
	'subscriber_uid' => 'sub123',
	'fields' => array(
		'FNAME' => 'Ux Edited',
		'LNAME' => 'Lee',
		'PHONE' => '555',
	),
);
$screen = mb4wp_admin_make_screen();
$screen->handle_request();
mb4wp_admin_assert( strpos( $screen->last_redirect_url, 'edit_list=listaaa' ) !== false, 'edit details redirect reopens the edited list' );
mb4wp_admin_assert( strpos( $screen->last_redirect_url, 'email=person%40example.com' ) !== false || strpos( $screen->last_redirect_url, 'email=person@example.com' ) !== false, 'edit details redirect keeps the email' );

if( ! function_exists( '_e' ) ) {
	function _e( $text, $domain = null ) {
		echo $text;
	}
}
if( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return (string) $url;
	}
}
if( ! function_exists( 'esc_textarea' ) ) {
	function esc_textarea( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
	}
}
if( ! function_exists( 'submit_button' ) ) {
	function submit_button( $text = '', $type = 'primary', $name = 'submit', $wrap = true, $other_attributes = null ) {
		echo '<button type="submit">' . $text . '</button>';
	}
}
if( ! function_exists( 'wp_nonce_field' ) ) {
	function wp_nonce_field( $action = -1, $name = '_wpnonce' ) {
		echo '<input type="hidden" name="' . $name . '" value="nonce" />';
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
if( ! function_exists( 'get_locale' ) ) {
	function get_locale() {
		return 'en_US';
	}
}
if( ! function_exists( 'add_action' ) ) {
	function add_action() {
	}
}
if( ! function_exists( 'do_action' ) ) {
	function do_action() {
	}
}
if( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', true );
}
$_SERVER['HTTP_HOST'] = 'example.test';

mb4wp_queue_lists_page( array(
	array( 'general' => array( 'list_uid' => 'listaaa', 'name' => 'Alpha' ) ),
) );
mb4wp_queue_search_hit( 'sub123', 'confirmed' );
mb4wp_queue_details( 'sub123', 'person@example.com', array(
	'FNAME' => 'Ux Edited',
	'LNAME' => 'Lee',
	'PHONE' => '555',
) );
mb4wp_queue_fields( array(
	array( 'tag' => 'FNAME', 'label' => 'First name', 'required' => 'yes', 'type' => array( 'identifier' => 'text' ) ),
	array( 'tag' => 'LNAME', 'label' => 'Last name', 'required' => 'no', 'type' => array( 'identifier' => 'text' ) ),
	array( 'tag' => 'PHONE', 'label' => 'Phone', 'required' => 'yes', 'type' => array( 'identifier' => 'text' ) ),
) );
mb4wp_queue_lists_page( array(
	array( 'general' => array( 'list_uid' => 'listaaa', 'name' => 'Alpha' ) ),
) );
$_GET = array(
	'page' => 'mailblaze-for-wp-subscribers',
	'email' => 'person@example.com',
	'edit_list' => 'listaaa',
);
$_POST = array();
ob_start();
$screen->show_page();
$edit_html = ob_get_clean();
mb4wp_admin_assert( strpos( $edit_html, 'Subscriber details were updated' ) !== false, 'edit details renders a success notice' );
mb4wp_admin_assert( strpos( $edit_html, 'value="Ux Edited"' ) !== false, 'edit details shows the updated first name' );
mb4wp_admin_assert( strpos( $edit_html, 'Subscribed' ) !== false, 'edit details page shows the plain status label' );
mb4wp_admin_assert( preg_match( '/<a class="button" href="([^"]+)">Cancel<\/a>/', $edit_html, $cancel_match ) === 1, 'edit details includes a Cancel button' );
mb4wp_admin_assert( strpos( $cancel_match[1], 'edit_list' ) === false, 'Cancel leaves edit mode without saving' );

// Edit details error path surfaces the API error, not the HTTP reason phrase.
mb4wp_admin_reset();
mb4wp_queue_details( 'sub123', 'person@example.com', array( 'FNAME' => 'Ux' ) );
mb4wp_queue_fields( array(
	array( 'tag' => 'FNAME', 'label' => 'First name', 'required' => 'no', 'type' => array( 'identifier' => 'text' ) ),
) );
$GLOBALS['mb4wp_test_http_queue'][] = array(
	'status' => 422,
	'message' => 'Unprocessable Entity',
	'body' => json_encode( array(
		'status' => 'error',
		'code' => '140.010',
		'error' => 'The field PHONE is required by the list but it has not been provided!',
	) ),
);
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'edit_details', array(
	'email' => 'person@example.com',
	'list_uid' => 'listaaa',
	'subscriber_uid' => 'sub123',
	'fields' => array(
		'FNAME' => 'Ux Edited',
		'LNAME' => '',
	),
) );
mb4wp_admin_assert( empty( $result['ok'] ), 'edit details reports an API rejection' );
mb4wp_admin_assert( strpos( $result['message'], 'The field PHONE is required by the list but it has not been provided!' ) !== false, 'edit details shows the Mail Blaze error' );
mb4wp_admin_assert( strpos( $result['message'], 'Unprocessable Entity' ) === false, 'edit details does not show only the HTTP reason' );
mb4wp_admin_assert( strpos( $result['message'], 'Error: OK' ) === false, 'edit details does not show Error: OK' );

// Add to list: non-JSON HTTP 200
mb4wp_admin_reset();
mb4wp_queue_search_miss();
$GLOBALS['mb4wp_test_http_queue'][] = array(
	'status' => 200,
	'message' => 'OK',
	'body' => '<html><title>Login</title>Not JSON</html>',
);
$screen = mb4wp_admin_make_screen();
$result = $screen->dispatch_action( 'add_to_list', array(
	'email' => 'new@example.com',
	'list_uid' => 'listaaa',
	'FNAME' => 'Pat',
	'LNAME' => '',
) );
mb4wp_admin_assert( empty( $result['ok'] ), 'non-JSON HTTP 200 is an error' );
mb4wp_admin_assert( strpos( $result['message'], 'unreadable response' ) !== false, 'non-JSON HTTP 200 explains that the response was unreadable' );
mb4wp_admin_assert( strpos( $result['message'], 'Error: OK' ) === false, 'non-JSON HTTP 200 does not display Error: OK' );

// Blank subscriber search
mb4wp_admin_reset();
mb4wp_queue_lists_page( array() );
$_GET = array(
	'page' => 'mailblaze-for-wp-subscribers',
	'email' => '   ',
);
$_POST = array();
$screen = mb4wp_admin_make_screen();
ob_start();
$screen->show_page();
$blank_html = ob_get_clean();
$searched_subscribers = false;
foreach( $GLOBALS['mb4wp_test_http_calls'] as $call ) {
	if( strpos( $call['url'], 'search-by-email' ) !== false || strpos( $call['url'], '/subscribers/' ) !== false ) {
		$searched_subscribers = true;
	}
}
mb4wp_admin_assert( strpos( $blank_html, 'Please enter an email address.' ) !== false, 'blank subscriber search shows an inline error' );
mb4wp_admin_assert( strpos( $blank_html, 'required="required"' ) !== false, 'subscriber search email is required' );
mb4wp_admin_assert( $searched_subscribers === false, 'blank subscriber search does not look up a subscriber' );

// Plugins row does not keep an empty separator after Check for updates.
require_once MB4WP_PLUGIN_DIR . 'includes/admin/class-admin-texts.php';
$plugin_texts = new MB4WP_Admin_Texts( 'mailblaze-wp/mailblaze-wp.php' );
$meta_links = $plugin_texts->add_plugin_meta_links(
	array( '<a href="#check">Check for updates</a>', '' ),
	'mailblaze-wp/mailblaze-wp.php'
);
$meta_joined = implode( ' | ', $meta_links );
mb4wp_admin_assert( strpos( $meta_joined, 'Check for updates' ) !== false, 'Check for updates link is kept' );
mb4wp_admin_assert( strpos( $meta_joined, '||' ) === false && substr( rtrim( $meta_joined ), -1 ) !== '|', 'plugins row does not end with a separator' );

// Checkbox merge fields declare acceptsMultipleValues instead of creating a dynamic property.
require_once MB4WP_PLUGIN_DIR . 'includes/mailblaze/class-merge-field.php';
$deprecations = array();
set_error_handler( function( $errno, $errstr ) use ( &$deprecations ) {
	if( stripos( $errstr, 'deprecated' ) !== false || stripos( $errstr, 'dynamic property' ) !== false ) {
		$deprecations[] = $errstr;
	}
	return true;
} );
$checkbox_field = new MB4WP_MailBlaze_Merge_Field( 'Interests', 'checkbox', 'INTERESTS' );
$checkbox_field->acceptsMultipleValues = true;
restore_error_handler();
mb4wp_admin_assert( $checkbox_field->acceptsMultipleValues === true, 'checkbox fields can record multiple values' );
mb4wp_admin_assert( $deprecations === array(), 'setting acceptsMultipleValues does not emit a dynamic property deprecation' );

echo "\n{$passes} passed, {$failures} failed\n";
exit( $failures > 0 ? 1 : 0 );
