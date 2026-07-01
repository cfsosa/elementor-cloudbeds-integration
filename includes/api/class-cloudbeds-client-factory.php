<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides a shared client instance for legacy compatibility wrappers.
 */
class CBINT_Cloudbeds_Client_Factory {

	/**
	 * Shared client instance.
	 *
	 * @var CBINT_Cloudbeds_Client|null
	 */
	protected static $client = null;

	/**
	 * Return a shared client instance.
	 *
	 * @return CBINT_Cloudbeds_Client
	 */
	public static function get_client() {
		if ( null === self::$client ) {
			self::$client = new CBINT_Cloudbeds_Client(
				[
					'base_url' => CBINT_Cloudbeds_Config::get_api_base_url(),
					'timeout'  => CBINT_Cloudbeds_Config::get_request_timeout(),
				],
				cbint_get_logger()
			);
		}

		return self::$client;
	}
}
