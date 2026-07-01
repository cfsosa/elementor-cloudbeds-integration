<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_cloudbeds_post_reservation( $post_id, array $booking ) {
	$response = cbint_get_reservation_service()->post_reservation( $post_id, $booking );

	if ( is_wp_error( $response ) ) {
		$error = $response;

		return [
			'error' => $error->get_error_message(),
		];
	}

	return $response;
}

function cbint_parse_prepare_bold_checkout_request( array $request = [] ) {
	$requested_post_id = isset( $request['postid'] ) ? (int) $request['postid'] : 0;
	$source            = cbint_get_booking_source_for_runtime( $requested_post_id, $request );
	$source_post_id    = (int) ( $source['post_id'] ?? $requested_post_id );
	$currency          = isset( $request['currency'] ) ? $request['currency'] : 'COP';
	$current_url       = isset( $request['current_url'] ) ? esc_url_raw( (string) $request['current_url'] ) : '';
	$booking           = [];

	if ( isset( $request['booking'] ) ) {
		$raw_booking = $request['booking'];
		$booking     = is_string( $raw_booking ) ? json_decode( $raw_booking, true ) : (array) $raw_booking;
	}

	if ( ! is_array( $booking ) ) {
		$booking = [];
	}

	$date_range = cbint_normalize_booking_date_range(
		sanitize_text_field( (string) ( $booking['startDate'] ?? ( $request['checkin'] ?? '' ) ) ),
		sanitize_text_field( (string) ( $booking['endDate'] ?? ( $request['checkout'] ?? '' ) ) )
	);

	return [
		'requested_post_id' => $requested_post_id,
		'post_id'           => $source_post_id,
		'currency'          => $currency,
		'current_url'       => $current_url,
		'booking'           => $booking,
		'checkin'           => $date_range['checkin'],
		'checkout'          => $date_range['checkout'],
		'source'            => $source,
	];
}

function cbint_normalize_checkout_invoice_collection( $items, array $defaults = [] ) {
	if ( ! is_array( $items ) ) {
		return [];
	}

	$normalized = [];

	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$normalized[] = wp_parse_args( $item, $defaults );
	}

	return $normalized;
}

function cbint_find_checkout_invoice_quantity( array $items, $room_id ) {
	$room_id = sanitize_text_field( (string) $room_id );

	if ( '' === $room_id ) {
		return 0;
	}

	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		if ( sanitize_text_field( (string) ( $item['roomID'] ?? '' ) ) !== $room_id ) {
			continue;
		}

		return max( 0, (int) ( $item['quantity'] ?? 0 ) );
	}

	return 0;
}

function cbint_extract_room_pricing_total( $pricing_response ) {
	if ( ! is_array( $pricing_response ) || empty( $pricing_response['data'] ) || ! is_array( $pricing_response['data'] ) ) {
		return null;
	}

	foreach ( $pricing_response['data'] as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		if ( isset( $item['totalRate'] ) ) {
			return cbint_normalize_payment_amount( $item['totalRate'] );
		}
	}

	return null;
}

function cbint_extract_booking_property_currency_code( array $hotel_details, $fallback = 'COP' ) {
	$fallback = cbint_normalize_payment_currency( $fallback );

	if ( empty( $hotel_details['data'] ) || ! is_array( $hotel_details['data'] ) ) {
		return $fallback;
	}

	foreach ( $hotel_details['data'] as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$currency = $item['propertyCurrency'] ?? [];

		if ( is_array( $currency ) ) {
			$code = sanitize_text_field( (string) ( $currency['code'] ?? $currency['currencyCode'] ?? '' ) );

			if ( '' !== $code ) {
				return cbint_normalize_payment_currency( $code );
			}
		}
	}

	return $fallback;
}

function cbint_calculate_server_side_booking_fees( array $fees, array $invoice_data, $subtotal, $checkin, $checkout ) {
	$rooms       = cbint_normalize_checkout_invoice_collection( $invoice_data['rooms'] ?? [], [ 'roomTypeID' => '', 'quantity' => 0 ] );
	$adults      = cbint_normalize_checkout_invoice_collection( $invoice_data['adults'] ?? [], [ 'roomID' => '', 'quantity' => 0 ] );
	$children    = cbint_normalize_checkout_invoice_collection( $invoice_data['children'] ?? [], [ 'roomID' => '', 'quantity' => 0 ] );
	$applied_fees = [];
	$total_fees   = 0.0;

	foreach ( $fees as $fee ) {
		if ( ! is_array( $fee ) || ! empty( $fee['isDeleted'] ) ) {
			continue;
		}

		$room_types = isset( $fee['roomTypes'] ) && is_array( $fee['roomTypes'] ) ? $fee['roomTypes'] : [];

		if ( empty( $room_types ) ) {
			continue;
		}

		$applies_to_room = false;

		foreach ( $rooms as $room ) {
			$room_type_id = sanitize_text_field( (string) ( $room['roomTypeID'] ?? '' ) );

			foreach ( $room_types as $room_type ) {
				if ( $room_type_id === sanitize_text_field( (string) ( $room_type['roomTypeID'] ?? '' ) ) ) {
					$applies_to_room = true;
					break 2;
				}
			}
		}

		if ( ! $applies_to_room ) {
			continue;
		}

		$amount    = (float) ( $fee['amount'] ?? 0 );
		$fee_value = 0.0;

		switch ( (string) ( $fee['amountType'] ?? '' ) ) {
			case 'fixed':
			case 'fixed_per_reservation':
				$fee_value = $amount;
				break;

			case 'fixed_per_accomodation':
				foreach ( $rooms as $room ) {
					$room_type_id = sanitize_text_field( (string) ( $room['roomTypeID'] ?? '' ) );
					$quantity     = max( 1, (int) ( $room['quantity'] ?? 1 ) );

					foreach ( $room_types as $room_type ) {
						if ( $room_type_id === sanitize_text_field( (string) ( $room_type['roomTypeID'] ?? '' ) ) ) {
							$fee_value += $amount * $quantity;
							break;
						}
					}
				}
				break;

			case 'fixed_per_person':
				$total_people = 0;

				foreach ( $adults as $adult ) {
					$total_people += max( 0, (int) ( $adult['quantity'] ?? 0 ) );
				}

				foreach ( $children as $child ) {
					$total_people += max( 0, (int) ( $child['quantity'] ?? 0 ) );
				}

				$fee_value = $total_people * $amount;
				break;

			case 'percentage':
				$fee_value = (float) $subtotal * ( $amount / 100 );
				break;
		}

		$fee_value = round( $fee_value, 2 );

		if ( $fee_value <= 0 ) {
			continue;
		}

		$applied_fees[] = [
			'name'       => sanitize_text_field( (string) ( $fee['name'] ?? '' ) ),
			'amountType' => sanitize_key( (string) ( $fee['amountType'] ?? '' ) ),
			'value'      => $fee_value,
			'checkin'    => sanitize_text_field( (string) $checkin ),
			'checkout'   => sanitize_text_field( (string) $checkout ),
		];
		$total_fees += $fee_value;
	}

	return [
		'applied_fees' => $applied_fees,
		'total_fees'   => round( $total_fees, 2 ),
	];
}

function cbint_verify_booking_checkout_pricing( array $source, array $booking, $fallback_currency = 'COP' ) {
	$property_id = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );
	$date_range  = cbint_normalize_booking_date_range(
		sanitize_text_field( (string) ( $booking['startDate'] ?? '' ) ),
		sanitize_text_field( (string) ( $booking['endDate'] ?? '' ) )
	);
	$invoice_data = [
		'rooms'    => cbint_normalize_checkout_invoice_collection( $booking['rooms'] ?? [], [ 'roomID' => '', 'roomTypeID' => '', 'rateID' => '', 'quantity' => 1 ] ),
		'adults'   => cbint_normalize_checkout_invoice_collection( $booking['adults'] ?? [], [ 'roomID' => '', 'quantity' => 0 ] ),
		'children' => cbint_normalize_checkout_invoice_collection( $booking['children'] ?? [], [ 'roomID' => '', 'quantity' => 0 ] ),
	];

	if ( '' === $property_id ) {
		return new WP_Error( 'cbint_missing_property', 'This booking source does not have a Cloudbeds property assigned.' );
	}

	if ( empty( $invoice_data['rooms'] ) ) {
		return new WP_Error( 'cbint_missing_selected_rooms', 'At least one room selection is required.' );
	}

	$subtotal = 0.0;

	foreach ( $invoice_data['rooms'] as $room ) {
		$room_type_id = sanitize_text_field( (string) ( $room['roomTypeID'] ?? '' ) );
		$rate_id      = sanitize_text_field( (string) ( $room['rateID'] ?? '' ) );
		$room_id      = sanitize_text_field( (string) ( $room['roomID'] ?? '' ) );
		$adults       = max( 1, cbint_find_checkout_invoice_quantity( $invoice_data['adults'], $room_id ) );
		$children     = max( 0, cbint_find_checkout_invoice_quantity( $invoice_data['children'], $room_id ) );

		if ( '' === $room_type_id || '' === $rate_id ) {
			return new WP_Error( 'cbint_invalid_room_selection', 'Each selected room must include a valid room type and rate.' );
		}

		$pricing = cbint_fetch_booking_room_pricing(
			$source,
			$room_type_id,
			$rate_id,
			$adults,
			$children,
			$date_range
		);

		if ( is_wp_error( $pricing ) ) {
			return $pricing;
		}

		$total_rate = cbint_extract_room_pricing_total( $pricing );

		if ( null === $total_rate ) {
			return new WP_Error( 'cbint_invalid_room_pricing_response', 'Cloudbeds did not return a valid room total for one of the selected rooms.' );
		}

		$subtotal += $total_rate;
	}

	$fees = cbint_fetch_booking_taxes_and_fees( $source );

	if ( is_wp_error( $fees ) ) {
		return $fees;
	}

	$fee_totals = cbint_calculate_server_side_booking_fees(
		$fees,
		$invoice_data,
		$subtotal,
		$date_range['checkin'],
		$date_range['checkout']
	);
	$currency = cbint_normalize_payment_currency( $fallback_currency );
	$details  = cbint_fetch_booking_hotel_details( $source );

	if ( ! is_wp_error( $details ) ) {
		$currency = cbint_extract_booking_property_currency_code( $details, $currency );
	}

	return [
		'subtotal'     => round( $subtotal, 2 ),
		'total_fees'   => (float) $fee_totals['total_fees'],
		'grand_total'  => round( $subtotal + (float) $fee_totals['total_fees'], 2 ),
		'applied_fees' => $fee_totals['applied_fees'],
		'currency'     => $currency,
		'date_range'   => $date_range,
	];
}

function cbint_prepare_single_booking_checkout( array $request = [] ) {
	$payload = cbint_parse_prepare_bold_checkout_request( $request );
	$source  = ! empty( $payload['source'] ) && is_array( $payload['source'] )
		? $payload['source']
		: cbint_get_booking_source( $payload['post_id'] );

	if ( empty( $source ) ) {
		return new WP_Error( 'cbint_invalid_booking_post', 'A valid booking post is required to prepare checkout.' );
	}

	$payload['booking']['startDate']  = $payload['checkin'];
	$payload['booking']['endDate']    = $payload['checkout'];
	$payload['booking']['propertyID'] = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );

	$verified_pricing = cbint_verify_booking_checkout_pricing( $source, $payload['booking'], $payload['currency'] );

	if ( is_wp_error( $verified_pricing ) ) {
		return $verified_pricing;
	}

	$prepared = cbint_prepare_bold_checkout_data(
		[
			'post_id'     => $payload['post_id'],
			'total'       => $verified_pricing['grand_total'],
			'currency'    => $verified_pricing['currency'],
			'current_url' => $payload['current_url'],
		]
	);

	if ( is_wp_error( $prepared ) ) {
		return $prepared;
	}

	$transaction_id = booking_save_transaction(
		[
			'post_id'                => $payload['post_id'],
			'status'                 => 'PENDING',
			'invoice'                => $prepared['reference_id'],
			'checkin'                => $payload['checkin'],
			'checkout'               => $payload['checkout'],
			'total'                  => $prepared['amount_value'],
			'payload'                => wp_json_encode(
				[
					'provider'           => $prepared['provider'],
					'environment'        => $prepared['environment'],
					'reference_id'       => $prepared['reference_id'],
					'merchant_reference' => $prepared['merchant_reference'],
					'order_id'           => $prepared['order_id'],
					'orderId'            => $prepared['order_id'],
					'amount'             => $prepared['amount'],
					'currency'           => $prepared['currency'],
					'redirection_url'    => $prepared['redirection_url'],
				]
			),
			'booking'                => wp_json_encode( $payload['booking'] ),
			'cloudbeds'              => 'not reserved',
			'payment_provider'       => 'bold',
			'payment_environment'    => $prepared['environment'],
			'reference_id'           => $prepared['reference_id'],
			'gateway_transaction_id' => '',
			'gateway_status'         => 'PENDING',
			'touchpoint'             => 'ajax.prepare_bold_checkout',
		]
	);

	$payment_context = cbint_build_payment_context(
		[
			'provider'               => 'bold',
			'environment'            => $prepared['environment'],
			'gateway_status'         => 'PENDING',
			'gateway_reference'      => $prepared['reference_id'],
			'gateway_transaction_id' => '',
			'gateway_payload'        => [
				'prepared' => true,
				'pricing'  => $verified_pricing,
			],
			'booking_payload'        => $payload['booking'],
			'cloudbeds_reference'    => 'not reserved',
			'touchpoint'             => 'ajax.prepare_bold_checkout',
		]
	);

	cbint_log_payment_event(
		$payment_context,
		[
			'transaction_id' => $transaction_id,
			'post_id'        => $payload['post_id'],
			'event_source'   => 'server',
			'event_type'     => 'checkout_prepared',
			'payload'        => [
				'reference_id'       => $prepared['reference_id'],
				'merchant_reference' => $prepared['merchant_reference'],
				'order_id'           => $prepared['order_id'],
				'amount'             => $prepared['amount'],
				'currency'           => $prepared['currency'],
				'pricing'            => $verified_pricing,
			],
		]
	);

	return [
		'transaction_id'     => $transaction_id,
		'reference_id'       => $prepared['reference_id'],
		'merchant_reference' => $prepared['merchant_reference'],
		'order_id'           => $prepared['order_id'],
		'checkout'           => [
			'apiKey'             => $prepared['api_key'],
			'amount'             => $prepared['amount'],
			'currency'           => $prepared['currency'],
			'referenceId'        => $prepared['reference_id'],
			'merchantReference'  => $prepared['merchant_reference'],
			'orderId'            => $prepared['order_id'],
			'redirectionUrl'     => $prepared['redirection_url'],
			'integritySignature' => $prepared['integrity_signature'],
		],
		'payment'            => cbint_get_payment_status_response( $payment_context ),
	];
}

function cbint_ajax_prepare_bold_checkout() {
	cbint_get_frontend_booking_controller()->handle_prepare_bold_checkout();
}
