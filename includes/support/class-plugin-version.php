<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Central plugin metadata and environment helpers for refactor modules.
 */
class CBINT_Plugin_Version {

	/**
	 * Return the plugin version constant.
	 *
	 * @return string
	 */
	public static function get_version() {
		return defined( 'CBINT_PLUGIN_VERSION' ) ? (string) CBINT_PLUGIN_VERSION : '0.0.0';
	}

	/**
	 * Return the main plugin file path.
	 *
	 * @return string
	 */
	public static function get_plugin_file() {
		return defined( 'CBINT_PLUGIN_FILE' ) ? (string) CBINT_PLUGIN_FILE : '';
	}

	/**
	 * Return the plugin directory path.
	 *
	 * @return string
	 */
	public static function get_plugin_path() {
		return defined( 'CBINT_PLUGIN_PATH' ) ? (string) CBINT_PLUGIN_PATH : '';
	}

	/**
	 * Return the plugin directory URL when WordPress helpers are available.
	 *
	 * @return string
	 */
	public static function get_plugin_url() {
		$plugin_file = self::get_plugin_file();

		if ( $plugin_file === '' || ! function_exists( 'plugin_dir_url' ) ) {
			return '';
		}

		return (string) plugin_dir_url( $plugin_file );
	}

	/**
	 * Basic environment information for diagnostics screens.
	 *
	 * @return array<string, string>
	 */
	public static function get_environment_snapshot() {
		return [
			'plugin_version' => self::get_version(),
			'php_version'    => (string) PHP_VERSION,
			'wp_version'     => function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'version' ) : '',
		];
	}
}
