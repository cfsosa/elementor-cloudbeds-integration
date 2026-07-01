<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point for API-layer refactor classes.
 */
class CBINT_API_Module {

	/**
	 * Register API services.
	 *
	 * @return void
	 */
	public static function register() {
		// API-layer scaffolding remains passive; the shared client is pulled via compatibility wrappers.
	}
}

if ( ! function_exists( 'cbint_get_cloudbeds_client' ) ) {
	/**
	 * Return the shared Cloudbeds client instance for legacy wrappers.
	 *
	 * @return CBINT_Cloudbeds_Client
	 */
	function cbint_get_cloudbeds_client() {
		return CBINT_Cloudbeds_Client_Factory::get_client();
	}
}
