<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point for shared support-layer services.
 */
class CBINT_Support_Module {

	/**
	 * Register support services.
	 *
	 * @return void
	 */
	public static function register() {
		// Support services are resolved lazily via helper accessors.
	}
}

if ( ! function_exists( 'cbint_get_logger' ) ) {
	/**
	 * Return the shared sanitized logger instance.
	 *
	 * @return CBINT_Logger
	 */
	function cbint_get_logger() {
		static $logger = null;

		if ( null === $logger ) {
			$logger = new CBINT_WordPress_Logger();
		}

		return $logger;
	}
}
