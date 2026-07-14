<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provider-neutral payment primitives used as a bridge while the legacy
 * gateway flow remains active. The checkout UX keeps working as-is, while the
 * backend gains a stable internal vocabulary for later provider migrations.
 */

function cbint_get_payment_touchpoints() {
	return [
		[
			'file'       => 'elementor-cloudbeds-integration.php',
			'type'       => 'server_checkout_preparation',
			'identifier' => 'prepare_bold_checkout',
		],
		[
			'file'       => 'elementor-cloudbeds-integration.php',
			'type'       => 'return_completion',
			'identifier' => 'cbint_handle_bold_return_completion',
		],
		[
			'file'       => 'elementor-cloudbeds-integration.php',
			'type'       => 'transaction_write',
			'identifier' => 'booking_save_transaction',
		],
		[
			'file'       => 'elementor-cloudbeds-integration.php',
			'type'       => 'webhook',
			'identifier' => 'payments/v1/bold/webhook',
		],
		[
			'file'       => 'elementor-cloudbeds-integration.php',
			'type'       => 'retry_job',
			'identifier' => 'my_payment_status_cron + my_check_payments_status',
		],
	];
}

function cbint_get_payment_providers() {
	return [
		'legacy_gateway' => [
			'label' => 'Legacy Gateway',
		],
		'bold' => [
			'label' => 'Bold',
		],
	];
}

function cbint_get_payment_environments() {
	return [
		'legacy',
		'test',
		'production',
	];
}

function cbint_get_payment_retry_defaults() {
	return [
		'stale_after_minutes' => 15,
		'max_attempts'        => 4,
	];
}

function cbint_get_retryable_payment_states() {
	return [
		'created',
		'checkout_pending',
		'unknown',
	];
}

function cbint_calculate_retry_after( $attempt_count, $from_time = null ) {
	$defaults      = cbint_get_payment_retry_defaults();
	$attempt_count = max( 1, (int) $attempt_count );
	$base_minutes  = max( 1, (int) $defaults['stale_after_minutes'] );
	$delay_minutes = $base_minutes * min( $attempt_count, (int) $defaults['max_attempts'] );
	$timestamp     = $from_time ? strtotime( (string) $from_time ) : current_time( 'timestamp' );

	if ( ! $timestamp ) {
		$timestamp = current_time( 'timestamp' );
	}

	return wp_date( 'Y-m-d H:i:s', $timestamp + ( $delay_minutes * MINUTE_IN_SECONDS ) );
}

function cbint_get_payment_states() {
	return [
		'created',
		'checkout_pending',
		'approved',
		'declined',
		'partially_approved',
		'expired',
		'reversed',
		'failed',
		'unknown',
	];
}

function cbint_get_payment_option( $key, $legacy_key = '' ) {
	$value = carbon_get_theme_option( $key );

	if ( $value !== null && $value !== '' ) {
		return $value;
	}

	if ( $legacy_key ) {
		return carbon_get_theme_option( $legacy_key );
	}

	return $value;
}

function cbint_get_active_payment_provider() {
	return sanitize_key( cbint_get_payment_option( 'payment_active_provider', '' ) ?: 'bold' );
}

function cbint_get_active_payment_environment() {
	$environment = sanitize_key( cbint_get_payment_option( 'payment_active_environment', '' ) ?: 'test' );

	return in_array( $environment, cbint_get_payment_environments(), true ) ? $environment : 'test';
}

function cbint_get_payment_config() {
	return [
		'active_provider'    => cbint_get_active_payment_provider(),
		'active_environment' => cbint_get_active_payment_environment(),
		'bold'               => [
			'test' => [
				'api_key'    => (string) cbint_get_payment_option( 'payment_bold_test_api_key', '' ),
				'secret_key' => (string) cbint_get_payment_option( 'payment_bold_test_secret_key', '' ),
			],
			'production' => [
				'api_key'    => (string) cbint_get_payment_option( 'payment_bold_production_api_key', '' ),
				'secret_key' => (string) cbint_get_payment_option( 'payment_bold_production_secret_key', '' ),
			],
		],
	];
}

function cbint_get_bold_credentials( $environment = null ) {
	$config = cbint_get_payment_config();
	$environment = $environment ? sanitize_key( $environment ) : $config['active_environment'];

	if ( ! isset( $config['bold'][ $environment ] ) ) {
		$environment = 'test';
	}

	return $config['bold'][ $environment ];
}

function cbint_get_bold_status_api_base_url() {
	return 'https://payments.api.bold.co/v2/payment-voucher/';
}

function cbint_get_bold_webhook_secret_keys() {
	$keys = [];

	foreach ( [ 'test', 'production' ] as $environment ) {
		$credentials = cbint_get_bold_credentials( $environment );

		if ( empty( $credentials['secret_key'] ) ) {
			continue;
		}

		$keys[ $environment ] = (string) $credentials['secret_key'];
	}

	return $keys;
}

function cbint_get_bold_completion_strategy( $environment ) {
	$environment = sanitize_key( $environment ?: cbint_get_active_payment_environment() );

	if ( $environment === 'production' ) {
		return [
			'environment'              => 'production',
			'label'                    => 'webhook_preferred',
			'preferred_source'         => 'webhook',
			'webhook_expected'         => true,
			'webhook_source_role'      => 'primary',
			'return_source_role'       => 'backup',
			'retry_source_role'        => 'fallback',
			'immediate_backup_source'  => 'return',
		];
	}

	if ( $environment === 'test' ) {
		return [
			'environment'              => 'test',
			'label'                    => 'return_primary',
			'preferred_source'         => 'return',
			'webhook_expected'         => false,
			'webhook_source_role'      => 'non_primary',
			'return_source_role'       => 'primary',
			'retry_source_role'        => 'fallback',
			'immediate_backup_source'  => '',
		];
	}

	return [
		'environment'              => $environment ?: 'legacy',
		'label'                    => 'legacy',
		'preferred_source'         => '',
		'webhook_expected'         => false,
		'webhook_source_role'      => 'unsupported',
		'return_source_role'       => 'unsupported',
		'retry_source_role'        => 'unsupported',
		'immediate_backup_source'  => '',
	];
}

function cbint_get_payment_completion_trace( $provider, $environment, $event_source = '' ) {
	$provider    = sanitize_key( $provider );
	$environment = sanitize_key( $environment ?: 'legacy' );
	$event_source = sanitize_key( $event_source );

	if ( $provider !== 'bold' ) {
		return [
			'provider'              => $provider ?: 'legacy_gateway',
			'environment'           => $environment,
			'strategy_label'        => 'legacy',
			'preferred_source'      => '',
			'webhook_expected'      => false,
			'current_source'        => $event_source,
			'current_source_role'   => $event_source === '' ? 'unspecified' : 'support',
			'immediate_backup_source'=> '',
		];
	}

	$strategy = cbint_get_bold_completion_strategy( $environment );
	$source_role_map = [
		'webhook'         => $strategy['webhook_source_role'],
		'webhook_pending' => $strategy['webhook_expected'] ? 'primary_waiting' : 'non_primary_waiting',
		'return'          => $strategy['return_source_role'],
		'cron'            => $strategy['retry_source_role'],
		'admin'           => 'manual',
		'transaction'     => 'setup',
		'server'          => 'setup',
		'system'          => 'support',
	];

	return [
		'provider'               => 'bold',
		'environment'            => $strategy['environment'],
		'strategy_label'         => $strategy['label'],
		'preferred_source'       => $strategy['preferred_source'],
		'webhook_expected'       => $strategy['webhook_expected'],
		'current_source'         => $event_source,
		'current_source_role'    => $event_source === '' ? 'unspecified' : ( $source_role_map[ $event_source ] ?? 'support' ),
		'immediate_backup_source'=> $strategy['immediate_backup_source'],
	];
}

function cbint_prepare_payment_event_payload( $payload, array $meta = [] ) {
	$prepared = [];

	foreach ( $meta as $key => $value ) {
		$prepared[ $key ] = $value;
	}

	if ( is_string( $payload ) ) {
		$prepared['payload_format'] = 'raw_string';
		$prepared['payload']        = $payload;

		return $prepared;
	}

	if ( is_array( $payload ) || is_object( $payload ) ) {
		$prepared['payload_format'] = 'structured';
		$prepared['payload']        = $payload;

		return $prepared;
	}

	$prepared['payload_format'] = 'scalar';
	$prepared['payload']        = $payload;

	return $prepared;
}

function cbint_generate_payment_reference_id() {
	return wp_generate_uuid4();
}

function cbint_get_booking_redirect_url( $post_id = 0, $fallback = '' ) {
	$post_id = (int) $post_id;

	if ( $post_id > 0 ) {
		$redirect_type = carbon_get_post_meta( $post_id, 'cbint_redirect_type' );

		if ( $redirect_type === 'page' ) {
			$page_id = (int) carbon_get_post_meta( $post_id, 'cbint_redirect_page' );

			if ( $page_id > 0 ) {
				$link = get_permalink( $page_id );

				if ( $link ) {
					return $link;
				}
			}
		}

		$custom_url = (string) carbon_get_post_meta( $post_id, 'cbint_redirect_url' );

		if ( $custom_url !== '' ) {
			return $custom_url;
		}
	}

	return $fallback;
}

function cbint_normalize_payment_currency( $currency ) {
	$currency = strtoupper( sanitize_text_field( (string) $currency ) );
	$allowed  = [ 'COP', 'USD' ];

	if ( ! in_array( $currency, $allowed, true ) ) {
		return 'COP';
	}

	return $currency;
}

function cbint_normalize_payment_amount( $amount ) {
	if ( is_string( $amount ) ) {
		$amount = preg_replace( '/[^0-9.,-]/', '', $amount );
		$amount = str_replace( ',', '.', $amount );
	}

	$value = (float) $amount;

	return max( 0, round( $value, 2 ) );
}

function cbint_format_bold_amount( $amount ) {
	$normalized = number_format( cbint_normalize_payment_amount( $amount ), 2, '.', '' );

	return rtrim( rtrim( $normalized, '0' ), '.' );
}

function cbint_generate_bold_integrity_signature( $order_id, $amount, $currency, $secret_key ) {
	$order_id   = (string) $order_id;
	$amount     = cbint_format_bold_amount( $amount );
	$currency   = cbint_normalize_payment_currency( $currency );
	$secret_key = (string) $secret_key;

	return hash( 'sha256', "{$order_id}{$amount}{$currency}{$secret_key}" );
}

function cbint_normalize_reference_token( $value ) {
	$value = trim( (string) $value );

	if ( $value === '' ) {
		return '';
	}

	return sanitize_text_field( $value );
}

function cbint_get_canonical_reference( array $candidates ) {
	foreach ( $candidates as $candidate ) {
		$reference = cbint_normalize_reference_token( $candidate );

		if ( $reference !== '' ) {
			return $reference;
		}
	}

	return '';
}

function cbint_validate_bold_webhook_signature( $raw_body, $received_signature, $secret_key ) {
	$raw_body           = (string) $raw_body;
	$received_signature = strtolower( trim( (string) $received_signature ) );
	$secret_key         = (string) $secret_key;

	if ( $raw_body === '' || $received_signature === '' || $secret_key === '' ) {
		return false;
	}

	$encoded_body = base64_encode( $raw_body );
	$calculated   = hash_hmac( 'sha256', $encoded_body, $secret_key );

	return hash_equals( $calculated, $received_signature );
}

function cbint_match_bold_webhook_environment( $raw_body, $received_signature ) {
	foreach ( cbint_get_bold_webhook_secret_keys() as $environment => $secret_key ) {
		if ( cbint_validate_bold_webhook_signature( $raw_body, $received_signature, $secret_key ) ) {
			return [
				'environment' => $environment,
				'secret_key'  => $secret_key,
			];
		}
	}

	return null;
}

function cbint_extract_bold_webhook_reference( array $payload ) {
	return cbint_get_canonical_reference( [
		$payload['data']['metadata']['reference'] ?? '',
		$payload['metadata']['reference'] ?? '',
		$payload['data']['reference_id'] ?? '',
		$payload['reference_id'] ?? '',
		$payload['data']['order_id'] ?? '',
		$payload['order_id'] ?? '',
		$payload['data']['orderId'] ?? '',
		$payload['orderId'] ?? '',
		$payload['subject'] ?? '',
	] );
}

function cbint_extract_bold_webhook_gateway_transaction_id( array $payload ) {
	if ( ! empty( $payload['data']['payment_id'] ) ) {
		return (string) $payload['data']['payment_id'];
	}

	if ( ! empty( $payload['subject'] ) ) {
		return (string) $payload['subject'];
	}

	return '';
}

function cbint_extract_bold_status_reference( array $payload ) {
	return cbint_get_canonical_reference( [
		$payload['reference_id'] ?? '',
		$payload['metadata']['reference'] ?? '',
		$payload['order_id'] ?? '',
		$payload['orderId'] ?? '',
	] );
}

function cbint_extract_bold_status_gateway_transaction_id( array $payload ) {
	if ( ! empty( $payload['transaction_id'] ) ) {
		return (string) $payload['transaction_id'];
	}

	return '';
}

function cbint_prepare_bold_checkout_data( array $args ) {
	$post_id         = isset( $args['post_id'] ) ? (int) $args['post_id'] : 0;
	$current_url     = isset( $args['current_url'] ) ? esc_url_raw( $args['current_url'] ) : '';
	$currency        = cbint_normalize_payment_currency( $args['currency'] ?? 'COP' );
	$amount_value    = cbint_normalize_payment_amount( $args['total'] ?? 0 );
	$amount          = cbint_format_bold_amount( $amount_value );
	$environment     = cbint_get_active_payment_environment();
	$credentials     = cbint_get_bold_credentials( $environment );
	$reference_id    = cbint_generate_payment_reference_id();
	$redirection_url = cbint_get_booking_redirect_url( $post_id, $current_url );

	if ( $amount_value <= 0 ) {
		return new WP_Error( 'cbint_invalid_amount', 'A payable amount greater than zero is required.' );
	}

	if ( empty( $credentials['api_key'] ) || empty( $credentials['secret_key'] ) ) {
		return new WP_Error( 'cbint_missing_bold_credentials', 'Bold credentials are not configured for the active environment.' );
	}

	$integrity_signature = cbint_generate_bold_integrity_signature(
		$reference_id,
		$amount,
		$currency,
		$credentials['secret_key']
	);

	return [
		'provider'           => 'bold',
		'environment'        => $environment,
		'reference_id'       => $reference_id,
		'merchant_reference' => $reference_id,
		'order_id'           => $reference_id,
		'amount'             => $amount,
		'amount_value'       => $amount_value,
		'currency'           => $currency,
		'api_key'            => (string) $credentials['api_key'],
		'integrity_signature'=> $integrity_signature,
		'redirection_url'    => $redirection_url,
	];
}

function cbint_extract_bold_return_reference( array $params = [] ) {
	if ( empty( $params ) ) {
		$params = wp_unslash( $_GET );
	}

	return cbint_get_canonical_reference( [
		$params['bold-order-id'] ?? '',
		$params['bold_order_id'] ?? '',
		$params['reference_id'] ?? '',
		$params['reference'] ?? '',
		$params['order_id'] ?? '',
		$params['orderId'] ?? '',
	] );
}

function cbint_extract_bold_return_status( array $params = [] ) {
	if ( empty( $params ) ) {
		$params = wp_unslash( $_GET );
	}

	$status = cbint_get_canonical_reference( [
		$params['bold-tx-status'] ?? '',
		$params['bold_tx_status'] ?? '',
		$params['tx_status'] ?? '',
		$params['transaction_status'] ?? '',
		$params['status'] ?? '',
	] );

	return cbint_normalize_gateway_status( $status );
}

function cbint_get_reservation_states() {
	return [
		'pending',
		'processing',
		'confirmed',
		'not_required',
		'failed',
	];
}

function cbint_normalize_gateway_status( $gateway_status ) {
	return strtoupper( trim( (string) $gateway_status ) );
}

function cbint_map_gateway_status_to_payment_state( $provider, $gateway_status ) {
	$provider = sanitize_key( $provider );
	$status   = cbint_normalize_gateway_status( $gateway_status );

	if ( $provider === 'bold' ) {
		switch ( $status ) {
			case 'SALE_APPROVED':
			case 'APPROVED':
				return 'approved';
			case 'SALE_REJECTED':
			case 'VOID_REJECTED':
			case 'REJECTED':
				return 'declined';
			case 'VOID_APPROVED':
			case 'VOIDED':
				return 'reversed';
			case 'FAILED':
				return 'failed';
			case 'PROCESSING':
			case 'PENDING':
			case 'NO_TRANSACTION_FOUND':
				return 'checkout_pending';
			case '':
				return 'created';
			default:
				return 'unknown';
		}
	}

	switch ( $status ) {
		case 'APPROVED':
			return 'approved';
		case 'PENDING':
			return 'checkout_pending';
		case 'REJECTED':
		case 'DECLINED':
			return 'declined';
		case 'APPROVED_PARTIAL':
			return 'partially_approved';
		case 'PARTIAL_EXPIRED':
			return 'expired';
		case 'REVERSE':
		case 'REVERSED':
			return 'reversed';
		case 'FAILED':
		case 'ERROR':
			return 'failed';
		case '':
			return 'created';
		default:
			if ( $provider === 'legacy_gateway' ) {
				return 'unknown';
			}

			return 'unknown';
	}
}

function cbint_normalize_reservation_state( $cloudbeds_reference ) {
	$reference = trim( (string) $cloudbeds_reference );

	if ( $reference === '' ) {
		return 'pending';
	}

	$pending_values = [
		'not reserved',
		'not_reserved',
		'pending',
	];

	if ( in_array( strtolower( $reference ), $pending_values, true ) ) {
		return 'pending';
	}

	return 'confirmed';
}

function cbint_map_gateway_status_to_reservation_state( $provider, $gateway_status, $cloudbeds_reference = '' ) {
	$payment_state = cbint_map_gateway_status_to_payment_state( $provider, $gateway_status );

	if ( $payment_state === 'approved' ) {
		return cbint_normalize_reservation_state( $cloudbeds_reference );
	}

	if ( $payment_state === 'partially_approved' ) {
		return 'pending';
	}

	if ( in_array( $payment_state, [ 'declined', 'expired', 'reversed', 'failed' ], true ) ) {
		return 'not_required';
	}

	return 'pending';
}

function cbint_build_payment_context( array $args = [] ) {
	$defaults = [
		'provider'            => 'legacy_gateway',
		'environment'         => 'legacy',
		'gateway_status'      => '',
		'gateway_reference'   => '',
		'gateway_transaction_id' => '',
		'gateway_payload'     => [],
		'booking_payload'     => [],
		'cloudbeds_reference' => '',
		'retry_count'         => 0,
		'retry_after'         => null,
		'last_retry_at'       => null,
		'last_status_check_at' => null,
		'touchpoint'          => '',
	];

	$context = wp_parse_args( $args, $defaults );

	$context['provider']             = sanitize_key( $context['provider'] );
	$context['environment']          = sanitize_key( $context['environment'] ?: 'legacy' );
	$context['gateway_status']       = cbint_normalize_gateway_status( $context['gateway_status'] );
	$context['gateway_reference']    = (string) $context['gateway_reference'];
	$context['gateway_transaction_id'] = (string) $context['gateway_transaction_id'];
	$context['retry_count']          = max( 0, (int) $context['retry_count'] );
	$context['payment_state']        = cbint_map_gateway_status_to_payment_state( $context['provider'], $context['gateway_status'] );
	$context['reservation_state']    = cbint_map_gateway_status_to_reservation_state(
		$context['provider'],
		$context['gateway_status'],
		$context['cloudbeds_reference']
	);
	$context['completion_strategy']  = cbint_get_payment_completion_trace( $context['provider'], $context['environment'] );
	$context['touchpoints_snapshot'] = cbint_get_payment_touchpoints();

	return $context;
}

function cbint_payment_requires_reservation( array $payment_context ) {
	return $payment_context['payment_state'] === 'approved'
		&& $payment_context['reservation_state'] === 'pending';
}

function cbint_get_payment_status_response( array $payment_context ) {
	return [
		'provider'          => $payment_context['provider'],
		'environment'       => $payment_context['environment'],
		'gateway_status'    => $payment_context['gateway_status'],
		'payment_state'     => $payment_context['payment_state'],
		'reservation_state' => $payment_context['reservation_state'],
		'reference'         => $payment_context['gateway_reference'],
		'gateway_transaction_id' => $payment_context['gateway_transaction_id'],
		'retry_count'       => $payment_context['retry_count'],
		'touchpoint'        => $payment_context['touchpoint'],
		'completion_strategy' => $payment_context['completion_strategy'] ?? [],
	];
}

function cbint_get_transactions_schema() {
	return [
		'id'                   => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
		'post_id'              => 'BIGINT UNSIGNED NOT NULL',
		'status'               => 'VARCHAR(20) NOT NULL',
		'checkin'              => 'DATE NOT NULL',
		'checkout'             => 'DATE NOT NULL',
		'total'                => 'DECIMAL(12,2) NOT NULL',
		'cloudbeds'            => 'VARCHAR(200) NOT NULL',
		'invoice'              => 'VARCHAR(200) NOT NULL',
		'payload'              => 'LONGTEXT NULL',
		'booking'              => 'LONGTEXT NULL',
		'payment_provider'     => "VARCHAR(50) NOT NULL DEFAULT 'legacy_gateway'",
		'payment_environment'  => "VARCHAR(20) NOT NULL DEFAULT 'legacy'",
		'reference_id'         => 'VARCHAR(191) NULL',
		'gateway_transaction_id' => 'VARCHAR(191) NULL',
		'internal_status'      => "VARCHAR(50) NOT NULL DEFAULT 'unknown'",
		'gateway_status'       => 'VARCHAR(50) NULL',
		'reservation_id'       => 'VARCHAR(191) NULL',
		'reservation_status'   => "VARCHAR(50) NOT NULL DEFAULT 'pending'",
		'reservation_attempt_count' => 'INT UNSIGNED NOT NULL DEFAULT 0',
		'reservation_last_attempt_at' => 'DATETIME NULL',
		'reservation_last_error' => 'LONGTEXT NULL',
		'reservation_last_response' => 'LONGTEXT NULL',
		'retry_count'          => 'INT UNSIGNED NOT NULL DEFAULT 0',
		'retry_after'          => 'DATETIME NULL',
		'last_retry_at'        => 'DATETIME NULL',
		'last_status_check_at' => 'DATETIME NULL',
		'raw_payload'          => 'LONGTEXT NULL',
		'created_at'           => 'DATETIME NOT NULL',
	];
}

function cbint_get_payment_events_schema() {
	return [
		'id'                     => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
		'transaction_id'         => 'BIGINT UNSIGNED NULL',
		'post_id'                => 'BIGINT UNSIGNED NULL',
		'payment_provider'       => "VARCHAR(50) NOT NULL DEFAULT 'legacy_gateway'",
		'payment_environment'    => "VARCHAR(20) NOT NULL DEFAULT 'legacy'",
		'reference_id'           => 'VARCHAR(191) NULL',
		'gateway_transaction_id' => 'VARCHAR(191) NULL',
		'internal_status'        => "VARCHAR(50) NOT NULL DEFAULT 'unknown'",
		'gateway_status'         => 'VARCHAR(50) NULL',
		'reservation_status'     => "VARCHAR(50) NOT NULL DEFAULT 'pending'",
		'event_source'           => 'VARCHAR(50) NOT NULL',
		'event_type'             => 'VARCHAR(50) NOT NULL',
		'payload'                => 'LONGTEXT NULL',
		'created_at'             => 'DATETIME NOT NULL',
	];
}

function cbint_format_datetime_or_null( $value ) {
	if ( empty( $value ) ) {
		return null;
	}

	if ( $value instanceof DateTimeInterface ) {
		return $value->format( 'Y-m-d H:i:s' );
	}

	$timestamp = strtotime( (string) $value );

	if ( ! $timestamp ) {
		return null;
	}

	return gmdate( 'Y-m-d H:i:s', $timestamp );
}

function cbint_prepare_transaction_record( array $data, array $payment_context ) {
	$payload = $data['payload'] ?? '';
	$booking = '';

	if ( is_array( $payload ) || is_object( $payload ) ) {
		$payload = wp_json_encode( $payload );
	}

	if ( array_key_exists( 'booking', $data ) ) {
		$booking = wp_json_encode( cbint_prepare_canonical_booking_storage_value( $data['booking'] ) );
	}

	$canonical_booking = $booking !== '' ? json_decode( $booking, true ) : [];

	$reservation_id = '';

	if ( ! empty( $data['reservation_id'] ) ) {
		$reservation_id = (string) $data['reservation_id'];
	} elseif ( ! empty( $data['cloudbeds'] ) && cbint_normalize_reservation_state( $data['cloudbeds'] ) === 'confirmed' ) {
		$reservation_id = (string) $data['cloudbeds'];
	}

	return [
		'post_id'                => isset( $data['post_id'] ) ? (int) $data['post_id'] : 0,
		'status'                 => (string) ( $data['status'] ?? $payment_context['gateway_status'] ?? '' ),
		'checkin'                => (string) ( $data['checkin'] ?? ( $canonical_booking['stay']['start_date'] ?? '' ) ),
		'checkout'               => (string) ( $data['checkout'] ?? ( $canonical_booking['stay']['end_date'] ?? '' ) ),
		'total'                  => isset( $data['total'] ) ? (float) $data['total'] : 0.0,
		'cloudbeds'              => (string) ( $data['cloudbeds'] ?? '' ),
		'invoice'                => (string) ( $data['invoice'] ?? $payment_context['gateway_reference'] ?? '' ),
		'payload'                => $payload,
		'booking'                => $booking,
		'payment_provider'       => (string) $payment_context['provider'],
		'payment_environment'    => (string) $payment_context['environment'],
		'reference_id'           => (string) $payment_context['gateway_reference'],
		'gateway_transaction_id' => (string) $payment_context['gateway_transaction_id'],
		'internal_status'        => (string) $payment_context['payment_state'],
		'gateway_status'         => (string) $payment_context['gateway_status'],
		'reservation_id'         => $reservation_id,
		'reservation_status'     => (string) $payment_context['reservation_state'],
		'reservation_attempt_count' => isset( $data['reservation_attempt_count'] ) ? (int) $data['reservation_attempt_count'] : 0,
		'reservation_last_attempt_at' => cbint_format_datetime_or_null( $data['reservation_last_attempt_at'] ?? null ),
		'reservation_last_error' => isset( $data['reservation_last_error'] ) ? (string) $data['reservation_last_error'] : '',
		'reservation_last_response' => isset( $data['reservation_last_response'] ) ? (string) $data['reservation_last_response'] : '',
		'retry_count'            => (int) $payment_context['retry_count'],
		'retry_after'            => cbint_format_datetime_or_null( $payment_context['retry_after'] ),
		'last_retry_at'          => cbint_format_datetime_or_null( $payment_context['last_retry_at'] ),
		'last_status_check_at'   => cbint_format_datetime_or_null( $payment_context['last_status_check_at'] ),
		'raw_payload'            => $payload,
		'created_at'             => (string) ( $data['created_at'] ?? current_time( 'mysql' ) ),
	];
}

function cbint_get_transaction_formats() {
	return [
		'%d',
		'%s',
		'%s',
		'%s',
		'%f',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
		'%d',
		'%s',
		'%s',
		'%s',
		'%d',
		'%s',
		'%s',
		'%s',
		'%s',
		'%s',
	];
}

function cbint_get_transaction_update_formats() {
	return [
		'%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s',
	];
}

function cbint_get_payment_event_formats() {
	return [
		'%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s',
	];
}

function cbint_build_payment_event_row( array $payment_context, array $args = [] ) {
	$defaults = [
		'transaction_id' => 0,
		'post_id'        => 0,
		'event_source'   => 'system',
		'event_type'     => 'status_sync',
		'payload'        => $payment_context['gateway_payload'] ?? [],
	];

	$args = wp_parse_args( $args, $defaults );
	$payload = $args['payload'];

	if ( is_array( $payload ) || is_object( $payload ) ) {
		$payload = wp_json_encode( $payload );
	}

	return [
		'transaction_id'         => (int) $args['transaction_id'],
		'post_id'                => (int) $args['post_id'],
		'payment_provider'       => (string) $payment_context['provider'],
		'payment_environment'    => (string) $payment_context['environment'],
		'reference_id'           => (string) $payment_context['gateway_reference'],
		'gateway_transaction_id' => (string) $payment_context['gateway_transaction_id'],
		'internal_status'        => (string) $payment_context['payment_state'],
		'gateway_status'         => (string) $payment_context['gateway_status'],
		'reservation_status'     => (string) $payment_context['reservation_state'],
		'event_source'           => (string) $args['event_source'],
		'event_type'             => (string) $args['event_type'],
		'payload'                => (string) $payload,
		'created_at'             => current_time( 'mysql' ),
	];
}

function cbint_find_transaction_by_reference( $reference_id, $provider = 'bold' ) {
	global $wpdb;

	$reference_id = cbint_get_canonical_reference( [ $reference_id ] );

	if ( $reference_id === '' ) {
		return null;
	}

	$table = $wpdb->prefix . 'booking_transactions';

	return $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM $table WHERE payment_provider = %s AND (reference_id = %s OR invoice = %s) ORDER BY id DESC LIMIT 1",
			sanitize_key( $provider ),
			$reference_id,
			$reference_id
		)
	);
}

function cbint_find_transaction_by_id( $transaction_id ) {
	global $wpdb;

	$transaction_id = (int) $transaction_id;

	if ( $transaction_id <= 0 ) {
		return null;
	}

	$table = $wpdb->prefix . 'booking_transactions';

	return $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM $table WHERE id = %d LIMIT 1",
			$transaction_id
		)
	);
}

function cbint_transaction_has_confirmed_reservation( $transaction ) {
	if ( ! $transaction ) {
		return false;
	}

	if ( ! empty( $transaction->reservation_status ) && $transaction->reservation_status === 'confirmed' ) {
		return true;
	}

	if ( ! empty( $transaction->reservation_id ) ) {
		return true;
	}

	return ! empty( $transaction->cloudbeds ) && cbint_normalize_reservation_state( $transaction->cloudbeds ) === 'confirmed';
}

function cbint_transaction_needs_reservation( $transaction, array $payment_context ) {
	if ( ! $transaction ) {
		return false;
	}

	if ( ! cbint_payment_requires_reservation( $payment_context ) ) {
		return false;
	}

	return ! cbint_transaction_has_confirmed_reservation( $transaction );
}

function cbint_is_duplicate_payment_event( $provider, $event_source, $reference_id, $payload_string, $event_type = '' ) {
	global $wpdb;

	$table = $wpdb->prefix . 'booking_payment_events';
	$provider = sanitize_key( $provider );
	$event_source = sanitize_text_field( $event_source );
	$reference_id = (string) $reference_id;
	$payload_string = (string) $payload_string;
	$event_type = sanitize_key( $event_type );

	if ( $event_type !== '' ) {
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM $table WHERE payment_provider = %s AND event_source = %s AND event_type = %s AND reference_id = %s AND payload = %s LIMIT 1",
				$provider,
				$event_source,
				$event_type,
				$reference_id,
				$payload_string
			)
		);
	} else {
		$existing = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT id FROM $table WHERE payment_provider = %s AND event_source = %s AND reference_id = %s AND payload = %s LIMIT 1",
				$provider,
				$event_source,
				$reference_id,
				$payload_string
			)
		);
	}

	return ! empty( $existing );
}

function cbint_build_bold_webhook_status_payload( array $payload ) {
	$reference_id = cbint_extract_bold_webhook_reference( $payload );

	return [
		'reference_id'    => $reference_id,
		'order_id'        => $reference_id,
		'orderId'         => $reference_id,
		'transaction_id'  => cbint_extract_bold_webhook_gateway_transaction_id( $payload ),
		'payment_status'  => $payload['type'] ?? '',
		'metadata'        => [
			'reference' => $reference_id,
		],
		'webhook_payload' => $payload,
	];
}

function cbint_build_bold_webhook_payment_context( array $payload, $environment ) {
	$status_payload          = cbint_build_bold_webhook_status_payload( $payload );
	$reference_id           = $status_payload['reference_id'];
	$gateway_transaction_id = $status_payload['transaction_id'];

	return cbint_build_payment_context( [
		'provider'               => 'bold',
		'environment'            => $environment,
		'gateway_status'         => $status_payload['payment_status'],
		'gateway_reference'      => $reference_id,
		'gateway_transaction_id' => $gateway_transaction_id,
		'gateway_payload'        => $status_payload,
		'touchpoint'             => 'rest.bold_webhook',
	] );
}

function cbint_build_bold_status_payment_context( array $payload, $environment, $reference_id ) {
	$reference_id = $reference_id ?: cbint_extract_bold_status_reference( $payload );

	return cbint_build_payment_context( [
		'provider'               => 'bold',
		'environment'            => $environment,
		'gateway_status'         => $payload['payment_status'] ?? '',
		'gateway_reference'      => $reference_id,
		'gateway_transaction_id' => cbint_extract_bold_status_gateway_transaction_id( $payload ),
		'gateway_payload'        => $payload,
		'touchpoint'             => 'cron.bold_status_retry',
	] );
}

function cbint_get_reservation_reference_fields( $transaction, array $payment_context ) {
	$reservation_id = '';

	if ( $transaction && ! empty( $transaction->reservation_id ) ) {
		$reservation_id = (string) $transaction->reservation_id;
	} elseif ( $transaction && ! empty( $transaction->cloudbeds ) && cbint_normalize_reservation_state( $transaction->cloudbeds ) === 'confirmed' ) {
		$reservation_id = (string) $transaction->cloudbeds;
	}

	$reservation_status = $reservation_id !== '' ? 'confirmed' : $payment_context['reservation_state'];

	if ( $transaction && ! empty( $transaction->reservation_status ) && $transaction->reservation_status === 'failed' && $reservation_id === '' ) {
		$reservation_status = 'failed';
	}

	return [
		'reservation_id'     => $reservation_id,
		'reservation_status' => $reservation_status,
	];
}
