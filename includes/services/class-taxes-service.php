<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cloudbeds taxes-domain service.
 */
class CBINT_Taxes_Service extends CBINT_Cloudbeds_Service {

	/**
	 * Fetch raw taxes-and-fees payload for compatibility wrappers.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_taxes_and_fees_payload( array $source ) {
		$property_id = $this->get_property_id( $source );

		if ( is_wp_error( $property_id ) ) {
			return $property_id;
		}

		return $this->get_endpoint(
			'getTaxesAndFees',
			$source,
			[
				'propertyID' => $property_id,
			]
		);
	}

	/**
	 * Fetch and normalize taxes and fees for a booking source.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_taxes_and_fees( array $source ) {
		$payload = $this->get_taxes_and_fees_payload( $source );

		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		return cbint_prepare_booking_fee_collection(
			isset( $payload['data'] ) && is_array( $payload['data'] ) ? $payload['data'] : []
		);
	}
}
