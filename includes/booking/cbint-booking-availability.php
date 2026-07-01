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
	_deprecated_function( __FUNCTION__, '1.10.0', 'CBINT_*_Service classes via booking wrappers' );

	unset( $url, $headers, $method, $body );

	return new WP_Error(
		'cbint_deprecated_booking_request_path',
		'Direct booking API execution is deprecated. Use the shared Cloudbeds services instead.'
	);
}

function cbint_get_booking_api_headers( array $source ) {
	_deprecated_function( __FUNCTION__, '1.10.0', 'Authentication providers via CBINT_Legacy_Cloudbeds_Auth_Adapter' );

	$args = CBINT_Legacy_Cloudbeds_Auth_Adapter::for_booking_source_api_key( $source );

	if ( empty( $args['auth_provider'] ) || ! $args['auth_provider'] instanceof CBINT_Authentication_Provider ) {
		return [];
	}

	return $args['auth_provider']->get_auth_headers();
}

function cbint_request_cloudbeds_booking_endpoint( $endpoint, array $source, array $query = [] ) {
	_deprecated_function( __FUNCTION__, '1.10.0', 'cbint_fetch_booking_* service wrappers' );

	switch ( (string) $endpoint ) {
		case 'getHotelDetails':
			if ( isset( $query['propertyID'] ) ) {
				$source['property_id'] = sanitize_text_field( (string) $query['propertyID'] );
			}

			return cbint_get_property_service()->get_hotel_details( $source );

		case 'getTaxesAndFees':
			if ( isset( $query['propertyID'] ) ) {
				$source['property_id'] = sanitize_text_field( (string) $query['propertyID'] );
			}

			return cbint_get_taxes_service()->get_taxes_and_fees_payload( $source );

		case 'getAvailableRoomTypes':
			if ( isset( $query['propertyIDs'] ) ) {
				$source['property_id'] = sanitize_text_field( (string) $query['propertyIDs'] );
			}

			return cbint_get_availability_service()->get_available_room_types_payload(
				$source,
				[
					'checkin'  => isset( $query['startDate'] ) ? $query['startDate'] : '',
					'checkout' => isset( $query['endDate'] ) ? $query['endDate'] : '',
				]
			);

		case 'getRatePlans':
			if ( isset( $query['propertyIDs'] ) ) {
				$source['property_id'] = sanitize_text_field( (string) $query['propertyIDs'] );
			}

			return cbint_get_rate_service()->get_rate_plans_payload(
				$source,
				isset( $query['roomTypeID'] ) ? $query['roomTypeID'] : '',
				isset( $query['rateIDs'] ) ? $query['rateIDs'] : '',
				isset( $query['adults'] ) ? $query['adults'] : '',
				isset( $query['children'] ) ? $query['children'] : '',
				[
					'checkin'  => isset( $query['startDate'] ) ? $query['startDate'] : '',
					'checkout' => isset( $query['endDate'] ) ? $query['endDate'] : '',
				]
			);
	}

	return new WP_Error( 'cbint_unsupported_cloudbeds_endpoint', 'This Cloudbeds endpoint is not supported by the booking compatibility wrapper.' );
}

function cbint_fetch_booking_taxes_and_fees( array $source ) {
	return cbint_get_taxes_service()->get_taxes_and_fees( $source );
}

function cbint_fetch_booking_available_room_types( array $source, array $date_range ) {
	return cbint_get_availability_service()->get_available_room_types( $source, $date_range );
}

function cbint_fetch_booking_hotel_details( array $source ) {
	return cbint_get_property_service()->get_hotel_details( $source );
}

function cbint_fetch_booking_room_pricing( array $source, $room_id, $rate_id, $adults, $children, array $date_range ) {
	return cbint_get_rate_service()->get_rate_plans( $source, $room_id, $rate_id, $adults, $children, $date_range );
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
	cbint_get_frontend_booking_controller()->handle_tax_and_fee();
}

function cbint_ajax_get_available_room_types() {
	cbint_get_frontend_booking_controller()->handle_available_room_types();
}

function cbint_ajax_get_available_room_types_directory() {
	cbint_get_frontend_booking_controller()->handle_available_room_types_directory();
}

function cbint_ajax_get_hotel_details() {
	cbint_get_frontend_booking_controller()->handle_hotel_details();
}

function cbint_ajax_get_room_pricing() {
	cbint_get_frontend_booking_controller()->handle_room_pricing();
}
