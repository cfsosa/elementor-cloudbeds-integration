<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_get_booking_rate_defaults() {
	return [
		'roomRateID'         => '',
		'roomRate'           => 0,
		'ratePlanNamePublic' => '',
		'derivedType'        => '',
		'derivedValue'       => '',
	];
}

function cbint_normalize_booking_rate_data( array $rate = [] ) {
	$rate = wp_parse_args( $rate, cbint_get_booking_rate_defaults() );

	return [
		'roomRateID'         => sanitize_text_field( (string) $rate['roomRateID'] ),
		'roomRate'           => (float) $rate['roomRate'],
		'ratePlanNamePublic' => sanitize_text_field( (string) $rate['ratePlanNamePublic'] ),
		'derivedType'        => sanitize_text_field( (string) $rate['derivedType'] ),
		'derivedValue'       => sanitize_text_field( (string) $rate['derivedValue'] ),
	];
}

function cbint_prepare_booking_rate_collection( array $rates = [] ) {
	$normalized = [];
	$seen       = [];

	foreach ( $rates as $rate ) {
		if ( ! is_array( $rate ) ) {
			continue;
		}

		$normalized_rate = cbint_normalize_booking_rate_data( $rate );
		$rate_key        = $normalized_rate['roomRateID'] !== ''
			? $normalized_rate['roomRateID']
			: md5( wp_json_encode( $normalized_rate ) );

		if ( isset( $seen[ $rate_key ] ) ) {
			continue;
		}

		$seen[ $rate_key ] = true;
		$normalized[]      = $normalized_rate;
	}

	return $normalized;
}

function cbint_get_booking_room_defaults() {
	return [
		'roomTypeID'          => '',
		'roomTypeName'        => '',
		'maxGuests'           => 0,
		'roomsAvailable'      => 0,
		'roomTypePhotos'      => [],
		'roomTypeDescription' => '',
		'roomTypeFeatures'    => [],
		'rates'               => [],
	];
}

function cbint_prepare_booking_room_photo_collection( array $photos = [] ) {
	$normalized = [];

	foreach ( $photos as $photo ) {
		if ( ! is_array( $photo ) ) {
			continue;
		}

		$image = esc_url_raw( (string) ( $photo['image'] ?? '' ) );

		if ( '' === $image ) {
			continue;
		}

		$normalized[] = array_merge( $photo, [ 'image' => $image ] );
	}

	return $normalized;
}

function cbint_prepare_booking_room_feature_collection( array $features = [] ) {
	$normalized = [];

	foreach ( $features as $feature ) {
		$feature = sanitize_text_field( (string) $feature );

		if ( '' === $feature ) {
			continue;
		}

		$normalized[] = $feature;
	}

	return array_values( array_unique( $normalized ) );
}

function cbint_get_booking_room_rates_from_row( array $room = [] ) {
	if ( ! empty( $room['rates'] ) && is_array( $room['rates'] ) ) {
		return $room['rates'];
	}

	$has_rate_data = (
		isset( $room['roomRateID'] ) ||
		isset( $room['roomRate'] ) ||
		isset( $room['ratePlanNamePublic'] ) ||
		isset( $room['derivedType'] ) ||
		isset( $room['derivedValue'] )
	);

	if ( ! $has_rate_data ) {
		return [];
	}

	return [
		[
			'roomRateID'         => $room['roomRateID'] ?? '',
			'roomRate'           => $room['roomRate'] ?? 0,
			'ratePlanNamePublic' => $room['ratePlanNamePublic'] ?? '',
			'derivedType'        => $room['derivedType'] ?? '',
			'derivedValue'       => $room['derivedValue'] ?? '',
		],
	];
}

function cbint_prepare_booking_room_data( array $room ) {
	$room = wp_parse_args( $room, cbint_get_booking_room_defaults() );

	$room['roomTypeID']          = sanitize_text_field( (string) $room['roomTypeID'] );
	$room['roomTypeName']        = sanitize_text_field( (string) $room['roomTypeName'] );
	$room['maxGuests']           = (int) $room['maxGuests'];
	$room['roomsAvailable']      = max( 0, (int) $room['roomsAvailable'] );
	$room['roomTypePhotos']      = cbint_prepare_booking_room_photo_collection(
		is_array( $room['roomTypePhotos'] ) ? $room['roomTypePhotos'] : []
	);
	$room['roomTypeDescription'] = (string) $room['roomTypeDescription'];
	$room['roomTypeFeatures']    = cbint_prepare_booking_room_feature_collection(
		is_array( $room['roomTypeFeatures'] ) ? $room['roomTypeFeatures'] : []
	);
	$room['rates']               = cbint_prepare_booking_rate_collection( cbint_get_booking_room_rates_from_row( $room ) );

	return $room;
}

function cbint_prepare_booking_room_collection( array $rooms = [] ) {
	$normalized = [];

	foreach ( $rooms as $room ) {
		if ( ! is_array( $room ) ) {
			continue;
		}

		$normalized_room = cbint_prepare_booking_room_data( $room );
		$room_type_id    = $normalized_room['roomTypeID'];

		if ( '' === $room_type_id ) {
			continue;
		}

		if ( ! isset( $normalized[ $room_type_id ] ) ) {
			$normalized[ $room_type_id ] = $normalized_room;
			continue;
		}

		$normalized[ $room_type_id ]['roomTypeName'] = $normalized[ $room_type_id ]['roomTypeName'] ?: $normalized_room['roomTypeName'];
		$normalized[ $room_type_id ]['maxGuests'] = max(
			(int) $normalized[ $room_type_id ]['maxGuests'],
			(int) $normalized_room['maxGuests']
		);
		$normalized[ $room_type_id ]['roomsAvailable'] = max(
			(int) $normalized[ $room_type_id ]['roomsAvailable'],
			(int) $normalized_room['roomsAvailable']
		);
		$normalized[ $room_type_id ]['roomTypeDescription'] = $normalized[ $room_type_id ]['roomTypeDescription'] ?: $normalized_room['roomTypeDescription'];
		$normalized[ $room_type_id ]['roomTypePhotos'] = cbint_prepare_booking_room_photo_collection(
			array_merge(
				$normalized[ $room_type_id ]['roomTypePhotos'],
				$normalized_room['roomTypePhotos']
			)
		);
		$normalized[ $room_type_id ]['roomTypeFeatures'] = cbint_prepare_booking_room_feature_collection(
			array_merge(
				$normalized[ $room_type_id ]['roomTypeFeatures'],
				$normalized_room['roomTypeFeatures']
			)
		);
		$normalized[ $room_type_id ]['rates'] = cbint_prepare_booking_rate_collection(
			array_merge(
				$normalized[ $room_type_id ]['rates'],
				$normalized_room['rates']
			)
		);
	}

	return array_values( $normalized );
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
