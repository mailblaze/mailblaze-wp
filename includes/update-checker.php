<?php
// Prevent direct file access
defined( 'ABSPATH' ) or exit;

/**
 * Canonical plugin slug and release ZIP names.
 *
 * Current GitHub archive installs unpack to mailblaze-wp-master/. The release
 * ZIP uses mailblaze-wp/ so WordPress installs a stable folder. The checker is
 * bound to the running plugin file, so a renamed folder still matches.
 */
if( ! defined( 'MB4WP_PLUGIN_SLUG' ) ) {
	define( 'MB4WP_PLUGIN_SLUG', 'mailblaze-wp' );
}

if( ! defined( 'MB4WP_UPDATE_GITHUB_URL' ) ) {
	define( 'MB4WP_UPDATE_GITHUB_URL', 'https://github.com/mailblaze/mailblaze-wp/' );
}

if( ! defined( 'MB4WP_UPDATE_ASSET_REGEX' ) ) {
	define( 'MB4WP_UPDATE_ASSET_REGEX', '/^mailblaze-wp\.zip$/i' );
}

/**
 * Register the bundled Plugin Update Checker against the public GitHub mirror.
 *
 * Bundled library: YahnisElsts plugin-update-checker 5.7 (MIT), loaded through
 * the versioned v5 / v5p7 namespace so another plugin can bundle PUC too.
 *
 * Failures stay silent in WP Admin. PUC debug notices stay off even when
 * WP_DEBUG is on.
 *
 * @return \YahnisElsts\PluginUpdateChecker\v5p7\Vcs\PluginUpdateChecker|null
 */
function mb4wp_register_update_checker() {
	static $registered = null;

	if( $registered !== null ) {
		return $registered;
	}

	try {
		if( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory', false ) ) {
			$loader = MB4WP_PLUGIN_DIR . 'plugin-update-checker/plugin-update-checker.php';
			if( ! is_readable( $loader ) ) {
				$registered = false;
				return null;
			}
			require_once $loader;
		}

		$plugin_file = defined( 'MB4WP_PLUGIN_FILE' ) ? MB4WP_PLUGIN_FILE : ( MB4WP_PLUGIN_DIR . 'mailblaze-wp.php' );

		$update_checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			MB4WP_UPDATE_GITHUB_URL,
			$plugin_file,
			MB4WP_PLUGIN_SLUG
		);

		$update_checker->debugMode = false;
		$update_checker->getVcsApi()->enableReleaseAssets( MB4WP_UPDATE_ASSET_REGEX );

		$registered = $update_checker;
		return $update_checker;
	} catch( \Exception $e ) {
		$registered = false;
		return null;
	}
}
