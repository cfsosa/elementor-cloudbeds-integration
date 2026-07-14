<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_get_canonical_booking_schema() {
	return 'cbint.booking.v1';
}

function cbint_get_canonical_booking_room_defaults() {
	return [
		'room_type_id'   => '',
		'room_name'      => '',
		'room_id'        => '',
		'quantity'       => 1,
		'rate_id'        => '',
		'adults'         => 0,
		'children'       => 0,
		'property_id'    => '',
		'source_post_id' => 0,
		'selection_key'  => '',
		'line_total'     => 0,
	];
}

function cbint_get_canonical_booking_defaults() {
	return [
		'schema'  => cbint_get_canonical_booking_schema(),
		'guest'   => [
			'first_name' => '',
			'last_name'  => '',
			'email'      => '',
			'gender'     => '',
			'country'    => '',
			'zip'        => '',
			'phone'      => '',
		],
		'stay'    => [
			'start_date' => '',
			'end_date'   => '',
		],
		'payment' => [
			'method'                  => '',
			'send_email_confirmation' => '',
		],
		'source'  => [
			'property_id'           => '',
			'booking_source_post_id'=> 0,
			'source_mode'           => '',
			'source_ids'            => [],
		],
		'pricing' => [
			'currency'    => '',
			'subtotal'    => 0,
			'total_fees'  => 0,
			'grand_total' => 0,
		],
		'rooms'   => [],
	];
}

function cbint_get_booking_array_value( array $data, array $keys, $default = '' ) {
	foreach ( $keys as $key ) {
		if ( array_key_exists( $key, $data ) && $data[ $key ] !== null && $data[ $key ] !== '' ) {
			return $data[ $key ];
		}
	}

	return $default;
}

function cbint_normalize_canonical_source_ids( $source_ids ) {
	if ( is_string( $source_ids ) ) {
		$source_ids = explode( ',', $source_ids );
	}

	if ( ! is_array( $source_ids ) ) {
		return [];
	}

	$normalized = [];

	foreach ( $source_ids as $source_id ) {
		$source_id = (int) $source_id;

		if ( $source_id <= 0 ) {
			continue;
		}

		$normalized[] = $source_id;
	}

	return array_values( array_unique( $normalized ) );
}

function cbint_normalize_canonical_boolean_text( $value ) {
	$value = strtolower( trim( (string) $value ) );

	if ( in_array( $value, [ '1', 'true', 'yes', 'on' ], true ) ) {
		return 'true';
	}

	if ( in_array( $value, [ '0', 'false', 'no', 'off' ], true ) ) {
		return 'false';
	}

	return '';
}

function cbint_build_canonical_booking_room_from_map( array $room = [], $adult_quantity = 0, $child_quantity = 0 ) {
	$normalized = cbint_get_canonical_booking_room_defaults();

	$normalized['room_type_id'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$room,
			[ 'roomTypeId', 'room_type_id', 'roomTypeID' ]
		)
	);
	$normalized['room_name'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$room,
			[ 'roomName', 'room_name' ]
		)
	);
	$normalized['room_id'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$room,
			[ 'roomId', 'room_id', 'roomID' ]
		)
	);
	$normalized['quantity'] = max(
		1,
		(int) cbint_get_booking_array_value(
			$room,
			[ 'quantity' ],
			1
		)
	);
	$normalized['rate_id'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$room,
			[ 'rateId', 'rate_id', 'rateID', 'roomRateID', 'room_rate_id' ]
		)
	);
	$normalized['adults'] = max( 0, (int) $adult_quantity );
	$normalized['children'] = max( 0, (int) $child_quantity );
	$normalized['property_id'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$room,
			[ 'propertyId', 'property_id', 'propertyID' ]
		)
	);
	$normalized['source_post_id'] = max(
		0,
		(int) cbint_get_booking_array_value(
			$room,
			[ 'sourcePostId', 'source_post_id' ],
			0
		)
	);
	$normalized['selection_key'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$room,
			[ 'selectionKey', 'selection_key' ]
		)
	);
	$normalized['line_total'] = (float) cbint_get_booking_array_value(
		$room,
		[ 'lineTotal', 'line_total' ],
		0
	);

	return $normalized;
}

function cbint_build_canonical_booking_rooms_from_legacy_payload( array $booking_payload = [] ) {
	$invoice_data = isset( $booking_payload['invoiceData'] ) && is_array( $booking_payload['invoiceData'] )
		? $booking_payload['invoiceData']
		: $booking_payload;
	$room_rows    = isset( $invoice_data['rooms'] ) && is_array( $invoice_data['rooms'] ) ? $invoice_data['rooms'] : [];
	$adult_rows   = isset( $invoice_data['adults'] ) && is_array( $invoice_data['adults'] ) ? $invoice_data['adults'] : [];
	$child_rows   = isset( $invoice_data['children'] ) && is_array( $invoice_data['children'] ) ? $invoice_data['children'] : [];
	$adult_map    = [];
	$child_map    = [];

	foreach ( $adult_rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$room_key = sanitize_text_field(
			(string) cbint_get_booking_array_value(
				$row,
				[ 'roomID', 'roomId', 'room_id', 'roomTypeID', 'roomTypeId', 'room_type_id' ]
			)
		);

		if ( $room_key === '' ) {
			continue;
		}

		$adult_map[ $room_key ] = max(
			0,
			(int) cbint_get_booking_array_value(
				$row,
				[ 'quantity' ],
				0
			)
		);
	}

	foreach ( $child_rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}

		$room_key = sanitize_text_field(
			(string) cbint_get_booking_array_value(
				$row,
				[ 'roomID', 'roomId', 'room_id', 'roomTypeID', 'roomTypeId', 'room_type_id' ]
			)
		);

		if ( $room_key === '' ) {
			continue;
		}

		$child_map[ $room_key ] = max(
			0,
			(int) cbint_get_booking_array_value(
				$row,
				[ 'quantity' ],
				0
			)
		);
	}

	$rooms = [];

	foreach ( $room_rows as $room ) {
		if ( ! is_array( $room ) ) {
			continue;
		}

		$room_id      = sanitize_text_field(
			(string) cbint_get_booking_array_value(
				$room,
				[ 'roomID', 'roomId', 'room_id' ]
			)
		);
		$room_type_id = sanitize_text_field(
			(string) cbint_get_booking_array_value(
				$room,
				[ 'roomTypeID', 'roomTypeId', 'room_type_id' ]
			)
		);
		$lookup_key   = $room_id !== '' ? $room_id : $room_type_id;

		$rooms[] = cbint_build_canonical_booking_room_from_map(
			$room,
			$lookup_key !== '' && isset( $adult_map[ $lookup_key ] ) ? $adult_map[ $lookup_key ] : 0,
			$lookup_key !== '' && isset( $child_map[ $lookup_key ] ) ? $child_map[ $lookup_key ] : 0
		);
	}

	return $rooms;
}

function cbint_normalize_canonical_booking_consistency( array $booking = [] ) {
	$booking           = wp_parse_args( $booking, cbint_get_canonical_booking_defaults() );
	$room_property_ids = [];
	$room_source_ids   = [];

	foreach ( $booking['rooms'] as $index => $room ) {
		if ( ! is_array( $room ) ) {
			continue;
		}

		$room = wp_parse_args( $room, cbint_get_canonical_booking_room_defaults() );

		if ( $room['room_id'] === '' ) {
			$room['room_id'] = $room['selection_key'] !== ''
				? $room['selection_key'] . '-' . $index
				: ( $room['room_type_id'] !== '' ? $room['room_type_id'] . '-' . $index : 'room-' . $index );
		}

		if ( $room['selection_key'] === '' ) {
			$room['selection_key'] = $room['source_post_id'] > 0 && $room['room_type_id'] !== ''
				? $room['source_post_id'] . '-' . $room['room_type_id']
				: $room['room_type_id'];
		}

		if ( $room['property_id'] === '' && ! empty( $booking['source']['property_id'] ) ) {
			$room['property_id'] = $booking['source']['property_id'];
		}

		if ( $room['source_post_id'] <= 0 && ! empty( $booking['source']['booking_source_post_id'] ) ) {
			$room['source_post_id'] = (int) $booking['source']['booking_source_post_id'];
		}

		$booking['rooms'][ $index ] = $room;

		if ( $room['property_id'] !== '' ) {
			$room_property_ids[] = $room['property_id'];
		}

		if ( $room['source_post_id'] > 0 ) {
			$room_source_ids[] = (int) $room['source_post_id'];
		}
	}

	$room_property_ids = array_values( array_unique( array_filter( $room_property_ids ) ) );
	$room_source_ids   = array_values( array_unique( array_filter( $room_source_ids ) ) );

	if ( empty( $booking['source']['property_id'] ) && count( $room_property_ids ) === 1 ) {
		$booking['source']['property_id'] = $room_property_ids[0];
	}

	if ( empty( $booking['source']['booking_source_post_id'] ) && count( $room_source_ids ) === 1 ) {
		$booking['source']['booking_source_post_id'] = (int) $room_source_ids[0];
	}

	if ( empty( $booking['source']['source_ids'] ) && ! empty( $room_source_ids ) ) {
		$booking['source']['source_ids'] = $room_source_ids;
	}

	if ( empty( $booking['source']['booking_source_post_id'] ) && count( $booking['source']['source_ids'] ) === 1 ) {
		$booking['source']['booking_source_post_id'] = (int) $booking['source']['source_ids'][0];
	}

	if ( ! empty( $booking['source']['property_id'] ) || ! empty( $booking['source']['booking_source_post_id'] ) ) {
		foreach ( $booking['rooms'] as $index => $room ) {
			if ( ! is_array( $room ) ) {
				continue;
			}

			if ( $room['property_id'] === '' && ! empty( $booking['source']['property_id'] ) ) {
				$room['property_id'] = $booking['source']['property_id'];
			}

			if ( $room['source_post_id'] <= 0 && ! empty( $booking['source']['booking_source_post_id'] ) ) {
				$room['source_post_id'] = (int) $booking['source']['booking_source_post_id'];
			}

			$booking['rooms'][ $index ] = $room;
		}
	}

	return $booking;
}

function cbint_build_canonical_booking_payload( array $booking_payload = [] ) {
	$canonical = cbint_get_canonical_booking_defaults();
	$guest     = isset( $booking_payload['guest'] ) && is_array( $booking_payload['guest'] ) ? $booking_payload['guest'] : [];
	$stay      = isset( $booking_payload['stay'] ) && is_array( $booking_payload['stay'] ) ? $booking_payload['stay'] : [];
	$payment   = isset( $booking_payload['payment'] ) && is_array( $booking_payload['payment'] ) ? $booking_payload['payment'] : [];
	$source    = isset( $booking_payload['source'] ) && is_array( $booking_payload['source'] ) ? $booking_payload['source'] : [];
	$pricing   = isset( $booking_payload['pricing'] ) && is_array( $booking_payload['pricing'] ) ? $booking_payload['pricing'] : [];
	$rooms     = isset( $booking_payload['rooms'] ) && is_array( $booking_payload['rooms'] ) ? $booking_payload['rooms'] : [];
	$is_canonical_room_collection = ! empty( $rooms )
		&& is_array( $rooms[0] )
		&& (
			array_key_exists( 'roomTypeId', $rooms[0] )
			|| array_key_exists( 'room_type_id', $rooms[0] )
			|| array_key_exists( 'adults', $rooms[0] )
			|| array_key_exists( 'children', $rooms[0] )
		);

	$canonical['guest']['first_name'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$guest,
			[ 'firstName', 'first_name' ],
			cbint_get_booking_array_value( $booking_payload, [ 'guestFirstName', 'guest_first_name' ] )
		)
	);
	$canonical['guest']['last_name'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$guest,
			[ 'lastName', 'last_name' ],
			cbint_get_booking_array_value( $booking_payload, [ 'guestLastName', 'guest_last_name' ] )
		)
	);
	$canonical['guest']['email'] = sanitize_email(
		(string) cbint_get_booking_array_value(
			$guest,
			[ 'email' ],
			cbint_get_booking_array_value( $booking_payload, [ 'guestEmail', 'guest_email' ] )
		)
	);
	$canonical['guest']['gender'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$guest,
			[ 'gender' ],
			cbint_get_booking_array_value( $booking_payload, [ 'guestGender', 'guest_gender' ] )
		)
	);
	$canonical['guest']['country'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$guest,
			[ 'country' ],
			cbint_get_booking_array_value( $booking_payload, [ 'guestCountry', 'guest_country' ] )
		)
	);
	$canonical['guest']['zip'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$guest,
			[ 'zip' ],
			cbint_get_booking_array_value( $booking_payload, [ 'guestZip', 'guest_zip' ] )
		)
	);
	$canonical['guest']['phone'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$guest,
			[ 'phone' ],
			cbint_get_booking_array_value( $booking_payload, [ 'guestPhone', 'guest_phone' ] )
		)
	);

	$canonical['stay']['start_date'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$stay,
			[ 'startDate', 'start_date' ],
			cbint_get_booking_array_value( $booking_payload, [ 'startDate', 'start_date' ] )
		)
	);
	$canonical['stay']['end_date'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$stay,
			[ 'endDate', 'end_date' ],
			cbint_get_booking_array_value( $booking_payload, [ 'endDate', 'end_date' ] )
		)
	);

	$canonical['payment']['method'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$payment,
			[ 'method' ],
			cbint_get_booking_array_value( $booking_payload, [ 'paymentMethod', 'payment_method' ] )
		)
	);
	$canonical['payment']['send_email_confirmation'] = cbint_normalize_canonical_boolean_text(
		cbint_get_booking_array_value(
			$payment,
			[ 'sendEmailConfirmation', 'send_email_confirmation' ],
			cbint_get_booking_array_value( $booking_payload, [ 'sendEmailConfirmation', 'send_email_confirmation' ] )
		)
	);

	$canonical['source']['property_id'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$source,
			[ 'propertyId', 'property_id' ],
			cbint_get_booking_array_value( $booking_payload, [ 'propertyID', 'propertyId', 'property_id' ] )
		)
	);
	$canonical['source']['booking_source_post_id'] = max(
		0,
		(int) cbint_get_booking_array_value(
			$source,
			[ 'bookingSourcePostId', 'booking_source_post_id' ],
			cbint_get_booking_array_value( $booking_payload, [ 'bookingSourcePostId', 'booking_source_post_id' ], 0 )
		)
	);
	$canonical['source']['source_mode'] = sanitize_key(
		(string) cbint_get_booking_array_value(
			$source,
			[ 'sourceMode', 'source_mode' ],
			cbint_get_booking_array_value( $booking_payload, [ 'sourceMode', 'source_mode' ] )
		)
	);
	$canonical['source']['source_ids'] = cbint_normalize_canonical_source_ids(
		cbint_get_booking_array_value(
			$source,
			[ 'sourceIds', 'source_ids' ],
			cbint_get_booking_array_value( $booking_payload, [ 'sourceIds', 'source_ids' ], [] )
		)
	);

	$canonical['pricing']['currency'] = sanitize_text_field(
		(string) cbint_get_booking_array_value(
			$pricing,
			[ 'currency' ],
			cbint_get_booking_array_value( $booking_payload, [ 'currency' ] )
		)
	);
	$canonical['pricing']['subtotal'] = (float) cbint_get_booking_array_value(
		$pricing,
		[ 'subtotal' ],
		cbint_get_booking_array_value( $booking_payload, [ 'subtotal' ], 0 )
	);
	$canonical['pricing']['total_fees'] = (float) cbint_get_booking_array_value(
		$pricing,
		[ 'totalFees', 'total_fees' ],
		cbint_get_booking_array_value( $booking_payload, [ 'totalFees', 'total_fees' ], 0 )
	);
	$canonical['pricing']['grand_total'] = (float) cbint_get_booking_array_value(
		$pricing,
		[ 'grandTotal', 'grand_total' ],
		cbint_get_booking_array_value( $booking_payload, [ 'grandTotal', 'grand_total' ], 0 )
	);

	if ( $is_canonical_room_collection ) {
		foreach ( $rooms as $room ) {
			if ( ! is_array( $room ) ) {
				continue;
			}

			$canonical['rooms'][] = cbint_build_canonical_booking_room_from_map(
				$room,
				cbint_get_booking_array_value( $room, [ 'adults' ], 0 ),
				cbint_get_booking_array_value( $room, [ 'children' ], 0 )
			);
		}
	} else {
		$canonical['rooms'] = cbint_build_canonical_booking_rooms_from_legacy_payload( $booking_payload );
	}

	return cbint_normalize_canonical_booking_consistency( $canonical );
}

function cbint_apply_canonical_booking_source_fallbacks( array $booking_payload = [], array $source = [] ) {
	$booking  = cbint_build_canonical_booking_payload( $booking_payload );
	$source_id = (int) ( $source['post_id'] ?? 0 );
	$property_id = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );

	if ( $booking['source']['booking_source_post_id'] <= 0 && $source_id > 0 ) {
		$booking['source']['booking_source_post_id'] = $source_id;
	}

	if ( empty( $booking['source']['property_id'] ) && $property_id !== '' ) {
		$booking['source']['property_id'] = $property_id;
	}

	if ( empty( $booking['source']['source_ids'] ) && $booking['source']['booking_source_post_id'] > 0 ) {
		$booking['source']['source_ids'] = [ (int) $booking['source']['booking_source_post_id'] ];
	}

	return cbint_normalize_canonical_booking_consistency( $booking );
}

function cbint_get_canonical_booking_validation_issues( array $booking_payload = [], array $options = [] ) {
	$options = wp_parse_args(
		$options,
		[
			'require_guest'            => true,
			'require_source'           => true,
			'require_room_rate'        => true,
			'require_room_guests'      => true,
			'allow_multiple_sources'   => false,
			'allow_multiple_properties'=> false,
		]
	);
	$booking          = cbint_build_canonical_booking_payload( $booking_payload );
	$issues           = [];
	$room_source_ids  = [];
	$room_property_ids = [];

	if ( empty( $booking['stay']['start_date'] ) ) {
		$issues[] = 'missing_start_date';
	}

	if ( empty( $booking['stay']['end_date'] ) ) {
		$issues[] = 'missing_end_date';
	}

	if ( ! empty( $booking['stay']['start_date'] ) && ! empty( $booking['stay']['end_date'] ) ) {
		$start_timestamp = strtotime( (string) $booking['stay']['start_date'] );
		$end_timestamp   = strtotime( (string) $booking['stay']['end_date'] );

		if ( ! $start_timestamp || ! $end_timestamp || $end_timestamp <= $start_timestamp ) {
			$issues[] = 'invalid_stay_range';
		}
	}

	if ( ! empty( $options['require_guest'] ) ) {
		if ( empty( $booking['guest']['first_name'] ) ) {
			$issues[] = 'missing_guest_first_name';
		}

		if ( empty( $booking['guest']['last_name'] ) ) {
			$issues[] = 'missing_guest_last_name';
		}

		if ( empty( $booking['guest']['email'] ) ) {
			$issues[] = 'missing_guest_email';
		}
	}

	if ( ! empty( $options['require_source'] ) ) {
		if ( empty( $booking['source']['property_id'] ) ) {
			$issues[] = 'missing_property_id';
		}

		if ( empty( $booking['source']['booking_source_post_id'] ) ) {
			$issues[] = 'missing_booking_source_post_id';
		}
	}

	if ( empty( $booking['rooms'] ) ) {
		$issues[] = 'missing_rooms';
	}

	foreach ( $booking['rooms'] as $index => $room ) {
		if ( ! is_array( $room ) ) {
			$issues[] = 'invalid_room:' . $index;
			continue;
		}

		if ( empty( $room['room_type_id'] ) ) {
			$issues[] = 'missing_room_type_id:' . $index;
		}

		if ( ! empty( $options['require_room_rate'] ) && empty( $room['rate_id'] ) ) {
			$issues[] = 'missing_room_rate_id:' . $index;
		}

		if ( (int) $room['quantity'] < 1 ) {
			$issues[] = 'invalid_room_quantity:' . $index;
		}

		if ( ! empty( $options['require_source'] ) ) {
			if ( empty( $room['property_id'] ) ) {
				$issues[] = 'missing_room_property_id:' . $index;
			}

			if ( empty( $room['source_post_id'] ) ) {
				$issues[] = 'missing_room_source_post_id:' . $index;
			}
		}

		if ( ! empty( $options['require_room_guests'] ) ) {
			$adult_count = max( 0, (int) $room['adults'] );
			$child_count = max( 0, (int) $room['children'] );

			if ( $adult_count < 1 ) {
				$issues[] = 'missing_room_adults:' . $index;
			}

			if ( ( $adult_count + $child_count ) < 1 ) {
				$issues[] = 'missing_room_guest_total:' . $index;
			}
		}

		if ( ! empty( $room['property_id'] ) ) {
			$room_property_ids[] = $room['property_id'];
		}

		if ( ! empty( $room['source_post_id'] ) ) {
			$room_source_ids[] = (int) $room['source_post_id'];
		}

		if ( ! empty( $booking['source']['property_id'] ) && ! empty( $room['property_id'] ) && $room['property_id'] !== $booking['source']['property_id'] ) {
			$issues[] = 'inconsistent_room_property_id:' . $index;
		}

		if ( ! empty( $booking['source']['booking_source_post_id'] ) && ! empty( $room['source_post_id'] ) && (int) $room['source_post_id'] !== (int) $booking['source']['booking_source_post_id'] ) {
			$issues[] = 'inconsistent_room_source_post_id:' . $index;
		}

		if ( ! empty( $booking['source']['source_ids'] ) && ! empty( $room['source_post_id'] ) && ! in_array( (int) $room['source_post_id'], array_map( 'intval', $booking['source']['source_ids'] ), true ) ) {
			$issues[] = 'room_source_outside_scope:' . $index;
		}
	}

	$room_source_ids   = array_values( array_unique( array_filter( $room_source_ids ) ) );
	$room_property_ids = array_values( array_unique( array_filter( $room_property_ids ) ) );

	if ( empty( $options['allow_multiple_sources'] ) && count( $room_source_ids ) > 1 ) {
		$issues[] = 'multiple_room_sources';
	}

	if ( empty( $options['allow_multiple_properties'] ) && count( $room_property_ids ) > 1 ) {
		$issues[] = 'multiple_room_properties';
	}

	return array_values( array_unique( $issues ) );
}

function cbint_get_canonical_booking_validation_message( array $issues = [] ) {
	if ( empty( $issues ) ) {
		return '';
	}

	$first_issue = (string) $issues[0];

	if ( strpos( $first_issue, 'missing_room_rate_id:' ) === 0 ) {
		return 'Select a rate for each room before continuing.';
	}

	if ( strpos( $first_issue, 'missing_room_adults:' ) === 0 || strpos( $first_issue, 'missing_room_guest_total:' ) === 0 ) {
		return 'Select at least one adult for each reserved room before continuing.';
	}

	if ( strpos( $first_issue, 'missing_room_type_id:' ) === 0 ) {
		return 'We could not resolve one of the selected room types. Please select the room again.';
	}

	if ( strpos( $first_issue, 'missing_room_property_id:' ) === 0 || strpos( $first_issue, 'missing_room_source_post_id:' ) === 0 || strpos( $first_issue, 'inconsistent_room_source_post_id:' ) === 0 || strpos( $first_issue, 'inconsistent_room_property_id:' ) === 0 || strpos( $first_issue, 'room_source_outside_scope:' ) === 0 ) {
		return 'We could not resolve the selected booking source for this reservation.';
	}

	if ( $first_issue === 'multiple_room_sources' || $first_issue === 'multiple_room_properties' ) {
		return 'Please complete one reservation per booking source before continuing.';
	}

	if ( $first_issue === 'missing_start_date' || $first_issue === 'missing_end_date' || $first_issue === 'invalid_stay_range' ) {
		return 'Select a valid check-in and check-out date before continuing.';
	}

	if ( $first_issue === 'missing_guest_first_name' || $first_issue === 'missing_guest_last_name' || $first_issue === 'missing_guest_email' ) {
		return 'Complete the guest information before continuing.';
	}

	if ( $first_issue === 'missing_property_id' || $first_issue === 'missing_booking_source_post_id' ) {
		return 'We could not resolve the selected booking source for this reservation.';
	}

	if ( $first_issue === 'missing_rooms' ) {
		return 'Select at least one room before continuing.';
	}

	return 'This reservation is missing required booking data. Please review the selected room, guests, and dates.';
}

function cbint_build_cloudbeds_reservation_payload( array $booking_payload = [] ) {
	$booking = cbint_build_canonical_booking_payload( $booking_payload );
	$payload = [];

	if ( $booking['source']['property_id'] !== '' ) {
		$payload['propertyID'] = $booking['source']['property_id'];
	}

	$payload['startDate']      = $booking['stay']['start_date'];
	$payload['endDate']        = $booking['stay']['end_date'];
	$payload['guestFirstName'] = $booking['guest']['first_name'];
	$payload['guestLastName']  = $booking['guest']['last_name'];
	$payload['guestEmail']     = $booking['guest']['email'];
	$payload['paymentMethod']  = $booking['payment']['method'] !== '' ? $booking['payment']['method'] : 'credit';

	if ( $booking['guest']['gender'] !== '' ) {
		$payload['guestGender'] = $booking['guest']['gender'];
	}

	if ( $booking['guest']['country'] !== '' ) {
		$payload['guestCountry'] = $booking['guest']['country'];
	}

	if ( $booking['guest']['zip'] !== '' ) {
		$payload['guestZip'] = $booking['guest']['zip'];
	}

	if ( $booking['guest']['phone'] !== '' ) {
		$payload['guestPhone'] = $booking['guest']['phone'];
	}

	if ( $booking['payment']['send_email_confirmation'] !== '' ) {
		$payload['sendEmailConfirmation'] = $booking['payment']['send_email_confirmation'];
	}

	foreach ( $booking['rooms'] as $index => $room ) {
		if ( empty( $room['room_type_id'] ) ) {
			continue;
		}

		$payload['rooms'][ $index ] = [
			'roomTypeID' => $room['room_type_id'],
			'quantity'   => max( 1, (int) $room['quantity'] ),
		];

		if ( $room['rate_id'] !== '' ) {
			$payload['rooms'][ $index ]['roomRateID'] = $room['rate_id'];
		}

		$payload['adults'][ $index ] = [
			'roomTypeID' => $room['room_type_id'],
			'quantity'   => max( 0, (int) $room['adults'] ),
		];
		$payload['children'][ $index ] = [
			'roomTypeID' => $room['room_type_id'],
			'quantity'   => max( 0, (int) $room['children'] ),
		];
	}

	return $payload;
}

function cbint_prepare_cloudbeds_reservation_submission( array $booking_payload = [] ) {
	$canonical = cbint_build_canonical_booking_payload( $booking_payload );

	return [
		'canonical' => $canonical,
		'payload'   => cbint_build_cloudbeds_reservation_payload( $canonical ),
	];
}

function cbint_prepare_canonical_booking_storage_value( $booking_payload ) {
	if ( is_string( $booking_payload ) ) {
		$decoded = json_decode( $booking_payload, true );
		$booking_payload = is_array( $decoded ) ? $decoded : [];
	} elseif ( is_object( $booking_payload ) ) {
		$booking_payload = (array) $booking_payload;
	} elseif ( ! is_array( $booking_payload ) ) {
		$booking_payload = [];
	}

	return cbint_build_canonical_booking_payload( $booking_payload );
}

function cbint_build_canonical_booking_summary( array $booking_payload = [] ) {
	$booking      = cbint_build_canonical_booking_payload( $booking_payload );
	$room_count   = 0;
	$adult_count  = 0;
	$child_count  = 0;
	$rate_ids     = [];
	$room_type_ids = [];

	foreach ( $booking['rooms'] as $room ) {
		if ( ! is_array( $room ) ) {
			continue;
		}

		$room_count += max( 1, (int) ( $room['quantity'] ?? 1 ) );
		$adult_count += max( 0, (int) ( $room['adults'] ?? 0 ) );
		$child_count += max( 0, (int) ( $room['children'] ?? 0 ) );

		if ( ! empty( $room['rate_id'] ) ) {
			$rate_ids[] = (string) $room['rate_id'];
		}

		if ( ! empty( $room['room_type_id'] ) ) {
			$room_type_ids[] = (string) $room['room_type_id'];
		}
	}

	return [
		'schema'                 => $booking['schema'] ?? cbint_get_canonical_booking_schema(),
		'property_id'            => (string) ( $booking['source']['property_id'] ?? '' ),
		'booking_source_post_id' => (int) ( $booking['source']['booking_source_post_id'] ?? 0 ),
		'source_mode'            => (string) ( $booking['source']['source_mode'] ?? '' ),
		'source_ids'             => array_values( array_unique( array_map( 'intval', $booking['source']['source_ids'] ?? [] ) ) ),
		'start_date'             => (string) ( $booking['stay']['start_date'] ?? '' ),
		'end_date'               => (string) ( $booking['stay']['end_date'] ?? '' ),
		'room_count'             => $room_count,
		'adult_count'            => $adult_count,
		'child_count'            => $child_count,
		'room_type_ids'          => array_values( array_unique( $room_type_ids ) ),
		'rate_ids'               => array_values( array_unique( $rate_ids ) ),
	];
}

function cbint_get_cloudbeds_reservation_payload_contract_issues( array $booking_payload = [], array $cloudbeds_payload = [] ) {
	$booking = cbint_build_canonical_booking_payload( $booking_payload );
	$issues  = [];

	if ( empty( $booking['stay']['start_date'] ) ) {
		$issues[] = 'missing_start_date';
	}

	if ( empty( $booking['stay']['end_date'] ) ) {
		$issues[] = 'missing_end_date';
	}

	if ( empty( $booking['guest']['first_name'] ) ) {
		$issues[] = 'missing_guest_first_name';
	}

	if ( empty( $booking['guest']['last_name'] ) ) {
		$issues[] = 'missing_guest_last_name';
	}

	if ( empty( $booking['guest']['email'] ) ) {
		$issues[] = 'missing_guest_email';
	}

	if ( empty( $booking['source']['property_id'] ) ) {
		$issues[] = 'missing_property_id';
	}

	if ( empty( $booking['rooms'] ) ) {
		$issues[] = 'missing_rooms';
	}

	foreach ( $booking['rooms'] as $index => $room ) {
		if ( empty( $room['room_type_id'] ) ) {
			$issues[] = 'missing_room_type_id:' . $index;
		}

		if ( empty( $room['rate_id'] ) ) {
			$issues[] = 'missing_room_rate_id:' . $index;
		}

		if ( ! isset( $cloudbeds_payload['rooms'][ $index ]['roomRateID'] ) || $cloudbeds_payload['rooms'][ $index ]['roomRateID'] === '' ) {
			$issues[] = 'missing_serialized_room_rate_id:' . $index;
		}
	}

	return array_values( array_unique( $issues ) );
}

function cbint_extract_cloudbeds_reservation_response_message( $response ) {
	if ( is_wp_error( $response ) ) {
		return $response->get_error_message();
	}

	if ( is_array( $response ) ) {
		if ( ! empty( $response['error'] ) && is_string( $response['error'] ) ) {
			return $response['error'];
		}

		if ( ! empty( $response['message'] ) && is_string( $response['message'] ) ) {
			return $response['message'];
		}

		if ( ! empty( $response['errors'] ) ) {
			return wp_json_encode( $response['errors'] );
		}
	}

	return '';
}

function cbint_classify_cloudbeds_reservation_failure( array $payload_issues = [], $response = null ) {
	$message      = strtolower( trim( cbint_extract_cloudbeds_reservation_response_message( $response ) ) );
	$issue_count  = count( $payload_issues );
	$classification = [
		'code'                    => 'cloudbeds_api_error',
		'label'                   => 'Cloudbeds API error',
		'is_payload_related'      => false,
		'is_availability_related' => false,
		'payload_issue_count'     => $issue_count,
		'response_message'        => $message,
	];

	if ( $issue_count > 0 ) {
		$classification['code']               = 'payload_shape_issue';
		$classification['label']              = 'Payload shape issue';
		$classification['is_payload_related'] = true;

		return $classification;
	}

	if ( $message !== '' ) {
		$availability_markers = [
			'no rate found',
			'fewer number of guests',
			'could not accommodate your request',
			'room is not available',
			'room unavailable',
		];

		foreach ( $availability_markers as $marker ) {
			if ( strpos( $message, $marker ) !== false ) {
				$classification['code']                    = 'availability_or_rate_issue';
				$classification['label']                   = 'Availability or rate issue';
				$classification['is_availability_related'] = true;

				return $classification;
			}
		}
	}

	return $classification;
}

function cbint_build_cloudbeds_reservation_attempt_diagnostics( array $booking_payload = [], array $cloudbeds_payload = [], $response = null, array $context = [] ) {
	$booking         = cbint_build_canonical_booking_payload( $booking_payload );
	$validation_issues = cbint_get_canonical_booking_validation_issues( $booking );
	$payload         = ! empty( $cloudbeds_payload ) ? $cloudbeds_payload : cbint_build_cloudbeds_reservation_payload( $booking );
	$payload_issues  = cbint_get_cloudbeds_reservation_payload_contract_issues( $booking, $payload );
	$was_confirmed   = is_array( $response ) && ! empty( $response['reservationID'] );
	$result          = $response === null ? 'attempted' : ( $was_confirmed ? 'confirmed' : 'failed' );
	$classification  = $was_confirmed
		? [
			'code'                    => 'confirmed',
			'label'                   => 'Reservation confirmed',
			'is_payload_related'      => false,
			'is_availability_related' => false,
			'payload_issue_count'     => count( $payload_issues ),
			'response_message'        => '',
		]
		: cbint_classify_cloudbeds_reservation_failure( $payload_issues, $response );

	return [
		'schema'                   => 'cbint.reservation_attempt.v1',
		'booking_schema'           => $booking['schema'] ?? cbint_get_canonical_booking_schema(),
		'serializer'               => 'cloudbeds.postReservation.v1.3',
		'result'                   => $result,
		'context'                  => [
			'attempt'        => isset( $context['attempt'] ) ? (int) $context['attempt'] : 0,
			'transaction_id' => isset( $context['transaction_id'] ) ? (int) $context['transaction_id'] : 0,
			'post_id'        => isset( $context['post_id'] ) ? (int) $context['post_id'] : 0,
			'event_source'   => sanitize_key( (string) ( $context['event_source'] ?? '' ) ),
		],
		'canonical_booking_summary' => cbint_build_canonical_booking_summary( $booking ),
		'request'                  => [
			'contract'       => 'postReservation',
			'validation_issues' => $validation_issues,
			'payload_issues' => $payload_issues,
			'payload'        => $payload,
		],
		'response'                 => $response,
		'classification'           => $classification,
	];
}
