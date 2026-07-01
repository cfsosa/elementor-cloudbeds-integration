<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared utilities for Cloudbeds domain services.
 */
abstract class CBINT_Cloudbeds_Service {

	/**
	 * Shared Cloudbeds client.
	 *
	 * @var CBINT_Cloudbeds_Client
	 */
	protected $client;

	/**
	 * Constructor.
	 *
	 * @param CBINT_Cloudbeds_Client|null $client Shared Cloudbeds client.
	 */
	public function __construct( ?CBINT_Cloudbeds_Client $client = null ) {
		$this->client = $client ?: cbint_get_cloudbeds_client();
	}

	/**
	 * Normalize a booking source input.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @return array<string, mixed>
	 */
	protected function normalize_source( array $source ) {
		if ( function_exists( 'cbint_normalize_booking_source' ) ) {
			return cbint_normalize_booking_source( $source );
		}

		return $source;
	}

	/**
	 * Resolve the authentication provider for a booking source.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @param array<string, mixed> $args Optional provider arguments.
	 * @return CBINT_Authentication_Provider|WP_Error
	 */
	protected function get_auth_provider( array $source, array $args = [] ) {
		$source   = $this->normalize_source( $source );
		$provider = cbint_get_booking_auth_provider( $source, $args );

		if ( ! $provider instanceof CBINT_Authentication_Provider ) {
			return new WP_Error( 'cbint_invalid_auth_provider', 'Cloudbeds authentication could not be resolved for this booking source.' );
		}

		if ( ! $provider->is_connected() ) {
			$error = $provider->get_last_error();

			if ( $error instanceof WP_Error ) {
				return $error;
			}

			return new WP_Error( 'cbint_auth_unavailable', 'Cloudbeds authentication is not available for this booking source.' );
		}

		return $provider;
	}

	/**
	 * Execute a GET request through the shared client.
	 *
	 * @param string               $endpoint Cloudbeds endpoint.
	 * @param array<string, mixed> $source Booking source data.
	 * @param array<string, mixed> $query Query parameters.
	 * @param array<string, mixed> $provider_args Optional provider arguments.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function get_endpoint( $endpoint, array $source, array $query = [], array $provider_args = [] ) {
		$provider = $this->get_auth_provider( $source, $provider_args );

		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		$response = $this->client->get(
			$endpoint,
			[
				'auth_provider' => $provider,
				'query'         => $query,
			]
		);

		return $this->normalize_endpoint_response( $response );
	}

	/**
	 * Execute a POST request through the shared client.
	 *
	 * @param string               $endpoint Cloudbeds endpoint.
	 * @param array<string, mixed> $source Booking source data.
	 * @param array<string, mixed> $body Body parameters.
	 * @param array<string, mixed> $args Optional request arguments.
	 * @param array<string, mixed> $provider_args Optional provider arguments.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function post_endpoint( $endpoint, array $source, array $body = [], array $args = [], array $provider_args = [] ) {
		$provider = $this->get_auth_provider( $source, $provider_args );

		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		$response = $this->client->post(
			$endpoint,
			array_merge(
				$args,
				[
					'auth_provider' => $provider,
					'body'          => $body,
				]
			)
		);

		return $this->normalize_endpoint_response( $response );
	}

	/**
	 * Convert a normalized client response into a service result.
	 *
	 * @param array<string, mixed> $response Shared client response.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function normalize_endpoint_response( array $response ) {
		if ( ! CBINT_Cloudbeds_Response::is_success( $response ) ) {
			return CBINT_Cloudbeds_Response::to_wp_error( $response );
		}

		return isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : [];
	}

	/**
	 * Return a normalized property ID or an error.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @return string|WP_Error
	 */
	protected function get_property_id( array $source ) {
		$property_id = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );

		if ( '' === $property_id ) {
			return new WP_Error( 'cbint_missing_property_id', 'Property ID is required.' );
		}

		return $property_id;
	}

	/**
	 * Normalize and validate a booking date range.
	 *
	 * @param array<string, mixed> $date_range Submitted date range.
	 * @return array<string, string>|WP_Error
	 */
	protected function normalize_date_range( array $date_range ) {
		$range = cbint_normalize_booking_date_range(
			isset( $date_range['checkin'] ) ? $date_range['checkin'] : '',
			isset( $date_range['checkout'] ) ? $date_range['checkout'] : ''
		);

		if ( empty( $range['checkin'] ) || empty( $range['checkout'] ) ) {
			return new WP_Error( 'cbint_invalid_date_range', 'A valid check-in and check-out date range is required.' );
		}

		return $range;
	}
}
