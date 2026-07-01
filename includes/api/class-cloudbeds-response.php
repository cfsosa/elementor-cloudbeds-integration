<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalized Cloudbeds response builder for later client/service phases.
 */
class CBINT_Cloudbeds_Response {

	/**
	 * Create a success response in the target plugin-wide shape.
	 *
	 * @param array<string, mixed> $data Response payload.
	 * @param int                  $status_code HTTP status.
	 * @param string|null          $message Optional human-readable message.
	 * @return array<string, mixed>
	 */
	public static function success( array $data = [], $status_code = 200, $message = null ) {
		return [
			'success'     => true,
			'status_code' => (int) $status_code,
			'data'        => $data,
			'error_code'  => null,
			'message'     => null === $message ? null : (string) $message,
		];
	}

	/**
	 * Create an error response in the target plugin-wide shape.
	 *
	 * @param string               $error_code Stable internal error code.
	 * @param string               $message Human-readable message.
	 * @param int                  $status_code HTTP status.
	 * @param array<string, mixed> $data Optional safe payload.
	 * @return array<string, mixed>
	 */
	public static function error( $error_code, $message, $status_code = 400, array $data = [] ) {
		return [
			'success'     => false,
			'status_code' => (int) $status_code,
			'data'        => $data,
			'error_code'  => sanitize_key( (string) $error_code ),
			'message'     => (string) $message,
		];
	}

	/**
	 * Normalize a WP_Error into the target response shape.
	 *
	 * @param WP_Error  $error WordPress error instance.
	 * @param int|null  $status_code Optional HTTP status override.
	 * @return array<string, mixed>
	 */
	public static function from_wp_error( WP_Error $error, $status_code = null ) {
		$normalized_error = CBINT_Cloudbeds_Error::from_wp_error( $error, $status_code );

		return self::error(
			$normalized_error['error_code'],
			$normalized_error['message'],
			null === $normalized_error['status_code'] ? 500 : $normalized_error['status_code'],
			[
				'details' => $normalized_error['details'],
			]
		);
	}

	/**
	 * Determine whether a normalized response represents success.
	 *
	 * @param array<string, mixed> $response Normalized response.
	 * @return bool
	 */
	public static function is_success( array $response ) {
		return ! empty( $response['success'] );
	}

	/**
	 * Convert a normalized error response into a WP_Error for legacy wrappers.
	 *
	 * @param array<string, mixed> $response Normalized response.
	 * @return WP_Error
	 */
	public static function to_wp_error( array $response ) {
		$error_code = isset( $response['error_code'] ) ? (string) $response['error_code'] : 'cbint_cloudbeds_request_failed';
		$message    = isset( $response['message'] ) ? (string) $response['message'] : 'Cloudbeds request failed.';
		$data       = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : [];

		if ( isset( $response['status_code'] ) ) {
			$data['status_code'] = (int) $response['status_code'];
		}

		return new WP_Error( $error_code, $message, $data );
	}
}
