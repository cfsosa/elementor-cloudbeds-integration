<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_normalize_booking_date_range( $checkin = '', $checkout = '' ) {
	$today    = new DateTime( 'today' );
	$pattern  = '/^\d{4}-\d{2}-\d{2}$/';
	$checkin  = is_string( $checkin ) ? $checkin : '';
	$checkout = is_string( $checkout ) ? $checkout : '';

	if ( preg_match( $pattern, $checkin ) ) {
		$checkin_date = DateTime::createFromFormat( 'Y-m-d', $checkin );
	}

	if ( empty( $checkin ) || empty( $checkin_date ) ) {
		$checkin_date = $today;
	}

	if ( preg_match( $pattern, $checkout ) ) {
		$checkout_date = DateTime::createFromFormat( 'Y-m-d', $checkout );
	}

	if ( empty( $checkout ) || empty( $checkout_date ) ) {
		$checkout_date = ( clone $checkin_date )->modify( '+1 day' );
	}

	return [
		'checkin'  => $checkin_date->format( 'Y-m-d' ),
		'checkout' => $checkout_date->format( 'Y-m-d' ),
	];
}

function cbint_execute_booking_api_request( $url, array $headers = [], $method = 'GET', $body = null ) {
	$curl = curl_init();

	curl_setopt_array(
		$curl,
		[
			CURLOPT_URL            => $url,
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING       => '',
			CURLOPT_MAXREDIRS      => 10,
			CURLOPT_TIMEOUT        => 30,
			CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST  => $method,
			CURLOPT_HTTPHEADER     => $headers,
		]
	);

	if ( $body !== null ) {
		curl_setopt( $curl, CURLOPT_POSTFIELDS, $body );
	}

	$response = curl_exec( $curl );
	$error    = curl_error( $curl );

	curl_close( $curl );

	if ( $error ) {
		return new WP_Error( 'cbint_booking_api_error', $error );
	}

	$data = json_decode( (string) $response, true );

	if ( ! is_array( $data ) ) {
		return new WP_Error( 'cbint_booking_api_invalid_json', 'Cloudbeds returned an invalid response.' );
	}

	return $data;
}

function cbint_get_booking_api_headers( array $source ) {
	$headers = [
		'accept: application/json',
	];

	if ( ! empty( $source['api_key'] ) ) {
		$headers[] = 'x-api-key: ' . $source['api_key'];
	}

	return $headers;
}

function cbint_fetch_booking_taxes_and_fees( array $source ) {
	$property_id = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );

	if ( $property_id === '' ) {
		return new WP_Error( 'cbint_missing_property_id', 'Property ID is required.' );
	}

	$data = cbint_execute_booking_api_request(
		'https://api.cloudbeds.com/api/v1.3/getTaxesAndFees?propertyID=' . rawurlencode( $property_id ),
		cbint_get_booking_api_headers( $source )
	);

	if ( is_wp_error( $data ) ) {
		return $data;
	}

	return cbint_prepare_booking_fee_collection(
		isset( $data['data'] ) && is_array( $data['data'] ) ? $data['data'] : []
	);
}

function cbint_fetch_booking_available_room_types( array $source, array $date_range ) {
	$property_id = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );

	if ( $property_id === '' ) {
		return new WP_Error( 'cbint_missing_property_id', 'Property ID is required.' );
	}

	$url = 'https://api.cloudbeds.com/api/v1.3/getAvailableRoomTypes?' . http_build_query(
		[
			'propertyIDs' => $property_id,
			'startDate'   => $date_range['checkin'],
			'endDate'     => $date_range['checkout'],
		]
	);

	$data = cbint_execute_booking_api_request( $url, cbint_get_booking_api_headers( $source ) );

	if ( is_wp_error( $data ) ) {
		return $data;
	}

	return cbint_prepare_booking_availability_response( $data, $date_range );
}

function cbint_fetch_booking_hotel_details( array $source ) {
	$property_id = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );

	if ( $property_id === '' ) {
		return new WP_Error( 'cbint_missing_property_id', 'Property ID is required.' );
	}

	$url = 'https://api.cloudbeds.com/api/v1.3/getHotelDetails?propertyID=' . rawurlencode( $property_id );

	return cbint_execute_booking_api_request( $url, cbint_get_booking_api_headers( $source ) );
}

function cbint_fetch_booking_room_pricing( array $source, $room_id, $rate_id, $adults, $children, array $date_range ) {
	$property_id = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );
	$room_id     = sanitize_text_field( (string) $room_id );
	$rate_id     = sanitize_text_field( (string) $rate_id );

	if ( $property_id === '' || $room_id === '' || $rate_id === '' ) {
		return new WP_Error( 'cbint_missing_room_pricing_data', 'Property, room, and rate identifiers are required.' );
	}

	$url = 'https://api.cloudbeds.com/api/v1.3/getRatePlans?' . http_build_query(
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

	$data = cbint_execute_booking_api_request( $url, cbint_get_booking_api_headers( $source ) );

	if ( is_wp_error( $data ) ) {
		return $data;
	}

	return cbint_prepare_booking_availability_response( $data, $date_range );
}

function cbint_prepare_booking_source_summary( array $source ) {
	return [
		'post_id'           => (int) ( $source['post_id'] ?? 0 ),
		'post_title'        => sanitize_text_field( (string) ( $source['post_title'] ?? '' ) ),
		'post_slug'         => sanitize_title( (string) ( $source['post_slug'] ?? '' ) ),
		'post_permalink'    => esc_url_raw( (string) ( $source['post_permalink'] ?? '' ) ),
		'post_status'       => sanitize_key( (string) ( $source['post_status'] ?? '' ) ),
		'directory_display_label' => sanitize_text_field( (string) ( $source['directory_display_label'] ?? $source['post_title'] ?? '' ) ),
		'directory_group_label'   => sanitize_text_field( (string) ( $source['directory_group_label'] ?? '' ) ),
		'directory_sort_order'    => (int) ( $source['directory_sort_order'] ?? 0 ),
		'property_id'       => sanitize_text_field( (string) ( $source['property_id'] ?? '' ) ),
		'redirect_type'     => sanitize_key( (string) ( $source['redirect_type'] ?? '' ) ),
		'redirect_page_id'  => (int) ( $source['redirect_page_id'] ?? 0 ),
		'redirect_url'      => esc_url_raw( (string) ( $source['redirect_url'] ?? '' ) ),
		'resolved_redirect' => esc_url_raw( (string) ( $source['resolved_redirect'] ?? '' ) ),
	];
}

function cbint_prepare_booking_availability_property_summary( array $property, array $date_range = [] ) {
	$property_currency = $property['propertyCurrency'] ?? '';

	if ( is_array( $property_currency ) ) {
		$property_currency = wp_parse_args(
			$property_currency,
			[
				'code'   => '',
				'symbol' => '',
				'name'   => '',
			]
		);
	}

	return [
		'property_id'       => sanitize_text_field( (string) ( $property['propertyID'] ?? '' ) ),
		'property_name'     => sanitize_text_field( (string) ( $property['propertyName'] ?? '' ) ),
		'property_currency' => $property_currency,
		'checkin'           => sanitize_text_field( (string) ( $date_range['checkin'] ?? '' ) ),
		'checkout'          => sanitize_text_field( (string) ( $date_range['checkout'] ?? '' ) ),
	];
}

function cbint_prepare_multi_source_booking_availability_item( array $source, array $property, array $room, array $date_range = [] ) {
	return [
		'source'   => cbint_prepare_booking_source_summary( $source ),
		'property' => cbint_prepare_booking_availability_property_summary( $property, $date_range ),
		'room'     => cbint_prepare_booking_room_data( $room ),
	];
}

function cbint_prepare_multi_source_booking_availability_groups( array $source, array $response, array $date_range = [] ) {
	$groups = [];
	$items  = [];
	$data   = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : [];

	foreach ( $data as $property ) {
		if ( ! is_array( $property ) ) {
			continue;
		}

		$rooms = cbint_prepare_booking_room_collection(
			isset( $property['propertyRooms'] ) && is_array( $property['propertyRooms'] ) ? $property['propertyRooms'] : []
		);

		$property['propertyRooms'] = $rooms;

		$group = [
			'source'   => cbint_prepare_booking_source_summary( $source ),
			'property' => cbint_prepare_booking_availability_property_summary( $property, $date_range ),
			'rooms'    => $rooms,
		];

		$groups[] = $group;

		foreach ( $rooms as $room ) {
			$items[] = cbint_prepare_multi_source_booking_availability_item( $source, $property, $room, $date_range );
		}
	}

	return [
		'groups' => $groups,
		'items'  => $items,
	];
}

function cbint_fetch_multi_source_available_room_types( array $source_ids, array $date_range ) {
	$source_ids = cbint_normalize_booking_source_ids( $source_ids );

	if ( empty( $source_ids ) ) {
		return new WP_Error( 'cbint_missing_booking_sources', 'At least one booking source is required.' );
	}

	$sources = cbint_get_booking_sources_by_ids( $source_ids );

	if ( empty( $sources ) ) {
		return new WP_Error( 'cbint_booking_sources_not_found', 'No valid booking sources were found.' );
	}

	$response = [
		'checkin'              => sanitize_text_field( (string) ( $date_range['checkin'] ?? '' ) ),
		'checkout'             => sanitize_text_field( (string) ( $date_range['checkout'] ?? '' ) ),
		'requested_source_ids' => $source_ids,
		'sources'              => [],
		'source_results'       => [],
		'groups'               => [],
		'items'                => [],
		'errors'               => [],
		'meta'                 => [
			'requested_source_count' => count( $source_ids ),
			'resolved_source_count'  => count( $sources ),
			'group_count'            => 0,
			'item_count'             => 0,
			'has_results'            => false,
			'has_errors'             => false,
		],
	];

	foreach ( $sources as $source ) {
		$source_summary = cbint_prepare_booking_source_summary( $source );
		$availability   = cbint_fetch_booking_available_room_types( $source, $date_range );
		$source_result  = [
			'source' => $source_summary,
			'groups' => [],
			'items'  => [],
		];

		$response['sources'][] = $source_summary;

		if ( is_wp_error( $availability ) ) {
			$error = [
				'source'  => $source_summary,
				'code'    => $availability->get_error_code(),
				'message' => $availability->get_error_message(),
			];

			$source_result['error']   = $error;
			$response['errors'][]     = $error;
			$response['source_results'][] = $source_result;
			continue;
		}

		$normalized               = cbint_prepare_multi_source_booking_availability_groups( $source, $availability, $date_range );
		$source_result['groups'] = $normalized['groups'];
		$source_result['items']  = $normalized['items'];

		$response['groups']         = array_merge( $response['groups'], $normalized['groups'] );
		$response['items']          = array_merge( $response['items'], $normalized['items'] );
		$response['source_results'][] = $source_result;
	}

	$response['meta']['group_count'] = count( $response['groups'] );
	$response['meta']['item_count']  = count( $response['items'] );
	$response['meta']['has_results'] = ! empty( $response['items'] ) || ! empty( $response['groups'] );
	$response['meta']['has_errors']  = ! empty( $response['errors'] );

	return $response;
}

function cbint_ajax_tax_and_fee() {
	$source = cbint_get_booking_source_from_request( wp_unslash( $_GET ) );
	$data   = cbint_fetch_booking_taxes_and_fees( $source );

	if ( is_wp_error( $data ) ) {
		echo 'cURL Error #:' . esc_html( $data->get_error_message() );
		return;
	}

	wp_send_json( $data );
}

function cbint_ajax_get_available_room_types() {
	$request    = wp_unslash( $_GET );
	$source     = cbint_get_booking_source_from_request( $request );
	$date_range = cbint_normalize_booking_date_range(
		isset( $request['checkin'] ) ? $request['checkin'] : '',
		isset( $request['checkout'] ) ? $request['checkout'] : ''
	);
	$data       = cbint_fetch_booking_available_room_types( $source, $date_range );

	if ( is_wp_error( $data ) ) {
		wp_send_json_error( [ 'error' => $data->get_error_message() ] );
	}

	wp_send_json( $data );
}

function cbint_ajax_get_available_room_types_directory() {
	$request    = wp_unslash( $_GET );
	$date_range = cbint_normalize_booking_date_range(
		isset( $request['checkin'] ) ? $request['checkin'] : '',
		isset( $request['checkout'] ) ? $request['checkout'] : ''
	);
	$source_ids = cbint_get_booking_source_ids_from_request( $request );

	$data = cbint_fetch_multi_source_available_room_types(
		$source_ids,
		$date_range
	);

	if ( is_wp_error( $data ) ) {
		wp_send_json_error( [ 'error' => $data->get_error_message() ] );
	}

	wp_send_json( $data );
}

function cbint_ajax_get_hotel_details() {
	$source = cbint_get_booking_source_from_request( wp_unslash( $_GET ) );
	$data   = cbint_fetch_booking_hotel_details( $source );

	if ( is_wp_error( $data ) ) {
		wp_send_json_error( [ 'error' => $data->get_error_message() ] );
	}

	wp_send_json( $data );
}

function cbint_ajax_get_room_pricing() {
	$request    = wp_unslash( $_GET );
	$source     = cbint_get_booking_source_from_request( $request );
	$date_range = cbint_normalize_booking_date_range(
		isset( $request['checkin'] ) ? $request['checkin'] : '',
		isset( $request['checkout'] ) ? $request['checkout'] : ''
	);
	$data       = cbint_fetch_booking_room_pricing(
		$source,
		isset( $request['room'] ) ? $request['room'] : '',
		isset( $request['rate'] ) ? $request['rate'] : '',
		isset( $request['adults'] ) ? $request['adults'] : '',
		isset( $request['children'] ) ? $request['children'] : '',
		$date_range
	);

	if ( is_wp_error( $data ) ) {
		wp_send_json_error( [ 'error' => $data->get_error_message() ] );
	}

	wp_send_json( $data );
}
