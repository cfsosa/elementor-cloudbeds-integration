<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cloudbeds reservation-domain service.
 */
class CBINT_Reservation_Service extends CBINT_Cloudbeds_Service {

	/**
	 * Submit a reservation for a booking post.
	 *
	 * @param int                  $post_id Booking post ID.
	 * @param array<string, mixed> $booking Reservation payload.
	 * @return array<string, mixed>|WP_Error
	 */
	public function post_reservation( $post_id, array $booking ) {
		$post_id = (int) $post_id;

		if ( $post_id <= 0 ) {
			return new WP_Error( 'cbint_invalid_booking_post', 'A valid booking post is required to submit a reservation.' );
		}

		if ( empty( $booking ) ) {
			return new WP_Error( 'cbint_missing_reservation_payload', 'A reservation payload is required.' );
		}

		$source = cbint_get_booking_source( $post_id );

		if ( empty( $source['post_id'] ) ) {
			return new WP_Error( 'cbint_invalid_booking_source', 'Cloudbeds reservation source could not be resolved for this booking.' );
		}

		return $this->post_endpoint(
			'postReservation',
			$source,
			$booking,
			[
				'form_encoded' => true,
			]
		);
	}
}
