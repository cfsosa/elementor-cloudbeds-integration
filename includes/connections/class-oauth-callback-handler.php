<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Manages temporary OAuth callback state for Cloudbeds admin flows.
 */
class CBINT_OAuth_Callback_Handler {

	/**
	 * Transient key prefix.
	 *
	 * @var string
	 */
	const TRANSIENT_PREFIX = 'cbint_cloudbeds_state_';

	/**
	 * Create and persist a single-use callback state token.
	 *
	 * @param int $connection_id Connection post ID.
	 * @param int $user_id Current user ID.
	 * @return string|WP_Error
	 */
	public function create_state( $connection_id, $user_id ) {
		$connection_id = (int) $connection_id;
		$user_id       = (int) $user_id;

		if ( $connection_id <= 0 || $user_id <= 0 ) {
			return new WP_Error( 'cbint_invalid_callback_context', 'Cloudbeds callback state could not be created for this administrator session.' );
		}

		$state = wp_generate_password( 64, false, false );

		set_transient(
			$this->get_transient_key( $state ),
			[
				'connection_id' => $connection_id,
				'user_id'       => $user_id,
				'created_at'    => time(),
			],
			CBINT_Cloudbeds_Config::get_callback_state_ttl()
		);

		return $state;
	}

	/**
	 * Validate and consume a callback state token.
	 *
	 * @param string $state Returned state token.
	 * @param int    $user_id Current user ID.
	 * @return array<string, int>|WP_Error
	 */
	public function validate_state( $state, $user_id ) {
		$state   = sanitize_text_field( (string) $state );
		$user_id = (int) $user_id;

		if ( '' === $state ) {
			return new WP_Error( 'cbint_missing_callback_state', 'Cloudbeds did not return a valid callback state.' );
		}

		$transient_key = $this->get_transient_key( $state );
		$payload       = get_transient( $transient_key );

		delete_transient( $transient_key );

		if ( ! is_array( $payload ) ) {
			return new WP_Error( 'cbint_invalid_callback_state', 'The Cloudbeds callback state is missing, expired, or has already been used.' );
		}

		if ( $user_id <= 0 || $user_id !== (int) ( $payload['user_id'] ?? 0 ) ) {
			return new WP_Error( 'cbint_callback_user_mismatch', 'This Cloudbeds callback does not belong to the current administrator session.' );
		}

		$created_at = isset( $payload['created_at'] ) ? (int) $payload['created_at'] : 0;
		$ttl        = CBINT_Cloudbeds_Config::get_callback_state_ttl();

		if ( $created_at <= 0 || ( time() - $created_at ) > $ttl ) {
			return new WP_Error( 'cbint_callback_state_expired', 'The Cloudbeds callback state expired before the connection could be completed.' );
		}

		return [
			'connection_id' => (int) ( $payload['connection_id'] ?? 0 ),
			'user_id'       => (int) ( $payload['user_id'] ?? 0 ),
		];
	}

	/**
	 * Build the transient key for a state token.
	 *
	 * @param string $state State token.
	 * @return string
	 */
	protected function get_transient_key( $state ) {
		return self::TRANSIENT_PREFIX . md5( sanitize_text_field( (string) $state ) );
	}
}
