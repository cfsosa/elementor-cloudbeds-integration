<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cloudbeds availability-domain service.
 */
class CBINT_Availability_Service extends CBINT_Cloudbeds_Service {

	/**
	 * Fetch raw available-room-types payload for compatibility wrappers.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @param array<string, mixed> $date_range Requested date range.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_available_room_types_payload( array $source, array $date_range ) {
		$property_id = $this->get_property_id( $source );
		$date_range  = $this->normalize_date_range( $date_range );

		if ( is_wp_error( $property_id ) ) {
			return $property_id;
		}

		if ( is_wp_error( $date_range ) ) {
			return $date_range;
		}

		return $this->get_endpoint(
			'getAvailableRoomTypes',
			$source,
			[
				'propertyIDs' => $property_id,
				'startDate'   => $date_range['checkin'],
				'endDate'     => $date_range['checkout'],
			]
		);
	}

	/**
	 * Fetch and normalize available room types for a booking source.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @param array<string, mixed> $date_range Requested date range.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_available_room_types( array $source, array $date_range ) {
		$date_range = $this->normalize_date_range( $date_range );
		$payload    = $this->get_available_room_types_payload( $source, $date_range );

		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		return cbint_prepare_booking_availability_response( $payload, $date_range );
	}
}
