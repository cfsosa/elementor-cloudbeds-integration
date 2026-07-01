<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Server-side controller for frontend booking operations.
 */
class CBINT_Booking_Frontend_Controller {

	/**
	 * Fetch property taxes and fees for a booking source.
	 *
	 * @return void
	 */
	public function handle_tax_and_fee() {
		$source = $this->resolve_single_booking_source( wp_unslash( $_REQUEST ), true );

		if ( is_wp_error( $source ) ) {
			$this->send_error( $source, 400 );
		}

		$data = cbint_fetch_booking_taxes_and_fees( $source );

		if ( is_wp_error( $data ) ) {
			$this->send_error( $data, 400 );
		}

		wp_send_json( $data );
	}

	/**
	 * Fetch availability for a single booking source.
	 *
	 * @return void
	 */
	public function handle_available_room_types() {
		$request    = wp_unslash( $_REQUEST );
		$source     = $this->resolve_single_booking_source( $request, true );
		$date_range = $this->resolve_date_range( $request );

		if ( is_wp_error( $source ) ) {
			$this->send_error( $source, 400 );
		}

		$data = cbint_fetch_booking_available_room_types( $source, $date_range );

		if ( is_wp_error( $data ) ) {
			$this->send_error( $data, 400 );
		}

		wp_send_json( $data );
	}

	/**
	 * Fetch availability across multiple booking sources.
	 *
	 * @return void
	 */
	public function handle_available_room_types_directory() {
		$request    = wp_unslash( $_REQUEST );
		$date_range = $this->resolve_date_range( $request );
		$source_ids = cbint_get_booking_source_ids_from_request( $request );

		if ( empty( $source_ids ) ) {
			$this->send_error(
				new WP_Error( 'cbint_missing_booking_sources', 'At least one booking source is required.' ),
				400
			);
		}

		$data = cbint_fetch_multi_source_available_room_types( $source_ids, $date_range );

		if ( is_wp_error( $data ) ) {
			$this->send_error( $data, 400 );
		}

		wp_send_json( $data );
	}

	/**
	 * Fetch property information for a booking source.
	 *
	 * @return void
	 */
	public function handle_hotel_details() {
		$source = $this->resolve_single_booking_source( wp_unslash( $_REQUEST ), true );

		if ( is_wp_error( $source ) ) {
			$this->send_error( $source, 400 );
		}

		$data = cbint_fetch_booking_hotel_details( $source );

		if ( is_wp_error( $data ) ) {
			$this->send_error( $data, 400 );
		}

		wp_send_json( $data );
	}

	/**
	 * Fetch room pricing for a booking source.
	 *
	 * @return void
	 */
	public function handle_room_pricing() {
		$request    = wp_unslash( $_REQUEST );
		$source     = $this->resolve_single_booking_source( $request, true );
		$date_range = $this->resolve_date_range( $request );
		$room_id    = sanitize_text_field( (string) ( $request['room'] ?? '' ) );
		$rate_id    = sanitize_text_field( (string) ( $request['rate'] ?? '' ) );
		$adults     = max( 1, (int) ( $request['adults'] ?? 1 ) );
		$children   = max( 0, (int) ( $request['children'] ?? 0 ) );

		if ( is_wp_error( $source ) ) {
			$this->send_error( $source, 400 );
		}

		if ( '' === $room_id || '' === $rate_id ) {
			$this->send_error(
				new WP_Error( 'cbint_missing_room_pricing_data', 'A room type and rate are required.' ),
				400
			);
		}

		$data = cbint_fetch_booking_room_pricing(
			$source,
			$room_id,
			$rate_id,
			$adults,
			$children,
			$date_range
		);

		if ( is_wp_error( $data ) ) {
			$this->send_error( $data, 400 );
		}

		wp_send_json( $data );
	}

	/**
	 * Prepare the payment checkout for a booking request.
	 *
	 * @return void
	 */
	public function handle_prepare_bold_checkout() {
		$response = cbint_prepare_single_booking_checkout( wp_unslash( $_POST ) );

		if ( is_wp_error( $response ) ) {
			$this->send_error( $response, 400, true );
		}

		wp_send_json_success( $response );
	}

	/**
	 * Resolve a booking source from a frontend request.
	 *
	 * @param array<string, mixed> $request Frontend request data.
	 * @param bool                 $require_property Whether a property mapping is required.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function resolve_single_booking_source( array $request, $require_property = false ) {
		$source = cbint_get_booking_source_from_request( $request );

		if ( empty( $source['post_id'] ) ) {
			return new WP_Error( 'cbint_invalid_booking_source', 'A valid booking source is required.' );
		}

		if ( $require_property && empty( $source['property_id'] ) ) {
			return new WP_Error( 'cbint_missing_property', 'This booking source does not have a Cloudbeds property assigned.' );
		}

		return $source;
	}

	/**
	 * Normalize the date range for a frontend request.
	 *
	 * @param array<string, mixed> $request Frontend request data.
	 * @return array<string, string>
	 */
	protected function resolve_date_range( array $request ) {
		return cbint_normalize_booking_date_range(
			isset( $request['checkin'] ) ? (string) $request['checkin'] : '',
			isset( $request['checkout'] ) ? (string) $request['checkout'] : ''
		);
	}

	/**
	 * Send a standardized AJAX error response.
	 *
	 * @param WP_Error $error Error object.
	 * @param int      $status HTTP status.
	 * @param bool     $wrap_for_ajax_success Whether to use wp_send_json_error.
	 * @return void
	 */
	protected function send_error( WP_Error $error, $status = 400, $wrap_for_ajax_success = false ) {
		$payload = [
			'code'    => $error->get_error_code(),
			'message' => $error->get_error_message(),
			'error'   => $error->get_error_message(),
		];

		if ( $wrap_for_ajax_success ) {
			wp_send_json_error( $payload, (int) $status );
		}

		wp_send_json( $payload, (int) $status );
	}
}
