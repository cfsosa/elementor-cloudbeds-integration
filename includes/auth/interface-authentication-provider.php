<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Common contract for Cloudbeds authentication providers.
 */
interface CBINT_Authentication_Provider {

	/**
	 * Return the current bearer credential when available.
	 *
	 * @return string
	 */
	public function get_bearer_token();

	/**
	 * Return whether the provider has enough state to attempt authentication.
	 *
	 * @return bool
	 */
	public function is_connected();

	/**
	 * Return a lightweight connectivity assessment.
	 *
	 * @return array<string, mixed>
	 */
	public function test_connection();

	/**
	 * Return request headers for the current provider strategy.
	 *
	 * @return array<string, string>
	 */
	public function get_auth_headers();

	/**
	 * Return the last provider error, when available.
	 *
	 * @return WP_Error|null
	 */
	public function get_last_error();
}
