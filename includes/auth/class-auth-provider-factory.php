<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resolves legacy-compatible authentication providers until connection entities exist.
 */
class CBINT_Auth_Provider_Factory {

	/**
	 * Build a provider from a legacy booking source array.
	 *
	 * @param array<string, mixed> $source Legacy booking source.
	 * @param array<string, mixed> $args Optional factory arguments.
	 * @return CBINT_Authentication_Provider
	 */
	public function create_from_booking_source( array $source, array $args = [] ) {
		$strategy = $this->determine_strategy( $source, $args );
		$post_id  = isset( $args['post_id'] ) ? (int) $args['post_id'] : (int) ( $source['post_id'] ?? 0 );

		switch ( $strategy ) {
			case 'partner_api_key':
				return new CBINT_Partner_API_Key_Provider(
					[
						'api_key' => $source['api_key'] ?? '',
					]
				);

			case 'oauth':
				return new CBINT_OAuth_Provider(
					[
						'post_id' => $post_id,
						'source'  => $source,
					]
				);

			case 'legacy_x_api_key':
			default:
				return new CBINT_Legacy_X_API_Key_Provider(
					[
						'api_key' => $source['api_key'] ?? '',
					]
				);
		}
	}

	/**
	 * Build a provider from legacy booking post meta.
	 *
	 * @param int                  $post_id Booking post ID.
	 * @param array<string, mixed> $args Optional factory arguments.
	 * @return CBINT_Authentication_Provider
	 */
	public function create_for_post( $post_id, array $args = [] ) {
		$post_id = (int) $post_id;

		if ( function_exists( 'cbint_get_booking_source' ) && function_exists( 'cbint_get_connection_service' ) ) {
			$booking_source = cbint_get_booking_source( $post_id );
			$connection_id  = isset( $booking_source['connection_id'] ) ? (int) $booking_source['connection_id'] : 0;

			if ( $connection_id > 0 ) {
				$connection = cbint_get_connection_service()->get_connection( $connection_id, 'raw' );

				if ( ! empty( $connection['id'] ) ) {
					return $this->create_from_connection( $connection, $args );
				}
			}
		}

		$source  = $this->build_legacy_booking_source( $post_id );

		$args['post_id'] = $post_id;

		return $this->create_from_booking_source( $source, $args );
	}

	/**
	 * Build a provider from a normalized connection record.
	 *
	 * @param array<string, mixed> $connection Connection data.
	 * @param array<string, mixed> $args Optional factory arguments.
	 * @return CBINT_Authentication_Provider
	 */
	public function create_from_connection( array $connection, array $args = [] ) {
		$strategy      = $this->determine_strategy( $connection, $args );
		$connection_id = isset( $connection['id'] ) ? (int) $connection['id'] : 0;

		switch ( $strategy ) {
			case 'partner_api_key':
				return new CBINT_Partner_API_Key_Provider(
					[
						'api_key' => $connection['partner_api_key'] ?? '',
					]
				);

			case 'oauth':
				return new CBINT_OAuth_Provider(
					[
						'source'           => [
							'client_id'     => CBINT_Cloudbeds_Config::get_client_id(),
							'client_secret' => CBINT_Cloudbeds_Config::get_client_secret(),
							'refresh_token' => $connection['oauth_refresh_token'] ?? '',
							'access_token'  => $connection['oauth_access_token'] ?? '',
							'token_expires' => $connection['oauth_token_expires'] ?? 0,
						],
						'redirect_uri'     => CBINT_Cloudbeds_Config::get_callback_url(),
						'persist_callback' => static function ( array $token_data ) use ( $connection_id ) {
							if ( $connection_id <= 0 ) {
								return;
							}

							cbint_get_connection_service()->save_connection(
								$connection_id,
								[
									'oauth_access_token'  => $token_data['access_token'] ?? '',
									'oauth_refresh_token' => $token_data['refresh_token'] ?? '',
									'oauth_token_expires' => $token_data['token_expires'] ?? '',
								]
							);
						},
					]
				);

			case 'legacy_x_api_key':
			default:
				return new CBINT_Legacy_X_API_Key_Provider(
					[
						'api_key' => $connection['legacy_x_api_key'] ?? '',
					]
				);
		}
	}

	/**
	 * Infer or honor the requested auth strategy.
	 *
	 * @param array<string, mixed> $source Legacy booking source.
	 * @param array<string, mixed> $args Optional factory arguments.
	 * @return string
	 */
	protected function determine_strategy( array $source, array $args = [] ) {
		$explicit = isset( $args['strategy'] ) ? sanitize_key( (string) $args['strategy'] ) : '';

		if ( in_array( $explicit, [ 'partner_api_key', 'oauth', 'legacy_x_api_key' ], true ) ) {
			return $explicit;
		}

		$api_key       = sanitize_text_field( (string) ( $source['api_key'] ?? '' ) );
		$refresh_token = sanitize_text_field( (string) ( $source['refresh_token'] ?? '' ) );

		if ( '' !== $api_key && 0 === strpos( $api_key, 'cbat_' ) ) {
			return 'partner_api_key';
		}

		if ( '' !== $refresh_token ) {
			return 'oauth';
		}

		if ( '' !== $api_key ) {
			return 'legacy_x_api_key';
		}

		return 'oauth';
	}

	/**
	 * Build a legacy booking source directly from booking meta.
	 *
	 * @param int $post_id Booking post ID.
	 * @return array<string, mixed>
	 */
	protected function build_legacy_booking_source( $post_id ) {
		$post_id = (int) $post_id;

		if ( $post_id <= 0 || ! function_exists( 'carbon_get_post_meta' ) ) {
			return [
				'post_id' => $post_id,
			];
		}

		return [
			'post_id'       => $post_id,
			'client_id'     => (string) carbon_get_post_meta( $post_id, 'client_id' ),
			'client_secret' => (string) carbon_get_post_meta( $post_id, 'client_secret' ),
			'api_key'       => (string) carbon_get_post_meta( $post_id, 'cbint_x_api_key' ),
			'refresh_token' => (string) carbon_get_post_meta( $post_id, 'refresh_token' ),
			'access_token'  => (string) carbon_get_post_meta( $post_id, 'access_token' ),
			'token_expires' => (string) carbon_get_post_meta( $post_id, 'token_expires' ),
		];
	}
}
