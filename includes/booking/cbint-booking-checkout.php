<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_cloudbeds_post_reservation( $post_id, array $booking ) {
	$reservation_request = cbint_prepare_cloudbeds_reservation_submission( $booking );
	$booking_payload     = http_build_query( $reservation_request['payload'] );
	$token           = cb_get_token( $post_id );
	$headers         = [
		'accept: application/json',
		'authorization: Bearer ' . $token,
		'content-type: application/x-www-form-urlencoded',
	];
	$response        = cbint_execute_booking_api_request(
		'https://api.cloudbeds.com/api/v1.3/postReservation',
		$headers,
		'POST',
		$booking_payload
	);

	if ( is_wp_error( $response ) ) {
		return [
			'error' => $response->get_error_message(),
		];
	}

	return $response;
}

function cbint_parse_prepare_bold_checkout_request( array $request = [] ) {
	$requested_post_id = isset( $request['postid'] ) ? (int) $request['postid'] : 0;
	$total             = isset( $request['total'] ) ? $request['total'] : 0;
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

	$booking  = cbint_build_canonical_booking_payload( $booking );
	$booking_source_post_id = (int) ( $booking['source']['booking_source_post_id'] ?? 0 );
	$runtime_post_id        = $booking_source_post_id > 0 ? $booking_source_post_id : $requested_post_id;
	$source                 = cbint_get_booking_source_for_runtime(
		$runtime_post_id,
		array_merge(
			$request,
			[
				'postid' => $runtime_post_id,
			]
		)
	);
	$source_post_id = (int) ( $source['post_id'] ?? $runtime_post_id );
	$booking        = cbint_apply_canonical_booking_source_fallbacks( $booking, $source );
	$checkin  = sanitize_text_field( (string) ( $booking['stay']['start_date'] ?? ( $request['checkin'] ?? '' ) ) );
	$checkout = sanitize_text_field( (string) ( $booking['stay']['end_date'] ?? ( $request['checkout'] ?? '' ) ) );

	if ( $checkin === '' ) {
		$checkin = wp_date( 'Y-m-d' );
	}

	if ( $checkout === '' ) {
		$checkout = wp_date( 'Y-m-d', strtotime( '+1 day', strtotime( $checkin ) ) );
	}

	return [
		'requested_post_id' => $requested_post_id,
		'post_id'           => $source_post_id,
		'total'             => $total,
		'currency'          => $currency,
		'current_url'       => $current_url,
		'booking'           => $booking,
		'checkin'           => $checkin,
		'checkout'          => $checkout,
	];
}

function cbint_prepare_single_booking_checkout( array $request = [] ) {
	$payload = cbint_parse_prepare_bold_checkout_request( $request );
	$source  = cbint_get_booking_source( $payload['post_id'] );

	if ( empty( $source ) ) {
		return new WP_Error( 'cbint_invalid_booking_post', 'A valid booking post is required to prepare checkout.' );
	}

	$payload['booking'] = cbint_apply_canonical_booking_source_fallbacks( $payload['booking'], $source );
	$validation_issues  = cbint_get_canonical_booking_validation_issues( $payload['booking'] );

	if ( ! empty( $validation_issues ) ) {
		return new WP_Error(
			'cbint_invalid_booking_payload',
			cbint_get_canonical_booking_validation_message( $validation_issues ),
			[
				'validation_issues' => $validation_issues,
			]
		);
	}

	$prepared = cbint_prepare_bold_checkout_data(
		[
			'post_id'     => $payload['post_id'],
			'total'       => $payload['total'],
			'currency'    => $payload['currency'],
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
	$response = cbint_prepare_single_booking_checkout( wp_unslash( $_POST ) );

	if ( is_wp_error( $response ) ) {
		wp_send_json_error(
			[
				'code'    => $response->get_error_code(),
				'message' => $response->get_error_message(),
			],
			400
		);
	}

	wp_send_json_success( $response );
}
