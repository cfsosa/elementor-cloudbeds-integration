<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Temporary adapter that translates legacy credential storage into client arguments.
 */
class CBINT_Legacy_Cloudbeds_Auth_Adapter {

	/**
	 * Build request arguments for legacy read endpoints through the auth factory.
	 *
	 * @param array<string, mixed> $source Legacy booking source array.
	 * @param array<string, mixed> $args Optional factory arguments.
	 * @return array<string, mixed>
	 */
	public static function for_booking_source_api_key( array $source, array $args = [] ) {
		$api_key  = isset( $source['api_key'] ) ? sanitize_text_field( (string) $source['api_key'] ) : '';
		$strategy = 0 === strpos( $api_key, 'cbat_' ) ? 'partner_api_key' : 'legacy_x_api_key';

		return [
			'auth_provider' => cbint_get_booking_auth_provider(
				$source,
				array_merge(
					$args,
					[
						'strategy' => $strategy,
					]
				)
			),
		];
	}

	/**
	 * Build request arguments for legacy reservation flows through the auth factory.
	 *
	 * @param int                  $post_id Booking post ID.
	 * @param array<string, mixed> $args Optional factory arguments.
	 * @return array<string, mixed>
	 */
	public static function for_booking_post_oauth( $post_id, array $args = [] ) {
		if ( function_exists( 'cbint_get_booking_source' ) ) {
			$source = cbint_get_booking_source( $post_id );

			if ( ! empty( $source['connection_id'] ) ) {
				return [
					'auth_provider' => cbint_get_post_auth_provider( $post_id, $args ),
				];
			}
		}

		return [
			'auth_provider' => cbint_get_post_auth_provider(
				$post_id,
				array_merge(
					$args,
					[
						'strategy' => 'oauth',
					]
				)
			),
		];
	}
}
