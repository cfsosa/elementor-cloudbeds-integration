<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cloudbeds property-domain service.
 */
class CBINT_Property_Service extends CBINT_Cloudbeds_Service {

	/**
	 * Fetch hotel details for a booking source.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_hotel_details( array $source ) {
		$property_id = $this->get_property_id( $source );

		if ( is_wp_error( $property_id ) ) {
			return $property_id;
		}

		return $this->get_endpoint(
			'getHotelDetails',
			$source,
			[
				'propertyID' => $property_id,
			]
		);
	}
}
