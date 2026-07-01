<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cloudbeds rate-domain service.
 */
class CBINT_Rate_Service extends CBINT_Cloudbeds_Service {

	/**
	 * Fetch raw rate-plan payload for compatibility wrappers.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @param mixed                $room_id Room identifier.
	 * @param mixed                $rate_id Rate identifier.
	 * @param mixed                $adults Adult count.
	 * @param mixed                $children Children count.
	 * @param array<string, mixed> $date_range Requested date range.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_rate_plans_payload( array $source, $room_id, $rate_id, $adults, $children, array $date_range ) {
		$property_id = $this->get_property_id( $source );
		$date_range  = $this->normalize_date_range( $date_range );
		$room_id     = sanitize_text_field( (string) $room_id );
		$rate_id     = sanitize_text_field( (string) $rate_id );

		if ( is_wp_error( $property_id ) ) {
			return $property_id;
		}

		if ( is_wp_error( $date_range ) ) {
			return $date_range;
		}

		if ( '' === $room_id || '' === $rate_id ) {
			return new WP_Error( 'cbint_missing_room_pricing_data', 'Property, room, and rate identifiers are required.' );
		}

		return $this->get_endpoint(
			'getRatePlans',
			$source,
			[
				'roomTypeID'  => $room_id,
				'rateIDs'     => $rate_id,
				'startDate'   => $date_range['checkin'],
				'endDate'     => $date_range['checkout'],
				'adults'      => sanitize_text_field( (string) $adults ),
				'children'    => sanitize_text_field( (string) $children ),
				'propertyIDs' => $property_id,
			]
		);
	}

	/**
	 * Fetch and normalize rate-plan pricing for a booking source.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @param mixed                $room_id Room identifier.
	 * @param mixed                $rate_id Rate identifier.
	 * @param mixed                $adults Adult count.
	 * @param mixed                $children Children count.
	 * @param array<string, mixed> $date_range Requested date range.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_rate_plans( array $source, $room_id, $rate_id, $adults, $children, array $date_range ) {
		$date_range = $this->normalize_date_range( $date_range );
		$payload    = $this->get_rate_plans_payload( $source, $room_id, $rate_id, $adults, $children, $date_range );

		if ( is_wp_error( $payload ) ) {
			return $payload;
		}

		return cbint_prepare_booking_availability_response( $payload, $date_range );
	}
}
