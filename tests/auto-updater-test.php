<?php
/**
 * Auto-updater, version strings, and release ZIP checks.
 * HTTP is stubbed. Nothing is downloaded, tagged, or published.
 */

$plugin_root = dirname( __DIR__ );
$GLOBALS['mb4wp_update_warnings'] = array();
$GLOBALS['mb4wp_http_mode'] = 'release';
$GLOBALS['mb4wp_http_urls'] = array();
$GLOBALS['mb4wp_site_options'] = array();
$GLOBALS['mb4wp_plugin_options'] = array(
	'mb4wp_settings' => array(
		'api_key' => 'test-api-key-do-not-log',
	),
);
$GLOBALS['mb4wp_filters'] = array();
$GLOBALS['mb4wp_actions'] = array();

set_error_handler( function( $errno, $errstr ) {
	$GLOBALS['mb4wp_update_warnings'][] = $errstr;
	return true;
} );

define( 'ABSPATH', $plugin_root . '/' );
define( 'WP_DEBUG', true );
define( 'WP_PLUGIN_DIR', dirname( $plugin_root ) );
define( 'WPMU_PLUGIN_DIR', $plugin_root . '/mu-plugins-absent' );
define( 'MB4WP_PLUGIN_DIR', $plugin_root . '/' );
define( 'MB4WP_PLUGIN_FILE', $plugin_root . '/mailblaze-wp.php' );

$GLOBALS['wp_version'] = '6.8.1';

function mb4wp_assert_same( $expected, $actual, $message ) {
	if( $expected !== $actual ) {
		fwrite( STDERR, $message . ' expected ' . var_export( $expected, true ) . ' got ' . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

function mb4wp_assert_true( $actual, $message ) {
	if( $actual !== true ) {
		fwrite( STDERR, $message . ' expected true got ' . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

function mb4wp_assert_contains( $needle, $haystack, $message ) {
	if( strpos( (string) $haystack, $needle ) === false ) {
		fwrite( STDERR, $message . ' missing ' . $needle . "\n" );
		exit( 1 );
	}
}

class WP_Error {
	public $code;
	public $message;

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

function is_wp_error( $thing ) {
	return $thing instanceof WP_Error;
}

function plugin_basename( $file ) {
	$file = wp_normalize_path( $file );
	$plugin_dir = wp_normalize_path( WP_PLUGIN_DIR );
	$file = preg_replace( '#^' . preg_quote( $plugin_dir, '#' ) . '/#', '', $file );
	return trim( $file, '/' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ) {
	return (string) $url;
}

function balanceTags( $text, $force = false ) {
	unset( $force );
	return $text;
}

function get_available_languages() {
	return array();
}

function wp_kses( $text, $allowed = array() ) {
	unset( $allowed );
	return $text;
}

function wp_doing_cron() {
	return false;
}

function wp_normalize_path( $path ) {
	return str_replace( '\\', '/', $path );
}

function trailingslashit( $value ) {
	return rtrim( $value, '/\\' ) . '/';
}

function plugins_url( $path = '', $plugin = '' ) {
	unset( $plugin );
	return 'http://example.test/wp-content/plugins/' . ltrim( $path, '/' );
}

function wp_parse_url( $url, $component = -1 ) {
	return parse_url( $url, $component );
}

function add_query_arg( $args, $url ) {
	if( ! is_array( $args ) || empty( $args ) ) {
		return $url;
	}
	$separator = ( strpos( $url, '?' ) === false ) ? '?' : '&';
	return $url . $separator . http_build_query( $args );
}

function apply_filters( $tag, $value, ...$args ) {
	if( empty( $GLOBALS['mb4wp_filters'][ $tag ] ) ) {
		return $value;
	}
	foreach( $GLOBALS['mb4wp_filters'][ $tag ] as $callback ) {
		$value = call_user_func_array( $callback, array_merge( array( $value ), $args ) );
	}
	return $value;
}

function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
	unset( $priority, $accepted_args );
	$GLOBALS['mb4wp_filters'][ $tag ][] = $callback;
}

function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
	unset( $priority, $accepted_args );
	$GLOBALS['mb4wp_actions'][ $tag ][] = $callback;
}

function remove_filter() {
}

function remove_action() {
}

function did_action() {
	return 0;
}

function do_action() {
}

function register_deactivation_hook() {
}

function wp_next_scheduled() {
	return false;
}

function wp_schedule_event() {
}

function wp_clear_scheduled_hook() {
}

function wp_rand( $min = 0, $max = 0 ) {
	return $min;
}

function is_admin() {
	return true;
}

function get_locale() {
	return 'en_US';
}

function load_textdomain() {
	return true;
}

function current_user_can() {
	return true;
}

function get_site_option( $name, $default = false ) {
	if( array_key_exists( $name, $GLOBALS['mb4wp_site_options'] ) ) {
		return $GLOBALS['mb4wp_site_options'][ $name ];
	}
	return $default;
}

function update_site_option( $name, $value ) {
	$GLOBALS['mb4wp_site_options'][ $name ] = $value;
	return true;
}

function delete_site_option( $name ) {
	unset( $GLOBALS['mb4wp_site_options'][ $name ] );
	return true;
}

function get_option( $name, $default = false ) {
	if( array_key_exists( $name, $GLOBALS['mb4wp_plugin_options'] ) ) {
		return $GLOBALS['mb4wp_plugin_options'][ $name ];
	}
	return $default;
}

function update_option( $name, $value ) {
	$GLOBALS['mb4wp_plugin_options'][ $name ] = $value;
	return true;
}

function __( $text ) {
	return $text;
}

function translate( $text ) {
	return $text;
}

function _cleanup_header_comment( $str ) {
	return trim( preg_replace( '/\s*(?:\*\/|\?>).*/', '', $str ) );
}

function get_plugin_data( $file ) {
	$content = file_get_contents( $file );
	$headers = array(
		'Name' => 'Plugin Name',
		'PluginURI' => 'Plugin URI',
		'Version' => 'Version',
		'Description' => 'Description',
		'Author' => 'Author',
		'AuthorURI' => 'Author URI',
		'TextDomain' => 'Text Domain',
	);
	$data = array();
	foreach( $headers as $key => $name ) {
		if( preg_match( '/^[ \t\/*#@]*' . preg_quote( $name, '/' ) . ':(.*)$/mi', $content, $match ) ) {
			$data[ $key ] = _cleanup_header_comment( $match[1] );
		} else {
			$data[ $key ] = '';
		}
	}
	return $data;
}

function wp_remote_retrieve_response_code( $response ) {
	return $response['response']['code'];
}

function wp_remote_retrieve_body( $response ) {
	return $response['body'];
}

function mb4wp_json_response( $payload ) {
	return array(
		'response' => array( 'code' => 200 ),
		'body' => json_encode( $payload ),
	);
}

function wp_remote_get( $url, $args = array() ) {
	unset( $args );
	$GLOBALS['mb4wp_http_urls'][] = $url;

	if( $GLOBALS['mb4wp_http_mode'] === 'timeout' ) {
		return new WP_Error( 'http_request_failed', 'Connection timed out' );
	}

	if( $GLOBALS['mb4wp_http_mode'] === 'error' ) {
		return new WP_Error( 'http_request_failed', 'Could not resolve host' );
	}

	$parts = parse_url( $url );
	$path = isset( $parts['path'] ) ? $parts['path'] : '';
	$remote = '1.3.1-test';
	$asset = 'https://github.com/mailblaze/mailblaze-wp/releases/download/v' . $remote . '/mailblaze-wp.zip';

	if( substr( $path, -strlen( '/releases/latest' ) ) === '/releases/latest' ) {
		return mb4wp_json_response( array(
			'tag_name' => 'v' . $remote,
			'draft' => false,
			'prerelease' => false,
			'created_at' => '2026-12-21T12:00:00Z',
			'body' => 'Test release ' . $remote,
			'zipball_url' => 'https://api.github.com/repos/mailblaze/mailblaze-wp/zipball/v' . $remote,
			'assets' => array(
				array(
					'name' => 'notes.txt',
					'browser_download_url' => 'https://github.com/mailblaze/mailblaze-wp/releases/download/v' . $remote . '/notes.txt',
					'url' => 'https://api.github.com/repos/mailblaze/mailblaze-wp/releases/assets/1',
					'download_count' => 1,
				),
				array(
					'name' => 'mailblaze-wp.zip',
					'browser_download_url' => $asset,
					'url' => 'https://api.github.com/repos/mailblaze/mailblaze-wp/releases/assets/2',
					'download_count' => 4,
				),
			),
		) );
	}

	if( strpos( $path, '/contents/mailblaze-wp.php' ) !== false ) {
		$header = "<?php\n/*\nPlugin Name: Mail Blaze for WP\nVersion: {$remote}\n*/\n";
		return mb4wp_json_response( array(
			'encoding' => 'base64',
			'content' => base64_encode( $header ),
		) );
	}

	if( strpos( $path, '/contents/readme.txt' ) !== false ) {
		$readme = "=== Mail Blaze for WP ===\nRequires at least: 4.1\nTested up to: 6.8\nStable tag: {$remote}\n\nSimulated release.\n\n== Description ==\n\nSimulated details.\n\n== Changelog ==\n\n= {$remote} =\n* Simulated release notes for the details view.\n";
		return mb4wp_json_response( array(
			'encoding' => 'base64',
			'content' => base64_encode( $readme ),
		) );
	}

	return array(
		'response' => array( 'code' => 404 ),
		'body' => '{}',
	);
}

function mb4wp_read_version_strings( $root ) {
	$header = file_get_contents( $root . '/mailblaze-wp.php' );
	$readme = file_get_contents( $root . '/readme.txt' );
	preg_match( '/^Version:\s*(.+)$/mi', $header, $header_match );
	preg_match( "/define\(\s*'MB4WP_VERSION',\s*'([^']+)'\s*\)/", $header, $constant_match );
	preg_match( '/^Stable tag:\s*(.+)$/mi', $readme, $readme_match );

	return array(
		'header' => isset( $header_match[1] ) ? trim( $header_match[1] ) : '',
		'constant' => isset( $constant_match[1] ) ? trim( $constant_match[1] ) : '',
		'readme' => isset( $readme_match[1] ) ? trim( $readme_match[1] ) : '',
	);
}

$versions = mb4wp_read_version_strings( $plugin_root );
mb4wp_assert_same( '1.3.0', $versions['header'], 'plugin header version' );
mb4wp_assert_same( '1.3.0', $versions['constant'], 'MB4WP_VERSION constant' );
mb4wp_assert_same( '1.3.0', $versions['readme'], 'readme stable tag' );

$settings_before = $GLOBALS['mb4wp_plugin_options'];

require $plugin_root . '/includes/update-checker.php';

$checker = mb4wp_register_update_checker();
mb4wp_assert_true( is_object( $checker ), 'update checker initializes' );
mb4wp_assert_same( 'https://github.com/mailblaze/mailblaze-wp/', $checker->metadataUrl, 'checker points at the public GitHub mirror' );
mb4wp_assert_same( '1.3.0', $checker->getInstalledVersion(), 'installed version matches the plugin header' );
mb4wp_assert_same( false, $checker->debugMode, 'PUC debug notices stay off' );
mb4wp_assert_true( strpos( $checker->pluginFile, 'mailblaze-wp.php' ) !== false, 'checker binds to the running plugin file' );
mb4wp_assert_same( 'mailblaze-wp', $checker->slug, 'canonical plugin slug' );

$api = $checker->getVcsApi();
mb4wp_assert_true( is_object( $api ), 'GitHub VCS API is available' );

$GLOBALS['mb4wp_http_mode'] = 'timeout';
$GLOBALS['mb4wp_update_warnings'] = array();
$timeout_update = $checker->checkForUpdates();
mb4wp_assert_same( null, $timeout_update, 'timeout does not produce an update' );
mb4wp_assert_same( array(), $GLOBALS['mb4wp_update_warnings'], 'timeout produces no PHP warnings' );

$GLOBALS['mb4wp_http_mode'] = 'error';
$GLOBALS['mb4wp_update_warnings'] = array();
$error_update = $checker->checkForUpdates();
mb4wp_assert_same( null, $error_update, 'HTTP error does not produce an update' );
mb4wp_assert_same( array(), $GLOBALS['mb4wp_update_warnings'], 'HTTP error produces no PHP warnings' );

$other_puc = sys_get_temp_dir() . '/mb4wp-other-puc-' . getmypid();
if( ! is_dir( $other_puc ) ) {
	mkdir( $other_puc, 0777, true );
}
$copy_cmd = 'cp -a ' . escapeshellarg( $plugin_root . '/plugin-update-checker/.' ) . ' ' . escapeshellarg( $other_puc );
exec( $copy_cmd, $copy_output, $copy_status );
mb4wp_assert_same( 0, $copy_status, 'copied a second PUC bundle' );
$GLOBALS['mb4wp_update_warnings'] = array();
require $other_puc . '/plugin-update-checker.php';
mb4wp_assert_true( class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory', false ), 'PUC factory remains available after a second bundle loads' );
mb4wp_assert_same( array(), $GLOBALS['mb4wp_update_warnings'], 'second PUC bundle produces no PHP warnings' );

$GLOBALS['mb4wp_http_mode'] = 'release';
$GLOBALS['mb4wp_http_urls'] = array();
$GLOBALS['mb4wp_update_warnings'] = array();
$update = $checker->checkForUpdates();
$updates = new stdClass();
$updates->response = array();
$updates->no_update = array();
$injected = $checker->injectUpdate( $updates );

$saw_latest_release = false;
foreach( $GLOBALS['mb4wp_http_urls'] as $url ) {
	if( strpos( $url, 'https://api.github.com/repos/mailblaze/mailblaze-wp/releases/latest' ) === 0 ) {
		$saw_latest_release = true;
	}
}
mb4wp_assert_true( $saw_latest_release, 'PUC asked GitHub for the latest release' );
mb4wp_assert_true( is_object( $update ), 'a newer release is detected' );
mb4wp_assert_same( '1.3.1-test', $update->version, 'detected test version' );
$asset = 'https://github.com/mailblaze/mailblaze-wp/releases/download/v1.3.1-test/mailblaze-wp.zip';
mb4wp_assert_same( $asset, $update->download_url, 'download uses the release zip asset' );
mb4wp_assert_true( strpos( $update->download_url, 'zipball' ) === false, 'source zipball is not the package' );

$key = null;
foreach( $injected->response as $plugin_file => $wp_update ) {
	$key = $plugin_file;
	mb4wp_assert_same( '1.3.1-test', $wp_update->new_version, 'WordPress update list version' );
	mb4wp_assert_same( $asset, $wp_update->package, 'WordPress update package' );
	mb4wp_assert_same( 'mailblaze-wp', $wp_update->slug, 'WordPress update slug' );
}
mb4wp_assert_true( is_string( $key ) && $key !== '', 'the update is listed for this plugin' );
mb4wp_assert_true( isset( $injected->no_update ) || isset( $injected->response ), 'WordPress auto-update lists are present' );

$info = $checker->requestInfo();
mb4wp_assert_true( is_object( $info ), 'View details info is available' );
mb4wp_assert_same( '1.3.1-test', $info->version, 'View details version' );
$changelog = '';
if( isset( $info->sections['changelog'] ) ) {
	$changelog = $info->sections['changelog'];
}
mb4wp_assert_contains( 'Simulated release notes for the details view.', $changelog, 'View details changelog comes from readme.txt' );
mb4wp_assert_same( '6.8', $info->tested, 'View details tested-up-to comes from readme.txt' );

require_once $plugin_root . '/plugin-update-checker/vendor/PucReadmeParser.php';
$local_readme = ( new PucReadmeParser() )->parse_readme( $plugin_root . '/readme.txt' );
mb4wp_assert_same( '6.8', $local_readme['tested_up_to'], 'shipped readme is tested up to 6.8' );
mb4wp_assert_same( '1.3.0', $local_readme['stable_tag'], 'shipped readme stable tag is 1.3.0' );
mb4wp_assert_contains( 'Mail Blaze → Subscribers', $local_readme['sections']['changelog'], '1.3.0 changelog is included for View details' );
mb4wp_assert_same( $settings_before, $GLOBALS['mb4wp_plugin_options'], 'update check does not alter plugin settings or API key' );
mb4wp_assert_same( array(), $GLOBALS['mb4wp_update_warnings'], 'successful update check produces no PHP warnings' );

$legacy_dir = sys_get_temp_dir() . '/mailblaze-wp-master-' . getmypid();
if( ! is_dir( $legacy_dir ) ) {
	mkdir( $legacy_dir, 0777, true );
}
copy( $plugin_root . '/mailblaze-wp.php', $legacy_dir . '/mailblaze-wp.php' );
$legacy_checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
	MB4WP_UPDATE_GITHUB_URL,
	$legacy_dir . '/mailblaze-wp.php',
	MB4WP_PLUGIN_SLUG
);
$legacy_checker->debugMode = false;
mb4wp_assert_true( strpos( $legacy_checker->pluginFile, 'mailblaze-wp.php' ) !== false, 'legacy folder still binds to mailblaze-wp.php' );
mb4wp_assert_same( 'mailblaze-wp', $legacy_checker->slug, 'legacy folder keeps the canonical slug' );

function mb4wp_zip_read( $path ) {
	$data = file_get_contents( $path );
	mb4wp_assert_true( is_string( $data ) && $data !== '', 'ZIP is readable' );

	$eocd = strrpos( $data, "PK\x05\x06" );
	mb4wp_assert_true( $eocd !== false, 'ZIP end of central directory exists' );
	$entries = unpack( 'vdisk/vstart/vcount/vtotal/Vsize/Voffset/vcomment', substr( $data, $eocd + 4, 18 ) );
	$offset = $entries['offset'];
	$files = array();

	for( $i = 0; $i < $entries['total']; $i++ ) {
		$header = unpack( 'Vsig/vmade/vneeded/vflag/vmethod/vmtime/vmdate/Vcrc/Vcompressed/Vuncompressed/vnamelen/vextralen/vcommentlen/vdisk/vinternal/Vexternal/Vlocal', substr( $data, $offset, 46 ) );
		$name = substr( $data, $offset + 46, $header['namelen'] );
		$local = $header['local'];
		$local_header = unpack( 'Vsig/vneeded/vflag/vmethod/vmtime/vmdate/Vcrc/Vcompressed/Vuncompressed/vnamelen/vextralen', substr( $data, $local, 30 ) );
		$payload = substr( $data, $local + 30 + $local_header['namelen'] + $local_header['extralen'], $header['compressed'] );
		if( $header['method'] === 8 ) {
			$payload = gzinflate( $payload );
		}
		$files[ $name ] = $payload;
		$offset += 46 + $header['namelen'] + $header['extralen'] + $header['commentlen'];
	}

	return $files;
}

$zip_path = sys_get_temp_dir() . '/mailblaze-wp-test-' . getmypid() . '.zip';
$built_zip = getenv( 'MB4WP_TEST_ZIP' );
if( is_string( $built_zip ) && $built_zip !== '' && is_file( $built_zip ) ) {
	$zip_path = $built_zip;
} else {
	$build = escapeshellarg( $plugin_root . '/scripts/build-release-zip.sh' );
	exec( 'bash ' . $build . ' ' . escapeshellarg( $zip_path ), $build_output, $build_status );
	mb4wp_assert_same( 0, $build_status, 'build script succeeds' );
}
mb4wp_assert_true( is_file( $zip_path ), 'build script wrote a ZIP' );

$zip_files = mb4wp_zip_read( $zip_path );
$names = array_keys( $zip_files );
$zip_header = isset( $zip_files['mailblaze-wp/mailblaze-wp.php'] ) ? $zip_files['mailblaze-wp/mailblaze-wp.php'] : '';
$zip_readme = isset( $zip_files['mailblaze-wp/readme.txt'] ) ? $zip_files['mailblaze-wp/readme.txt'] : '';
if( getenv( 'MB4WP_TEST_ZIP' ) === false || getenv( 'MB4WP_TEST_ZIP' ) === '' ) {
	unlink( $zip_path );
}

mb4wp_assert_true( in_array( 'mailblaze-wp/mailblaze-wp.php', $names, true ), 'ZIP top-level folder is mailblaze-wp' );
mb4wp_assert_true( in_array( 'mailblaze-wp/includes/update-checker.php', $names, true ), 'ZIP includes the updater' );
mb4wp_assert_true( in_array( 'mailblaze-wp/plugin-update-checker/plugin-update-checker.php', $names, true ), 'ZIP includes bundled PUC' );

foreach( $names as $name ) {
	mb4wp_assert_true( strpos( $name, 'mailblaze-wp/' ) === 0, 'every ZIP path stays under mailblaze-wp/' );
	mb4wp_assert_true( strpos( $name, 'mailblaze-wp/tests/' ) !== 0, 'ZIP excludes tests' );
	mb4wp_assert_true( strpos( $name, 'mailblaze-wp/scripts/' ) !== 0, 'ZIP excludes scripts' );
	mb4wp_assert_true( strpos( $name, 'mailblaze-wp/docs/' ) !== 0, 'ZIP excludes docs' );
	mb4wp_assert_true( strpos( $name, '/.git/' ) === false, 'ZIP excludes git files' );
	mb4wp_assert_true( substr( $name, -strlen( 'bitbucket-pipelines.yml' ) ) !== 'bitbucket-pipelines.yml', 'ZIP excludes CI config' );
}

mb4wp_assert_contains( 'Version: 1.3.0', $zip_header, 'ZIP plugin header version' );
mb4wp_assert_contains( "define( 'MB4WP_VERSION', '1.3.0' );", $zip_header, 'ZIP MB4WP_VERSION constant' );
mb4wp_assert_contains( 'Stable tag: 1.3.0', $zip_readme, 'ZIP readme stable tag' );
mb4wp_assert_contains( 'Tested up to: 6.8', $zip_readme, 'ZIP readme tested up to' );

echo "ok auto-updater\n";
