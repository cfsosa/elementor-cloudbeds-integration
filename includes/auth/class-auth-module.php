<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point for future authentication providers.
 */
class CBINT_Auth_Module {

	/**
	 * Register auth-layer services.
	 *
	 * @return void
	 */
	public static function register() {
		// Authentication services are resolved lazily through helper accessors below.
	}
}

if ( ! function_exists( 'cbint_get_auth_provider_factory' ) ) {
	/**
	 * Return the shared authentication provider factory.
	 *
	 * @return CBINT_Auth_Provider_Factory
	 */
	function cbint_get_auth_provider_factory() {
		static $factory = null;

		if ( null === $factory ) {
			$factory = new CBINT_Auth_Provider_Factory();
		}

		return $factory;
	}
}

if ( ! function_exists( 'cbint_get_booking_auth_provider' ) ) {
	/**
	 * Build an authentication provider from a legacy booking source.
	 *
	 * @param array<string, mixed> $source Legacy booking source.
	 * @param array<string, mixed> $args Optional factory arguments.
	 * @return CBINT_Authentication_Provider
	 */
	function cbint_get_booking_auth_provider( array $source, array $args = [] ) {
		$connection_id = isset( $source['connection_id'] ) ? (int) $source['connection_id'] : 0;

		if ( $connection_id > 0 && function_exists( 'cbint_get_connection_service' ) ) {
			$connection = cbint_get_connection_service()->get_connection( $connection_id, 'raw' );

			if ( ! empty( $connection['id'] ) ) {
				return cbint_get_auth_provider_factory()->create_from_connection( $connection, $args );
			}
		}

		return cbint_get_auth_provider_factory()->create_from_booking_source( $source, $args );
	}
}

if ( ! function_exists( 'cbint_get_post_auth_provider' ) ) {
	/**
	 * Build an authentication provider from legacy booking post meta.
	 *
	 * @param int                  $post_id Booking post ID.
	 * @param array<string, mixed> $args Optional factory arguments.
	 * @return CBINT_Authentication_Provider
	 */
	function cbint_get_post_auth_provider( $post_id, array $args = [] ) {
		return cbint_get_auth_provider_factory()->create_for_post( $post_id, $args );
	}
}
