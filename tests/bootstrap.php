<?php

/**
 * Minimal WordPress stubs so plugin API classes can run without WordPress.
 */

if( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', sys_get_temp_dir() . '/' );
}

if( ! defined( 'MB4WP_VERSION' ) ) {
	define( 'MB4WP_VERSION', '1.1.1' );
}

if( ! defined( 'MB4WP_PLUGIN_DIR' ) ) {
	define( 'MB4WP_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
}

$GLOBALS['mb4wp_test_http_queue'] = array();
$GLOBALS['mb4wp_test_http_calls'] = array();
$GLOBALS['mb4wp_test_logs'] = array();
$GLOBALS['mb4wp_test_filters'] = array();
$GLOBALS['mb4wp_test_api_key'] = 'test-api-key-do-not-log';

class WP_Error {
	private $code;
	private $message;

	public function __construct( $code = '', $message = '' ) {
		$this->code = $code;
		$this->message = $message;
	}

	public function get_error_code() {
		return $this->code;
	}

	public function get_error_message() {
		return $this->message;
	}
}

function apply_filters( $tag, $value, ...$args ) {
	if( empty( $GLOBALS['mb4wp_test_filters'][ $tag ] ) ) {
		return $value;
	}

	foreach( $GLOBALS['mb4wp_test_filters'][ $tag ] as $callback ) {
		$value = call_user_func_array( $callback, array_merge( array( $value ), $args ) );
	}

	return $value;
}

function maybe_unserialize( $value ) {
	return $value;
}

function add_query_arg( ...$args ) {
	if( isset( $args[0] ) && is_array( $args[0] ) ) {
		$query = $args[0];
		$url = isset( $args[1] ) ? $args[1] : '';
	} else {
		$query = array( $args[0] => isset( $args[1] ) ? $args[1] : '' );
		$url = isset( $args[2] ) ? $args[2] : '';
	}

	$separator = ( strpos( (string) $url, '?' ) === false ) ? '?' : '&';
	return $url . $separator . http_build_query( $query );
}

function get_bloginfo( $show = '' ) {
	return 'https://example.test';
}

function wp_remote_request( $url, $args = array() ) {
	$GLOBALS['mb4wp_test_http_calls'][] = array(
		'url' => $url,
		'args' => $args,
	);

	if( empty( $GLOBALS['mb4wp_test_http_queue'] ) ) {
		return new WP_Error( 'http_request_failed', 'No mock response queued for ' . $url );
	}

	$next = array_shift( $GLOBALS['mb4wp_test_http_queue'] );

	if( isset( $next['assert'] ) && is_callable( $next['assert'] ) ) {
		$next['assert']( $url, $args );
	}

	if( ! empty( $next['wp_error'] ) ) {
		return new WP_Error( $next['code'], $next['message'] );
	}

	return array(
		'response' => array(
			'code' => $next['status'],
			'message' => isset( $next['message'] ) ? $next['message'] : '',
		),
		'body' => isset( $next['body'] ) ? $next['body'] : '',
		'headers' => array(),
	);
}

function wp_remote_retrieve_response_code( $response ) {
	return isset( $response['response']['code'] ) ? $response['response']['code'] : 0;
}

function wp_remote_retrieve_response_message( $response ) {
	return isset( $response['response']['message'] ) ? $response['response']['message'] : '';
}

function wp_remote_retrieve_body( $response ) {
	return isset( $response['body'] ) ? $response['body'] : '';
}

function wp_remote_retrieve_headers( $response ) {
	return isset( $response['headers'] ) ? $response['headers'] : array();
}

function mb4wp_obfuscate_email_addresses( $string ) {
	return $string;
}

class MB4WP_Test_Log {
	public function debug( $message ) {
		$GLOBALS['mb4wp_test_logs'][] = array( 'level' => 'debug', 'message' => $message );
		return true;
	}

	public function info( $message ) {
		$GLOBALS['mb4wp_test_logs'][] = array( 'level' => 'info', 'message' => $message );
		return true;
	}

	public function warning( $message ) {
		$GLOBALS['mb4wp_test_logs'][] = array( 'level' => 'warning', 'message' => $message );
		return true;
	}

	public function error( $message ) {
		$GLOBALS['mb4wp_test_logs'][] = array( 'level' => 'error', 'message' => $message );
		return true;
	}
}

function mb4wp( $service = null ) {
	static $container;

	if( ! $container ) {
		$container = array(
			'api' => new MB4WP_API( $GLOBALS['mb4wp_test_api_key'] ),
			'log' => new MB4WP_Test_Log(),
		);
	}

	if( $service === null ) {
		return $container;
	}

	return $container[ $service ];
}

function mb4wp_test_reset() {
	$GLOBALS['mb4wp_test_http_queue'] = array();
	$GLOBALS['mb4wp_test_http_calls'] = array();
	$GLOBALS['mb4wp_test_logs'] = array();
}

function mb4wp_test_queue_json( $status, $payload, $assert = null ) {
	$GLOBALS['mb4wp_test_http_queue'][] = array(
		'status' => $status,
		'body' => is_string( $payload ) ? $payload : json_encode( $payload ),
		'assert' => $assert,
	);
}

function mb4wp_test_queue_error( $code, $message ) {
	$GLOBALS['mb4wp_test_http_queue'][] = array(
		'wp_error' => true,
		'code' => $code,
		'message' => $message,
	);
}

require_once MB4WP_PLUGIN_DIR . 'includes/api/class-exception.php';
require_once MB4WP_PLUGIN_DIR . 'includes/api/class-connection-exception.php';
require_once MB4WP_PLUGIN_DIR . 'includes/api/class-resource-not-found-exception.php';
require_once MB4WP_PLUGIN_DIR . 'includes/api/class-api-client.php';
require_once MB4WP_PLUGIN_DIR . 'includes/api/class-api.php';
require_once MB4WP_PLUGIN_DIR . 'includes/class-mailblaze.php';
