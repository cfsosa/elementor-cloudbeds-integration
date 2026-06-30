<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_prepare_booking_rate_collection( array $rates = [] ) {
	$normalized = [];

	foreach ( $rates as $rate ) {
		if ( ! is_array( $rate ) ) {
			continue;
		}

		$normalized[] = wp_parse_args(
			$rate,
			[
				'roomRateID'         => '',
				'roomRate'           => 0,
				'ratePlanNamePublic' => '',
				'derivedType'        => '',
				'derivedValue'       => '',
			]
		);
	}

	return $normalized;
}

function cbint_prepare_booking_room_data( array $room ) {
	$room['rates'] = cbint_prepare_booking_rate_collection(
		isset( $room['rates'] ) && is_array( $room['rates'] ) ? $room['rates'] : []
	);

	return $room;
}

function cbint_prepare_booking_room_collection( array $rooms = [] ) {
	$normalized = [];

	foreach ( $rooms as $room ) {
		if ( ! is_array( $room ) ) {
			continue;
		}

		$normalized[] = cbint_prepare_booking_room_data( $room );
	}

	return $normalized;
}

function cbint_prepare_booking_fee_collection( array $fees = [] ) {
	$normalized = [];

	foreach ( $fees as $fee ) {
		if ( ! is_array( $fee ) ) {
			continue;
		}

		$fee['roomTypes'] = isset( $fee['roomTypes'] ) && is_array( $fee['roomTypes'] ) ? $fee['roomTypes'] : [];
		$normalized[]     = $fee;
	}

	return $normalized;
}

function cbint_prepare_booking_availability_response( array $response, array $date_range = [] ) {
	if ( isset( $response['data'] ) && is_array( $response['data'] ) ) {
		foreach ( $response['data'] as $index => $property_data ) {
			if ( ! is_array( $property_data ) ) {
				continue;
			}

			$property_data['propertyRooms'] = cbint_prepare_booking_room_collection(
				isset( $property_data['propertyRooms'] ) && is_array( $property_data['propertyRooms'] ) ? $property_data['propertyRooms'] : []
			);

			$response['data'][ $index ] = $property_data;
		}
	}

	if ( ! empty( $date_range['checkin'] ) ) {
		$response['checkin'] = $date_range['checkin'];
	}

	if ( ! empty( $date_range['checkout'] ) ) {
		$response['checkout'] = $date_range['checkout'];
	}

	return $response;
}
