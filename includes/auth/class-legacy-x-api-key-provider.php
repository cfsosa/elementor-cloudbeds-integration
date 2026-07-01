<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deprecated compatibility provider for legacy X-API-KEY requests.
 */
class CBINT_Legacy_X_API_Key_Provider implements CBINT_Authentication_Provider {

	/**
	 * Legacy API key value.
	 *
	 * @var string
	 */
	protected $api_key = '';

	/**
	 * Last provider error.
	 *
	 * @var WP_Error|null
	 */
	protected $last_error = null;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $args Provider arguments.
	 */
	public function __construct( array $args = [] ) {
		$this->api_key = sanitize_text_field( (string) ( $args['api_key'] ?? '' ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_bearer_token() {
		if ( '' === $this->api_key ) {
			$this->last_error = new WP_Error( 'cbint_missing_legacy_x_api_key', 'Legacy Cloudbeds X-API-KEY is missing.' );
			return '';
		}

		$this->last_error = null;

		return $this->api_key;
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_connected() {
		return '' !== $this->api_key;
	}

	/**
	 * {@inheritDoc}
	 */
	public function test_connection() {
		if ( $this->is_connected() ) {
			return [
				'success' => true,
				'message' => 'Legacy X-API-KEY is available.',
			];
		}

		return [
			'success' => false,
			'message' => 'Legacy X-API-KEY is missing.',
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_auth_headers() {
		$token = $this->get_bearer_token();

		if ( '' === $token ) {
			return [];
		}

		return [
			'x-api-key' => $token,
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_last_error() {
		return $this->last_error;
	}
}
