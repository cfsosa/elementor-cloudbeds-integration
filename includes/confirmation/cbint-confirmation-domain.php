<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_get_confirmation_reference_from_request() {
	$params = wp_unslash( $_GET );

	return cbint_get_canonical_reference(
		[
			$params['cbint-payment-reference'] ?? '',
			$params['reference_id'] ?? '',
			$params['reference'] ?? '',
			$params['order_id'] ?? '',
			$params['orderId'] ?? '',
			$params['bold-order-id'] ?? '',
			$params['bold_order_id'] ?? '',
		]
	);
}

function cbint_get_confirmation_sync_status() {
	$params = wp_unslash( $_GET );
	$status = sanitize_key( $params['cbint-sync-status'] ?? '' );

	return in_array( $status, [ 'synced', 'error' ], true ) ? $status : '';
}

function cbint_find_latest_transaction_by_reference( $reference_id ) {
	global $wpdb;

	$reference_id = cbint_get_canonical_reference( [ $reference_id ] );

	if ( $reference_id === '' ) {
		return null;
	}

	cbint_ensure_payment_storage_schema();

	$table = $wpdb->prefix . 'booking_transactions';

	return $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM $table WHERE reference_id = %s OR invoice = %s ORDER BY id DESC LIMIT 1",
			$reference_id,
			$reference_id
		)
	);
}

function cbint_get_confirmation_reservation_id( $transaction ) {
	if ( ! $transaction ) {
		return '';
	}

	if ( ! empty( $transaction->reservation_id ) ) {
		return (string) $transaction->reservation_id;
	}

	if ( ! empty( $transaction->cloudbeds ) && cbint_normalize_reservation_state( $transaction->cloudbeds ) === 'confirmed' ) {
		return (string) $transaction->cloudbeds;
	}

	return '';
}

function cbint_build_confirmation_payment_context( $transaction ) {
	if ( ! $transaction ) {
		return [];
	}

	$payload = ! empty( $transaction->payload ) ? json_decode( (string) $transaction->payload, true ) : [];
	$booking = ! empty( $transaction->booking ) ? json_decode( (string) $transaction->booking, true ) : [];

	$context = cbint_build_payment_context(
		[
			'provider'               => $transaction->payment_provider ?: 'legacy_gateway',
			'environment'            => $transaction->payment_environment ?: 'legacy',
			'gateway_status'         => $transaction->gateway_status ?: $transaction->status,
			'gateway_reference'      => $transaction->reference_id ?: $transaction->invoice,
			'gateway_transaction_id' => $transaction->gateway_transaction_id ?: '',
			'gateway_payload'        => is_array( $payload ) ? $payload : [],
			'booking_payload'        => is_array( $booking ) ? $booking : [],
			'cloudbeds_reference'    => cbint_get_confirmation_reservation_id( $transaction ),
			'retry_count'            => isset( $transaction->retry_count ) ? (int) $transaction->retry_count : 0,
			'retry_after'            => $transaction->retry_after ?? null,
			'last_retry_at'          => $transaction->last_retry_at ?? null,
			'last_status_check_at'   => $transaction->last_status_check_at ?? null,
			'touchpoint'             => 'frontend.confirmation',
		]
	);

	if ( ! empty( $transaction->internal_status ) ) {
		$context['payment_state'] = sanitize_key( (string) $transaction->internal_status );
	}

	if ( ! empty( $transaction->reservation_status ) ) {
		$context['reservation_state'] = sanitize_key( (string) $transaction->reservation_status );
	}

	if ( cbint_get_confirmation_reservation_id( $transaction ) !== '' ) {
		$context['reservation_state'] = 'confirmed';
	}

	return $context;
}

function cbint_get_confirmation_guest_counts( array $booking_payload ) {
	$invoice_data = isset( $booking_payload['invoiceData'] ) && is_array( $booking_payload['invoiceData'] )
		? $booking_payload['invoiceData']
		: [];
	$adult_rows   = isset( $invoice_data['adults'] ) && is_array( $invoice_data['adults'] ) ? $invoice_data['adults'] : [];
	$child_rows   = isset( $invoice_data['children'] ) && is_array( $invoice_data['children'] ) ? $invoice_data['children'] : [];
	$adult_count  = 0;
	$child_count  = 0;

	foreach ( $adult_rows as $row ) {
		$adult_count += isset( $row['quantity'] ) ? (int) $row['quantity'] : 0;
	}

	foreach ( $child_rows as $row ) {
		$child_count += isset( $row['quantity'] ) ? (int) $row['quantity'] : 0;
	}

	return [
		'adults'   => $adult_count,
		'children' => $child_count,
		'total'    => $adult_count + $child_count,
	];
}

function cbint_get_confirmation_room_summary( array $booking_payload ) {
	$invoice_data = isset( $booking_payload['invoiceData'] ) && is_array( $booking_payload['invoiceData'] )
		? $booking_payload['invoiceData']
		: [];
	$rooms        = isset( $invoice_data['rooms'] ) && is_array( $invoice_data['rooms'] ) ? $invoice_data['rooms'] : [];
	$summary      = [];

	foreach ( $rooms as $room ) {
		$room_name = trim( (string) ( $room['roomName'] ?? '' ) );

		if ( $room_name === '' ) {
			$room_name = 'Room';
		}

		if ( ! isset( $summary[ $room_name ] ) ) {
			$summary[ $room_name ] = 0;
		}

		$summary[ $room_name ] += isset( $room['quantity'] ) ? max( 1, (int) $room['quantity'] ) : 1;
	}

	$items = [];

	foreach ( $summary as $room_name => $quantity ) {
		$items[] = [
			'name'     => $room_name,
			'quantity' => $quantity,
		];
	}

	return $items;
}

function cbint_format_confirmation_amount( $amount, $currency ) {
	$currency = strtoupper( trim( (string) $currency ) );
	$amount   = (float) $amount;

	if ( $currency === '' ) {
		return number_format( $amount, 2 );
	}

	$decimals = $currency === 'COP' ? 0 : 2;

	return sprintf( '%s %s', $currency, number_format( $amount, $decimals ) );
}

function cbint_format_confirmation_date( $date_string ) {
	$timestamp = strtotime( (string) $date_string );

	if ( ! $timestamp ) {
		return '';
	}

	return wp_date( 'F j, Y', $timestamp );
}

function cbint_get_confirmation_nights( $checkin, $checkout ) {
	$checkin_timestamp  = strtotime( (string) $checkin );
	$checkout_timestamp = strtotime( (string) $checkout );

	if ( ! $checkin_timestamp || ! $checkout_timestamp || $checkout_timestamp <= $checkin_timestamp ) {
		return 0;
	}

	return (int) round( ( $checkout_timestamp - $checkin_timestamp ) / DAY_IN_SECONDS );
}

function cbint_get_confirmation_descriptor( $payment_state, $reservation_state, $sync_status = '' ) {
	$payment_state     = sanitize_key( (string) $payment_state );
	$reservation_state = sanitize_key( (string) $reservation_state );
	$is_sync_error     = $sync_status === 'error';

	if ( $payment_state === 'approved' && $reservation_state === 'confirmed' ) {
		$note = $is_sync_error
			? 'Your payment and reservation look confirmed. If anything in the details below seems incomplete, please use your booking reference when contacting us.'
			: 'Your payment was approved and your reservation is already confirmed in Cloudbeds.';

		return [
			'tone'    => 'success',
			'eyebrow' => 'Booking status',
			'title'   => 'Your reservation is confirmed',
			'message' => 'Everything is in place. Keep this page or your confirmation email handy for your arrival.',
			'note'    => $note,
			'steps'   => [
				'Watch for your confirmation email with the final stay details.',
				'Keep your booking reference available in case you need support before arrival.',
				'If you have special requests, contact the property directly and mention your reservation ID.',
			],
		];
	}

	if ( $payment_state === 'approved' && in_array( $reservation_state, [ 'pending', 'processing' ], true ) ) {
		return [
			'tone'    => 'warning',
			'eyebrow' => 'Booking status',
			'title'   => 'Payment received, reservation confirmation in progress',
			'message' => 'Your payment was approved. We are still finishing the reservation in Cloudbeds.',
			'note'    => 'This usually resolves automatically. If you do not receive a confirmation soon, contact us with the payment reference shown below.',
			'steps'   => [
				'Give the system a little time to finish the reservation handoff.',
				'Check your email for the final reservation confirmation.',
				'If you need immediate help, share your payment reference with support.',
			],
		];
	}

	if ( $payment_state === 'approved' && $reservation_state === 'failed' ) {
		return [
			'tone'    => 'danger',
			'eyebrow' => 'Booking status',
			'title'   => 'Payment received, but your booking needs attention',
			'message' => 'We received your payment, but we could not automatically confirm the reservation yet.',
			'note'    => 'Please contact us with the payment reference below so we can resolve this quickly.',
			'steps'   => [
				'Do not make a second payment until the first one is reviewed.',
				'Contact support and provide the payment reference from this page.',
				'Keep an eye on your email in case our team reaches out with an update.',
			],
		];
	}

	if ( in_array( $payment_state, [ 'checkout_pending', 'created', 'unknown' ], true ) ) {
		return [
			'tone'    => 'warning',
			'eyebrow' => 'Booking status',
			'title'   => 'We are still verifying your payment',
			'message' => 'Your checkout was started, but the final payment result is still being confirmed.',
			'note'    => 'If you just completed payment, this page may update after the gateway finishes syncing.',
			'steps'   => [
				'Wait a moment and refresh this page if needed.',
				'Check your email or bank notification for the latest payment result.',
				'If the status does not change, contact support with your payment reference.',
			],
		];
	}

	if ( in_array( $payment_state, [ 'declined', 'failed', 'expired', 'reversed' ], true ) || $reservation_state === 'not_required' ) {
		return [
			'tone'    => 'danger',
			'eyebrow' => 'Booking status',
			'title'   => 'Your booking was not completed',
			'message' => 'We could not confirm a reservation because the payment did not complete successfully.',
			'note'    => 'You can try again from the booking page or contact us if you believe the payment should have gone through.',
			'steps'   => [
				'Return to the booking page to start a new checkout if you still want to reserve.',
				'Use the reference below if you need help reviewing what happened.',
				'Check with your payment provider if funds were held or reversed.',
			],
		];
	}

	return [
		'tone'    => 'warning',
		'eyebrow' => 'Booking status',
		'title'   => 'We are reviewing your booking',
		'message' => 'Your payment or reservation information is still being reconciled.',
		'note'    => 'Please keep your reference handy and contact us if you need a manual update.',
		'steps'   => [
			'Check back shortly for the latest status.',
			'Look for follow-up emails from the property or payments team.',
			'Share your payment reference if you need support.',
		],
	];
}

function cbint_build_confirmation_view_model() {
	$reference_id = cbint_get_confirmation_reference_from_request();
	$sync_status  = cbint_get_confirmation_sync_status();
	$transaction  = cbint_find_latest_transaction_by_reference( $reference_id );
	$params       = wp_unslash( $_GET );

	if ( ! $transaction ) {
		$payment_state     = sanitize_key( $params['cbint-payment-state'] ?? 'unknown' );
		$reservation_state = sanitize_key( $params['cbint-reservation-state'] ?? 'pending' );

		if ( $reference_id === '' ) {
			$descriptor = [
				'tone'    => 'warning',
				'eyebrow' => 'Booking status',
				'title'   => 'We could not find a booking reference yet',
				'message' => 'This page is ready to show your booking details once you return from checkout.',
				'note'    => 'If you already completed payment, come back using the confirmation link or check your email for the latest update.',
				'steps'   => [
					'Complete checkout first so a payment reference is attached to this page.',
					'After payment, return here from the gateway confirmation screen.',
					'If you expected booking details already, contact support and mention the guest name used at checkout.',
				],
			];
		} else {
			$descriptor = cbint_get_confirmation_descriptor( $payment_state, $reservation_state, $sync_status );
			$descriptor['note'] = 'We found the payment reference, but the full booking details are still syncing. If this does not update soon, contact support with the reference below.';
		}

		return [
			'transaction'             => null,
			'reference_id'            => $reference_id,
			'payment_state'           => $payment_state,
			'reservation_state'       => $reservation_state,
			'gateway_status'          => '',
			'reservation_id'          => '',
			'descriptor'              => $descriptor,
			'property_name'           => '',
			'guest_name'              => '',
			'guest_email'             => '',
			'checkin_label'           => '',
			'checkout_label'          => '',
			'nights'                  => 0,
			'guest_count_label'       => '',
			'total_label'             => '',
			'rooms'                   => [],
			'booking_url'             => '',
			'sync_status'             => $sync_status,
			'last_status_check'       => '',
			'last_reservation_error'  => '',
		];
	}

	$payment_context = cbint_build_confirmation_payment_context( $transaction );
	$booking_payload = ! empty( $transaction->booking ) ? json_decode( (string) $transaction->booking, true ) : [];
	$gateway_payload = ! empty( $transaction->payload ) ? json_decode( (string) $transaction->payload, true ) : [];

	if ( ! is_array( $booking_payload ) ) {
		$booking_payload = [];
	}

	if ( ! is_array( $gateway_payload ) ) {
		$gateway_payload = [];
	}

	$reservation_id    = cbint_get_confirmation_reservation_id( $transaction );
	$property_name     = $transaction->post_id ? get_the_title( (int) $transaction->post_id ) : '';
	$guest_counts      = cbint_get_confirmation_guest_counts( $booking_payload );
	$rooms             = cbint_get_confirmation_room_summary( $booking_payload );
	$guest_name        = trim( implode( ' ', array_filter( [ $booking_payload['guestFirstName'] ?? '', $booking_payload['guestLastName'] ?? '' ] ) ) );
	$currency          = $gateway_payload['currency'] ?? '';
	$nights            = cbint_get_confirmation_nights( $transaction->checkin ?? '', $transaction->checkout ?? '' );
	$payment_state     = $payment_context['payment_state'] ?? 'unknown';
	$reservation_state = $payment_context['reservation_state'] ?? 'pending';
	$descriptor        = cbint_get_confirmation_descriptor( $payment_state, $reservation_state, $sync_status );
	$guest_count_parts = [];

	if ( $guest_counts['adults'] > 0 ) {
		$guest_count_parts[] = sprintf( _n( '%d adult', '%d adults', $guest_counts['adults'], 'cbint' ), $guest_counts['adults'] );
	}

	if ( $guest_counts['children'] > 0 ) {
		$guest_count_parts[] = sprintf( _n( '%d child', '%d children', $guest_counts['children'], 'cbint' ), $guest_counts['children'] );
	}

	return [
		'transaction'            => $transaction,
		'reference_id'           => $transaction->reference_id ?: $transaction->invoice,
		'payment_state'          => $payment_state,
		'reservation_state'      => $reservation_state,
		'gateway_status'         => $transaction->gateway_status ?: $transaction->status,
		'reservation_id'         => $reservation_id,
		'descriptor'             => $descriptor,
		'property_name'          => $property_name,
		'guest_name'             => $guest_name,
		'guest_email'            => $booking_payload['guestEmail'] ?? '',
		'checkin_label'          => cbint_format_confirmation_date( $transaction->checkin ?? '' ),
		'checkout_label'         => cbint_format_confirmation_date( $transaction->checkout ?? '' ),
		'nights'                 => $nights,
		'guest_count_label'      => implode( ', ', $guest_count_parts ),
		'total_label'            => cbint_format_confirmation_amount( $transaction->total ?? 0, $currency ),
		'rooms'                  => $rooms,
		'booking_url'            => $transaction->post_id ? get_permalink( (int) $transaction->post_id ) : '',
		'sync_status'            => $sync_status,
		'last_status_check'      => ! empty( $transaction->last_status_check_at ) ? cbint_format_confirmation_date( $transaction->last_status_check_at ) : '',
		'last_reservation_error' => ! empty( $transaction->reservation_last_error ) ? (string) $transaction->reservation_last_error : '',
	];
}
