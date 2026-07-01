<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Removes known secret keys from structured log context.
 */
class CBINT_Log_Sanitizer {

	/**
	 * Sensitive keys that must never be logged verbatim.
	 *
	 * @var string[]
	 */
	protected static $secret_keys = [
		'client_secret',
		'client_id',
		'refresh_token',
		'access_token',
		'token',
		'authorization',
		'api_key',
		'x-api-key',
		'cbint_x_api_key',
		'password',
		'secret',
	];

	/**
	 * Sanitize a flat or nested context array for safe diagnostics.
	 *
	 * @param array<string, mixed> $context Log context.
	 * @return array<string, mixed>
	 */
	public static function sanitize_context( array $context ) {
		$sanitized = [];

		foreach ( $context as $key => $value ) {
			$normalized_key = strtolower( (string) $key );

			if ( in_array( $normalized_key, self::$secret_keys, true ) ) {
				$sanitized[ $key ] = '[redacted]';
				continue;
			}

			if ( is_array( $value ) ) {
				$sanitized[ $key ] = self::sanitize_context( $value );
				continue;
			}

			$sanitized[ $key ] = $value;
		}

		return $sanitized;
	}
}
