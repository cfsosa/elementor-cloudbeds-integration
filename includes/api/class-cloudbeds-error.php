<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalized Cloudbeds error payload builder.
 */
class CBINT_Cloudbeds_Error {

	/**
	 * Create a normalized error structure.
	 *
	 * @param string               $error_code Stable internal error code.
	 * @param string               $message Human-readable message.
	 * @param int|null             $status_code HTTP status when available.
	 * @param array<string, mixed> $details Additional safe details.
	 * @return array<string, mixed>
	 */
	public static function create( $error_code, $message, $status_code = null, array $details = [] ) {
		return [
			'error_code'  => sanitize_key( (string) $error_code ),
			'message'     => (string) $message,
			'status_code' => null === $status_code ? null : (int) $status_code,
			'details'     => CBINT_Log_Sanitizer::sanitize_context( $details ),
		];
	}

	/**
	 * Convert a WP_Error into the normalized error structure.
	 *
	 * @param WP_Error $error WordPress error instance.
	 * @param int|null $status_code HTTP status when available.
	 * @return array<string, mixed>
	 */
	public static function from_wp_error( WP_Error $error, $status_code = null ) {
		return self::create(
			$error->get_error_code(),
			$error->get_error_message(),
			$status_code,
			$error->get_error_data()
		);
	}
}
