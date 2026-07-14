<?php
/*
Plugin Name: Elementor Cloudbeds Integration
Description: Cloudbeds Integration for Booking post type
Version: 1.5.0
Author: Casacol
*/

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'after_setup_theme', 'cbint_load' );
function cbint_load() {
	require_once( 'vendor/autoload.php' );
	\Carbon_Fields\Carbon_Fields::boot();
}
require_once plugin_dir_path(__FILE__) . 'includes/cbint-posts.php';
require_once plugin_dir_path(__FILE__) . 'includes/cbint-options.php';
require_once plugin_dir_path(__FILE__) . 'includes/cbint-payments.php';
require_once plugin_dir_path(__FILE__) . 'includes/cbint-booking.php';
require_once plugin_dir_path(__FILE__) . 'includes/cbint-confirmation.php';
define( 'CBINT_PLUGIN_VERSION', '1.5.0' );
define( 'CBINT_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );



// cbint REGISTER STYLES AND SCRIPTS //////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////

add_action( 'wp_enqueue_scripts', 'cbint_engine_styles', 15 );
add_action( 'wp_enqueue_scripts', 'cbint_engine_scripts' );
add_action( 'admin_enqueue_scripts', 'cbint_engine_styles', 15 );
add_action( 'elementor/editor/after_enqueue_scripts', 'cbint_engine_scripts' );
add_action( 'admin_enqueue_scripts', 'cbint_engine_scripts' );

function cbint_engine_styles() {
	wp_register_style( 'cbint-styles', plugin_dir_url(__FILE__) . 'dist/bundle.css', [], CBINT_PLUGIN_VERSION );
	wp_enqueue_style( 'cbint-styles' );
}

function cbint_engine_scripts() {
	wp_register_script( 'cbint-scripts', plugin_dir_url(__FILE__) . 'dist/bundle.js', [ 'jquery' ], CBINT_PLUGIN_VERSION, true );
	wp_localize_script(
		'cbint-scripts',
		'cbint_runtime',
		[
			'ajax_url'    => admin_url( 'admin-ajax.php' ),
			'current_url' => home_url( add_query_arg( [] ) ),
		]
	);

	global $post;

	if ( ! $post || get_post_type( $post ) !== 'booking' ) {
		return;
	}

	wp_localize_script( 'cbint-scripts', 'ajax_cbint', cbint_get_booking_script_context( $post->ID ) );

	wp_enqueue_script( 'cbint-scripts' );
}


function cbint_engine_admin_scripts() {
	wp_register_script( 'cbint-admin-scripts', plugin_dir_url(__FILE__) . 'dist/bundle.js', [ 'jquery' ], CBINT_PLUGIN_VERSION, true );
	wp_enqueue_script( 'cbint-admin-scripts' );
}

function cbint_my_plugin_enqueue_styles() {
// Deregister Hello Elementor's CSS to ensure yours is prioritized
	wp_dequeue_style('hello-elementor');
	wp_deregister_style('hello-elementor');
	wp_dequeue_style('hello-elementor-theme-style');
	wp_deregister_style('hello-elementor-theme-style');
}
add_action('wp_enqueue_scripts', 'cbint_my_plugin_enqueue_styles', 20);


add_action( 'admin_enqueue_scripts', 'cbint_enqueue_admin_scripts' );
function cbint_enqueue_admin_scripts( $hook ) {

	if ( isset($_GET['page']) && (
		$_GET['page'] === 'booking-transactions' ||
		$_GET['page'] === 'crb_carbon_fields_container_payment_config.php'
	) ) {
		$handle = 'cbint-back';
		wp_enqueue_script(
			$handle,
			plugin_dir_url(__FILE__) . 'dist/back.js',
			['jquery'], 
			filemtime( plugin_dir_path(__FILE__) . 'dist/back.js' ),
			true
		);
		wp_localize_script(
			$handle,
			'ajax_cbint',
			[
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce'    => wp_create_nonce('cbint_nonce'),
				'foo'      => 'bar',
			]
		);
	}
}


add_action('elementor/elements/categories_registered', function($elements_manager) {
	$elements_manager->add_category(
		'cloudbeds_integration',
		[
			'title' => 'Cloudbeds Integration',
			'icon'  => 'fa fa-cloud',
		]
	);
});


// REGISTER DYNAMIC TAGS


// function register_random_number_dynamic_tag( $dynamic_tags_manager ) {

//     require_once plugin_dir_path(__FILE__) . 'includes/get-image-dynamic-tag.php';
//     $dynamic_tags_manager->register( new \Elementor_Dynamic_Tag_Selected_Agent_Image );

//     require_once plugin_dir_path(__FILE__) . 'includes/get-gallery-dynamic-tag.php';
//     $dynamic_tags_manager->register( new \Elementor_Dynamic_Tag_Property_Manager_Gallery );

// }
// add_action( 'elementor/dynamic_tags/register', 'register_random_number_dynamic_tag' );


// FUNCTIONS


function cloudbeds_post_reservation( $id, $booking ) {
	return cbint_cloudbeds_post_reservation( $id, (array) $booking );
}

function cbint_get_reservation_failure_message( $response ) {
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

	return 'Cloudbeds reservation was not confirmed.';
}

function cbint_submit_reservation_for_transaction( $transaction, array $payment_context, $event_source = 'system' ) {
	if ( ! $transaction ) {
		return [
			'status'  => 'missing_transaction',
			'message' => 'Transaction not found.',
		];
	}

	if ( ! cbint_transaction_needs_reservation( $transaction, $payment_context ) ) {
		$current_state = cbint_transaction_has_confirmed_reservation( $transaction ) ? 'confirmed' : ( $transaction->reservation_status ?: 'pending' );
		$response_context = $payment_context;
		$response_context['reservation_state'] = $current_state;

		return [
			'status'             => 'skipped',
			'reservation_status' => $current_state,
			'reservation_id'     => $transaction->reservation_id ?: $transaction->cloudbeds,
			'message'            => 'Reservation submission skipped because it is not required or already confirmed.',
			'payment_context'    => $response_context,
		];
	}

	$source_record      = cbint_get_booking_source( (int) $transaction->post_id );
	$booking_payload    = cbint_apply_canonical_booking_source_fallbacks(
		cbint_prepare_canonical_booking_storage_value( (string) $transaction->booking ),
		$source_record
	);
	$attempt_count      = (int) ( $transaction->reservation_attempt_count ?? 0 ) + 1;
	$attempted_at       = current_time( 'mysql' );
	$diagnostic_context = [
		'attempt'        => $attempt_count,
		'transaction_id' => (int) $transaction->id,
		'post_id'        => (int) $transaction->post_id,
		'event_source'   => $event_source,
	];
	$validation_issues = cbint_get_canonical_booking_validation_issues( $booking_payload );

	if ( empty( $booking_payload['rooms'] ) || ! empty( $validation_issues ) ) {
		$error_message = ! empty( $validation_issues )
			? cbint_get_canonical_booking_validation_message( $validation_issues )
			: 'Reservation payload is missing or invalid.';
		$diagnostics   = cbint_build_cloudbeds_reservation_attempt_diagnostics( $booking_payload, [], [ 'error' => $error_message ], $diagnostic_context );
		$response_context = $payment_context;
		$response_context['reservation_state'] = 'failed';

		cbint_update_transaction_payment_state( $transaction->id, $payment_context, [
			'booking'                     => $booking_payload,
			'reservation_status'          => 'failed',
			'reservation_attempt_count'   => $attempt_count,
			'reservation_last_attempt_at' => $attempted_at,
			'reservation_last_error'      => $error_message,
			'reservation_last_response'   => wp_json_encode( $diagnostics ),
		] );

		cbint_log_payment_event( $payment_context, [
			'transaction_id' => $transaction->id,
			'post_id'        => $transaction->post_id,
			'event_source'   => $event_source,
			'event_type'     => 'reservation_failed',
			'payload'        => [
				'error'       => $error_message,
				'attempt'     => $attempt_count,
				'diagnostics' => $diagnostics,
			],
		] );

		return [
			'status'             => 'failed',
			'reservation_status' => 'failed',
			'message'            => $error_message,
			'payment_context'    => $response_context,
		];
	}

	$reservation_request = cbint_prepare_cloudbeds_reservation_submission( $booking_payload );
	$booking_payload     = $reservation_request['canonical'];
	$cloudbeds_payload   = $reservation_request['payload'];
	$attempt_diagnostics = cbint_build_cloudbeds_reservation_attempt_diagnostics( $booking_payload, $cloudbeds_payload, null, $diagnostic_context );

	cbint_update_transaction_payment_state( $transaction->id, $payment_context, [
		'booking'                     => $booking_payload,
		'reservation_status'          => 'processing',
		'reservation_attempt_count'   => $attempt_count,
		'reservation_last_attempt_at' => $attempted_at,
		'reservation_last_error'      => '',
	] );

	cbint_log_payment_event( $payment_context, [
		'transaction_id' => $transaction->id,
		'post_id'        => $transaction->post_id,
			'event_source'   => $event_source,
			'event_type'     => 'reservation_attempted',
			'payload'        => [
				'attempt'        => $attempt_count,
				'booking_schema' => $booking_payload['schema'] ?? '',
				'diagnostics'    => $attempt_diagnostics,
				'reservation_payload' => $cloudbeds_payload,
			],
	] );

	$response = cloudbeds_post_reservation( $transaction->post_id, $booking_payload );

	if ( ! empty( $response['reservationID'] ) ) {
		$diagnostics = cbint_build_cloudbeds_reservation_attempt_diagnostics( $booking_payload, $cloudbeds_payload, $response, $diagnostic_context );
		$payment_context = cbint_build_payment_context( [
			'provider'               => $payment_context['provider'],
			'environment'            => $payment_context['environment'],
			'gateway_status'         => $payment_context['gateway_status'],
			'gateway_reference'      => $payment_context['gateway_reference'],
			'gateway_transaction_id' => $payment_context['gateway_transaction_id'],
			'gateway_payload'        => $payment_context['gateway_payload'],
			'booking_payload'        => $payment_context['booking_payload'],
			'cloudbeds_reference'    => $response['reservationID'],
			'retry_count'            => $payment_context['retry_count'],
			'retry_after'            => $payment_context['retry_after'],
			'last_retry_at'          => $payment_context['last_retry_at'],
			'last_status_check_at'   => $payment_context['last_status_check_at'],
			'touchpoint'             => $payment_context['touchpoint'],
		] );

		cbint_update_transaction_payment_state( $transaction->id, $payment_context, [
			'booking'                     => $booking_payload,
			'legacy_cloudbeds'           => $response['reservationID'],
			'reservation_id'             => $response['reservationID'],
			'reservation_status'         => 'confirmed',
			'reservation_attempt_count'  => $attempt_count,
			'reservation_last_attempt_at'=> $attempted_at,
			'reservation_last_error'     => '',
			'reservation_last_response'  => wp_json_encode( $diagnostics ),
		] );

		cbint_log_payment_event( $payment_context, [
			'transaction_id' => $transaction->id,
			'post_id'        => $transaction->post_id,
			'event_source'   => $event_source,
			'event_type'     => 'reservation_confirmed',
			'payload'        => $diagnostics,
		] );

		return [
			'status'             => 'confirmed',
			'reservation_status' => 'confirmed',
			'reservation_id'     => $response['reservationID'],
			'response'           => $response,
			'payment_context'    => $payment_context,
		];
	}

	$error_message = cbint_get_reservation_failure_message( $response );
	$diagnostics   = cbint_build_cloudbeds_reservation_attempt_diagnostics( $booking_payload, $cloudbeds_payload, $response, $diagnostic_context );
	$response_context = $payment_context;
	$response_context['reservation_state'] = 'failed';

	cbint_update_transaction_payment_state( $transaction->id, $payment_context, [
		'booking'                     => $booking_payload,
		'reservation_status'          => 'failed',
		'reservation_attempt_count'   => $attempt_count,
		'reservation_last_attempt_at' => $attempted_at,
		'reservation_last_error'      => $error_message,
		'reservation_last_response'   => wp_json_encode( $diagnostics ),
	] );

	cbint_log_payment_event( $payment_context, [
		'transaction_id' => $transaction->id,
			'post_id'        => $transaction->post_id,
			'event_source'   => $event_source,
			'event_type'     => 'reservation_failed',
			'payload'        => [
				'error'       => $error_message,
				'response'    => $response,
				'attempt'     => $attempt_count,
				'diagnostics' => $diagnostics,
			],
	] );

	return [
		'status'             => 'failed',
		'reservation_status' => 'failed',
		'message'            => $error_message,
		'response'           => $response,
		'payment_context'    => $response_context,
	];
}

function cbint_finalize_bold_transaction_by_reference( $reference_id, array $args = [] ) {
	$reference_id = cbint_get_canonical_reference( [ $reference_id ] );

	if ( $reference_id === '' ) {
		return [
			'status'  => 'missing_reference',
			'message' => 'Bold finalization requires a canonical reference.',
		];
	}

	$defaults = [
		'environment'         => '',
		'status_payload'      => null,
		'raw_payload'         => '',
		'transaction'         => null,
		'event_source'        => 'system',
		'event_type'          => 'status_sync',
		'touchpoint'          => 'service.bold_finalize',
		'status_override'     => '',
		'log_payload'         => null,
		'log_meta'            => [],
		'skip_duplicate_check' => false,
	];

	$args           = wp_parse_args( $args, $defaults );
	$event_source   = sanitize_key( $args['event_source'] ?: 'system' );
	$event_type     = sanitize_key( $args['event_type'] ?: 'status_sync' );
	$touchpoint     = sanitize_text_field( $args['touchpoint'] ?: 'service.bold_finalize' );
	$environment    = sanitize_key( $args['environment'] ?: '' );
	$raw_payload    = is_string( $args['raw_payload'] ) ? $args['raw_payload'] : '';
	$status_payload = is_array( $args['status_payload'] ) ? $args['status_payload'] : null;
	$transaction    = $args['transaction'];
	$log_payload    = $args['log_payload'];
	$log_meta       = is_array( $args['log_meta'] ) ? $args['log_meta'] : [];
	$status_override = cbint_normalize_gateway_status( $args['status_override'] ?? '' );
	$skip_duplicate_check = ! empty( $args['skip_duplicate_check'] );

	if ( ! $skip_duplicate_check && $raw_payload !== '' && cbint_is_duplicate_payment_event( 'bold', $event_source, $reference_id, $raw_payload, $event_type ) ) {
		return [
			'status'      => 'duplicate_ignored',
			'reference'   => $reference_id,
			'transaction' => $transaction,
		];
	}

	if ( ! $transaction ) {
		$transaction = cbint_find_transaction_by_reference( $reference_id, 'bold' );
	}

	if ( ! $transaction ) {
		return [
			'status'     => 'transaction_not_found',
			'reference'  => $reference_id,
			'message'    => 'No local Bold transaction matches the provided reference.',
		];
	}

	if ( $environment === '' ) {
		$environment = sanitize_key( $transaction->payment_environment ?: cbint_get_active_payment_environment() );
	}

	$status_checked_at = current_time( 'mysql' );
	$retry_count       = (int) $transaction->retry_count;
	$last_retry_at     = $transaction->last_retry_at ?: null;
	$retry_after       = $transaction->retry_after ?: null;
	$transaction_source  = cbint_get_booking_source( (int) $transaction->post_id );
	$transaction_booking = cbint_apply_canonical_booking_source_fallbacks(
		cbint_prepare_canonical_booking_storage_value( (string) $transaction->booking ),
		$transaction_source
	);

	if ( $event_source === 'cron' ) {
		$retry_count   += 1;
		$last_retry_at  = $status_checked_at;
		$retry_after    = cbint_calculate_retry_after( $retry_count, $status_checked_at );
	}

	if ( ! $status_payload ) {
		$status_payload = cbint_fetch_bold_transaction_status( $reference_id, $environment );

		if ( is_wp_error( $status_payload ) ) {
			$error_context = cbint_build_payment_context( [
				'provider'               => 'bold',
				'environment'            => $environment,
				'gateway_status'         => $status_override ?: ( $transaction->gateway_status ?: 'PENDING' ),
				'gateway_reference'      => $reference_id,
				'gateway_transaction_id' => (string) $transaction->gateway_transaction_id,
				'gateway_payload'        => [
					'error' => $status_payload->get_error_message(),
					'data'  => $status_payload->get_error_data(),
				],
				'booking_payload'        => $transaction_booking,
				'cloudbeds_reference'    => $transaction->reservation_id ?: $transaction->cloudbeds,
				'retry_count'            => $retry_count,
				'retry_after'            => $retry_after,
				'last_retry_at'          => $last_retry_at,
				'last_status_check_at'   => $status_checked_at,
				'touchpoint'             => $touchpoint,
			] );

			cbint_update_transaction_payment_state( $transaction->id, $error_context, [
				'booking' => $transaction_booking,
			] );

			return [
				'status'          => 'fetch_error',
				'reference'       => $reference_id,
				'transaction'     => $transaction,
				'payment_context' => $error_context,
				'error'           => $status_payload,
			];
		}
	}

	if ( ! is_array( $status_payload ) ) {
		return [
			'status'     => 'invalid_status_payload',
			'reference'  => $reference_id,
			'transaction' => $transaction,
			'message'    => 'Bold finalization requires an array payload.',
		];
	}

	$gateway_status = $status_override ?: ( $status_payload['payment_status'] ?? '' );
	$payment_context = cbint_build_payment_context( [
		'provider'               => 'bold',
		'environment'            => $environment,
		'gateway_status'         => $gateway_status,
		'gateway_reference'      => cbint_extract_bold_status_reference( $status_payload ) ?: $reference_id,
		'gateway_transaction_id' => cbint_extract_bold_status_gateway_transaction_id( $status_payload ) ?: (string) $transaction->gateway_transaction_id,
		'gateway_payload'        => $status_payload,
		'booking_payload'        => $transaction_booking,
		'cloudbeds_reference'    => $transaction->reservation_id ?: $transaction->cloudbeds,
		'retry_count'            => $retry_count,
		'retry_after'            => $retry_after,
		'last_retry_at'          => $last_retry_at,
		'last_status_check_at'   => $status_checked_at,
		'touchpoint'             => $touchpoint,
	] );

	$reservation_fields = cbint_get_reservation_reference_fields( $transaction, $payment_context );
	$raw_payload_to_store = $raw_payload !== '' ? $raw_payload : wp_json_encode( $status_payload );

	cbint_update_transaction_payment_state( $transaction->id, $payment_context, [
		'booking'            => $transaction_booking,
		'raw_payload'        => $raw_payload_to_store,
		'legacy_payload'     => $raw_payload_to_store,
		'legacy_status'      => $gateway_status ?: $transaction->status,
		'legacy_cloudbeds'   => $transaction->cloudbeds,
		'reservation_id'     => $reservation_fields['reservation_id'],
		'reservation_status' => $reservation_fields['reservation_status'],
	] );

	$transaction = cbint_find_transaction_by_id( $transaction->id );

	$reservation_result   = cbint_submit_reservation_for_transaction( $transaction, $payment_context, $event_source );
	$reservation_response = $reservation_result['response'] ?? $reservation_result;

	if ( ! empty( $reservation_result['payment_context'] ) ) {
		$payment_context = $reservation_result['payment_context'];
	}

	$completion_trace = cbint_get_payment_completion_trace( 'bold', $payment_context['environment'], $event_source );
	$event_payload    = cbint_prepare_payment_event_payload(
		$log_payload !== null ? $log_payload : $status_payload,
		array_merge(
			[
				'completion_trace' => $completion_trace,
				'status_source'    => $args['status_payload'] ? 'provided_payload' : 'status_api_lookup',
			],
			$log_meta
		)
	);

	cbint_log_payment_event( $payment_context, [
		'transaction_id' => $transaction->id,
		'post_id'        => $transaction->post_id,
		'event_source'   => $event_source,
		'event_type'     => $event_type,
		'payload'        => $event_payload,
	] );

	return [
		'status'              => 'ok',
		'reference'           => $reference_id,
		'transaction'         => $transaction,
		'payment_context'     => $payment_context,
		'status_payload'      => $status_payload,
		'reservation_attempt' => $reservation_response,
	];
}





function cbint_build_confirmed_return_query_args( $reference_id, array $result ) {
	$payment_context   = ! empty( $result['payment_context'] ) ? $result['payment_context'] : [];
	$payment_state     = $payment_context['payment_state'] ?? 'unknown';
	$reservation_state = $payment_context['reservation_state'] ?? 'pending';
	$sync_status       = $result['status'] === 'ok' ? 'synced' : 'error';

	return [
		'cbint-payment-reference' => $reference_id,
		'cbint-payment-state'     => $payment_state,
		'cbint-reservation-state' => $reservation_state,
		'cbint-sync-status'       => $sync_status,
	];
}

function cbint_maybe_normalize_bold_return_url( array $params, $reference_id, array $result ) {
	$raw_keys = [
		'bold-order-id',
		'bold_order_id',
		'bold-tx-status',
		'bold_tx_status',
	];

	$has_raw_bold_params = false;

	foreach ( $raw_keys as $key ) {
		if ( isset( $params[ $key ] ) && $params[ $key ] !== '' ) {
			$has_raw_bold_params = true;
			break;
		}
	}

	if ( ! $has_raw_bold_params ) {
		return;
	}

	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';

	if ( $request_uri === '' ) {
		return;
	}

	$current_url = home_url( $request_uri );
	$target_url  = remove_query_arg(
		array_merge(
			$raw_keys,
			[
				'cbint-payment-reference',
				'cbint-payment-state',
				'cbint-reservation-state',
				'cbint-sync-state',
				'cbint-sync-status',
			]
		),
		$current_url
	);

	$target_url = add_query_arg(
		cbint_build_confirmed_return_query_args( $reference_id, $result ),
		$target_url
	);

	wp_safe_redirect( $target_url );
	exit;
}

add_action( 'template_redirect', 'cbint_handle_bold_return_completion', 5 );

function cbint_handle_bold_return_completion() {
	static $handled = false;

	if ( $handled || is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}

	$params       = wp_unslash( $_GET );
	$reference_id = cbint_extract_bold_return_reference( $params );
	$status_hint  = cbint_extract_bold_return_status( $params );

	if ( $reference_id === '' ) {
		return;
	}

	$handled = true;
	cbint_ensure_payment_storage_schema();
	$transaction      = cbint_find_transaction_by_reference( $reference_id, 'bold' );
	$environment      = $transaction ? sanitize_key( $transaction->payment_environment ?: cbint_get_active_payment_environment() ) : cbint_get_active_payment_environment();
	$completion_trace = cbint_get_payment_completion_trace( 'bold', $environment, 'return' );
	$return_event_type = $completion_trace['current_source_role'] === 'primary' ? 'buyer_return_primary' : 'buyer_return_backup';

	$return_payload = array_filter(
		[
			'bold-order-id'  => cbint_normalize_reference_token( $params['bold-order-id'] ?? '' ),
			'bold_order_id'  => cbint_normalize_reference_token( $params['bold_order_id'] ?? '' ),
			'bold-tx-status' => sanitize_text_field( (string) ( $params['bold-tx-status'] ?? '' ) ),
			'bold_tx_status' => sanitize_text_field( (string) ( $params['bold_tx_status'] ?? '' ) ),
			'reference_id'   => cbint_normalize_reference_token( $params['reference_id'] ?? '' ),
			'order_id'       => cbint_normalize_reference_token( $params['order_id'] ?? '' ),
			'orderId'        => cbint_normalize_reference_token( $params['orderId'] ?? '' ),
		]
	);

	$result = cbint_finalize_bold_transaction_by_reference( $reference_id, [
		'environment' => $environment,
		'transaction' => $transaction,
		'event_source' => 'return',
		'event_type'   => $return_event_type,
		'touchpoint'   => 'frontend.bold_return.' . $completion_trace['current_source_role'],
		'log_meta'     => [
			'completion_trace' => $completion_trace,
			'return_params'    => $return_payload,
			'status_hint'      => $status_hint,
		],
	] );

	if ( $result['status'] === 'fetch_error' ) {
		$payment_context = ! empty( $result['payment_context'] )
			? $result['payment_context']
			: cbint_build_payment_context( [
				'provider'          => 'bold',
				'environment'       => $environment,
				'gateway_status'    => $status_hint,
				'gateway_reference' => $reference_id,
				'touchpoint'        => 'frontend.bold_return.' . $completion_trace['current_source_role'],
			] );

		cbint_log_payment_event( $payment_context, [
			'transaction_id' => ! empty( $result['transaction']->id ) ? (int) $result['transaction']->id : null,
			'post_id'        => ! empty( $result['transaction']->post_id ) ? (int) $result['transaction']->post_id : null,
			'event_source'   => 'return',
			'event_type'     => 'buyer_return_error',
			'payload'        => [
				'completion_trace' => $completion_trace,
				'return_params' => $return_payload,
				'status_hint'   => $status_hint,
				'message'       => $result['error']->get_error_message(),
				'data'          => $result['error']->get_error_data(),
			],
		] );
	}

	cbint_maybe_normalize_bold_return_url( $params, $reference_id, $result );
}

/**
 *      transactions
 * */
// in your main-plugin-file.php (important: register_activation_hook must reference the main plugin file)
register_activation_hook( __FILE__, 'booking_create_transactions_table' );

function booking_create_transactions_table() {
	global $wpdb;

	$table = $wpdb->prefix . 'booking_transactions';
	$charset = $wpdb->get_charset_collate();
	$schema = cbint_get_transactions_schema();

	// Desired schema (used for dbDelta / ALTER if needed)
	$sql = "CREATE TABLE $table (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		post_id BIGINT UNSIGNED NOT NULL,
		status VARCHAR(20) NOT NULL,
		checkin DATE NOT NULL,
		checkout DATE NOT NULL,
		total DECIMAL(12,2) NOT NULL,
		cloudbeds VARCHAR(200) NOT NULL,
		invoice VARCHAR(200) NOT NULL,
		payload LONGTEXT NULL,
		booking LONGTEXT NULL,
		payment_provider VARCHAR(50) NOT NULL DEFAULT 'legacy_gateway',
		payment_environment VARCHAR(20) NOT NULL DEFAULT 'legacy',
		reference_id VARCHAR(191) NULL,
		gateway_transaction_id VARCHAR(191) NULL,
		internal_status VARCHAR(50) NOT NULL DEFAULT 'unknown',
		gateway_status VARCHAR(50) NULL,
		reservation_id VARCHAR(191) NULL,
		reservation_status VARCHAR(50) NOT NULL DEFAULT 'pending',
		reservation_attempt_count INT UNSIGNED NOT NULL DEFAULT 0,
		reservation_last_attempt_at DATETIME NULL,
		reservation_last_error LONGTEXT NULL,
		reservation_last_response LONGTEXT NULL,
		retry_count INT UNSIGNED NOT NULL DEFAULT 0,
		retry_after DATETIME NULL,
		last_retry_at DATETIME NULL,
		last_status_check_at DATETIME NULL,
		raw_payload LONGTEXT NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id)
	) $charset;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';

	// 1) If table doesn't exist -> create with dbDelta
	$exists = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $wpdb->esc_like( $wpdb->prefix ) . 'booking_transactions' ) );

	if ( ! $exists ) {
		dbDelta( $sql );
		return;
	}

	// 2) If table exists, ensure each desired column exists; add missing columns
	$existing_cols = $wpdb->get_col( "DESC $table", 0 ); // returns column names

	foreach ( $schema as $col => $definition ) {
		if ( ! in_array( $col, $existing_cols, true ) ) {
			$wpdb->query( "ALTER TABLE $table ADD COLUMN $col $definition" );
		}
	}

	// 3) Ensure primary key exists (if id exists but not primary)
	$has_pk = false;
	$keys   = $wpdb->get_results( "SHOW INDEX FROM $table", ARRAY_A );
	foreach ( $keys as $k ) {
		if ( 'PRIMARY' === $k['Key_name'] ) {
			$has_pk = true;
			break;
		}
	}
	if ( ! $has_pk && in_array( 'id', $existing_cols, true ) ) {
		$wpdb->query( "ALTER TABLE $table ADD PRIMARY KEY (id)" );
	}

	cbint_backfill_transactions_table();
}

register_activation_hook( __FILE__, 'cbint_create_payment_events_table' );

function cbint_create_payment_events_table() {
	global $wpdb;

	$table = $wpdb->prefix . 'booking_payment_events';
	$charset = $wpdb->get_charset_collate();
	$sql = "CREATE TABLE $table (
		id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
		transaction_id BIGINT UNSIGNED NULL,
		post_id BIGINT UNSIGNED NULL,
		payment_provider VARCHAR(50) NOT NULL DEFAULT 'legacy_gateway',
		payment_environment VARCHAR(20) NOT NULL DEFAULT 'legacy',
		reference_id VARCHAR(191) NULL,
		gateway_transaction_id VARCHAR(191) NULL,
		internal_status VARCHAR(50) NOT NULL DEFAULT 'unknown',
		gateway_status VARCHAR(50) NULL,
		reservation_status VARCHAR(50) NOT NULL DEFAULT 'pending',
		event_source VARCHAR(50) NOT NULL,
		event_type VARCHAR(50) NOT NULL,
		payload LONGTEXT NULL,
		created_at DATETIME NOT NULL,
		PRIMARY KEY (id)
	) $charset;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}

function cbint_backfill_transactions_table() {
	global $wpdb;

	$table = $wpdb->prefix . 'booking_transactions';
	$rows = $wpdb->get_results(
		"SELECT id, status, cloudbeds, invoice, payload, booking, payment_provider, payment_environment, reference_id, gateway_transaction_id, internal_status, gateway_status, reservation_id, reservation_status, reservation_attempt_count, reservation_last_attempt_at, reservation_last_error, reservation_last_response, retry_count, raw_payload FROM $table",
		ARRAY_A
	);

	foreach ( $rows as $row ) {
		$row_source = cbint_get_booking_source( (int) $row['post_id'] );
		$payment_context = cbint_build_payment_context( [
			'provider'               => $row['payment_provider'] ?: 'legacy_gateway',
			'environment'            => $row['payment_environment'] ?: 'legacy',
			'gateway_status'         => $row['gateway_status'] ?: $row['status'],
			'gateway_reference'      => $row['reference_id'] ?: $row['invoice'],
			'gateway_transaction_id' => $row['gateway_transaction_id'] ?: $row['invoice'],
			'gateway_payload'        => ! empty( $row['payload'] ) ? json_decode( $row['payload'], true ) : [],
			'cloudbeds_reference'    => $row['reservation_id'] ?: $row['cloudbeds'],
			'touchpoint'             => 'migration.backfill',
			'retry_count'            => isset( $row['retry_count'] ) ? (int) $row['retry_count'] : 0,
		] );

		$wpdb->update(
			$table,
			[
				'booking'               => ! empty( $row['booking'] ) ? wp_json_encode( cbint_apply_canonical_booking_source_fallbacks( cbint_prepare_canonical_booking_storage_value( $row['booking'] ), $row_source ) ) : $row['booking'],
				'payment_provider'       => $row['payment_provider'] ?: 'legacy_gateway',
				'payment_environment'    => $row['payment_environment'] ?: 'legacy',
				'reference_id'           => $row['reference_id'] ?: $row['invoice'],
				'gateway_transaction_id' => $row['gateway_transaction_id'] ?: $row['invoice'],
				'internal_status'        => $row['internal_status'] ?: $payment_context['payment_state'],
				'gateway_status'         => $row['gateway_status'] ?: cbint_normalize_gateway_status( $row['status'] ),
				'reservation_id'         => $row['reservation_id'] ?: ( cbint_normalize_reservation_state( $row['cloudbeds'] ) === 'confirmed' ? $row['cloudbeds'] : '' ),
				'reservation_status'     => $row['reservation_status'] ?: $payment_context['reservation_state'],
				'reservation_attempt_count' => isset( $row['reservation_attempt_count'] ) ? (int) $row['reservation_attempt_count'] : 0,
				'reservation_last_attempt_at' => $row['reservation_last_attempt_at'] ?: null,
				'reservation_last_error' => $row['reservation_last_error'] ?: '',
				'reservation_last_response' => $row['reservation_last_response'] ?: '',
				'raw_payload'            => $row['raw_payload'] ?: $row['payload'],
			],
			[ 'id' => (int) $row['id'] ],
			[ '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s' ],
			[ '%d' ]
		);
	}
}

function cbint_ensure_payment_storage_schema() {
	static $ensured = false;

	if ( $ensured ) {
		return;
	}

	booking_create_transactions_table();
	cbint_create_payment_events_table();

	$ensured = true;
}

function cbint_log_payment_event( array $payment_context, array $args = [] ) {
	global $wpdb;

	$table = $wpdb->prefix . 'booking_payment_events';
	$row   = cbint_build_payment_event_row( $payment_context, $args );

	$wpdb->insert( $table, $row, cbint_get_payment_event_formats() );

	return (int) $wpdb->insert_id;
}

function cbint_update_transaction_payment_state( $transaction_id, array $payment_context, array $extra = [] ) {
	global $wpdb;
	cbint_ensure_payment_storage_schema();

	$table = $wpdb->prefix . 'booking_transactions';
	$updates = [
		'payment_provider'       => $payment_context['provider'],
		'payment_environment'    => $payment_context['environment'],
		'reference_id'           => $payment_context['gateway_reference'],
		'gateway_transaction_id' => $payment_context['gateway_transaction_id'] ?: $payment_context['gateway_reference'],
		'internal_status'        => $payment_context['payment_state'],
		'gateway_status'         => $payment_context['gateway_status'],
		'retry_count'            => $payment_context['retry_count'],
		'retry_after'            => cbint_format_datetime_or_null( $payment_context['retry_after'] ),
		'last_retry_at'          => cbint_format_datetime_or_null( $payment_context['last_retry_at'] ),
		'last_status_check_at'   => cbint_format_datetime_or_null( $payment_context['last_status_check_at'] ),
	];

	if ( array_key_exists( 'raw_payload', $extra ) ) {
		$updates['raw_payload'] = $extra['raw_payload'];
	}

	if ( array_key_exists( 'booking', $extra ) ) {
		$updates['booking'] = wp_json_encode( cbint_prepare_canonical_booking_storage_value( $extra['booking'] ) );
	}

	if ( array_key_exists( 'reservation_id', $extra ) ) {
		$updates['reservation_id'] = $extra['reservation_id'];
	}

	if ( array_key_exists( 'reservation_status', $extra ) ) {
		$updates['reservation_status'] = $extra['reservation_status'];
	}

	if ( array_key_exists( 'reservation_attempt_count', $extra ) ) {
		$updates['reservation_attempt_count'] = (int) $extra['reservation_attempt_count'];
	}

	if ( array_key_exists( 'reservation_last_attempt_at', $extra ) ) {
		$updates['reservation_last_attempt_at'] = cbint_format_datetime_or_null( $extra['reservation_last_attempt_at'] );
	}

	if ( array_key_exists( 'reservation_last_error', $extra ) ) {
		$updates['reservation_last_error'] = $extra['reservation_last_error'];
	}

	if ( array_key_exists( 'reservation_last_response', $extra ) ) {
		$updates['reservation_last_response'] = $extra['reservation_last_response'];
	}

	if ( array_key_exists( 'legacy_status', $extra ) ) {
		$updates['status'] = $extra['legacy_status'];
	}

	if ( array_key_exists( 'legacy_cloudbeds', $extra ) ) {
		$updates['cloudbeds'] = $extra['legacy_cloudbeds'];
	}

	if ( array_key_exists( 'legacy_payload', $extra ) ) {
		$updates['payload'] = $extra['legacy_payload'];
	}

	$formats = [
		'%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s',
	];

	if ( array_key_exists( 'raw_payload', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'booking', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'reservation_id', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'reservation_status', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'reservation_attempt_count', $extra ) ) {
		$formats[] = '%d';
	}

	if ( array_key_exists( 'reservation_last_attempt_at', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'reservation_last_error', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'reservation_last_response', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'legacy_status', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'legacy_cloudbeds', $extra ) ) {
		$formats[] = '%s';
	}

	if ( array_key_exists( 'legacy_payload', $extra ) ) {
		$formats[] = '%s';
	}

	$wpdb->update(
		$table,
		$updates,
		[ 'id' => (int) $transaction_id ],
		$formats,
		[ '%d' ]
	);
}

function booking_save_transaction( $data ) {
	global $wpdb;
	cbint_ensure_payment_storage_schema();
	$table = $wpdb->prefix . 'booking_transactions';
	$booking_source = cbint_get_booking_source( isset( $data['post_id'] ) ? (int) $data['post_id'] : 0 );
	$canonical_booking = array_key_exists( 'booking', $data )
		? cbint_apply_canonical_booking_source_fallbacks( cbint_prepare_canonical_booking_storage_value( $data['booking'] ), $booking_source )
		: [];
	$payment_context = cbint_build_payment_context( [
		'provider'               => $data['payment_provider'] ?? 'legacy_gateway',
		'environment'            => $data['payment_environment'] ?? 'legacy',
		'gateway_status'         => $data['gateway_status'] ?? $data['status'] ?? '',
		'gateway_reference'      => array_key_exists( 'reference_id', $data ) ? $data['reference_id'] : ( $data['invoice'] ?? '' ),
		'gateway_transaction_id' => array_key_exists( 'gateway_transaction_id', $data ) ? $data['gateway_transaction_id'] : ( $data['invoice'] ?? '' ),
		'gateway_payload'        => isset( $data['payload'] ) ? json_decode( (string) $data['payload'], true ) : [],
		'booking_payload'        => $canonical_booking,
		'cloudbeds_reference'    => $data['reservation_id'] ?? $data['cloudbeds'] ?? '',
		'retry_count'            => $data['retry_count'] ?? 0,
		'retry_after'            => $data['retry_after'] ?? null,
		'last_retry_at'          => $data['last_retry_at'] ?? null,
		'last_status_check_at'   => $data['last_status_check_at'] ?? null,
		'touchpoint'             => $data['touchpoint'] ?? 'transaction.insert',
	] );

	if ( array_key_exists( 'booking', $data ) ) {
		$data['booking'] = $canonical_booking;
	}

	$row = cbint_prepare_transaction_record( $data, $payment_context );
	$wpdb->insert( $table, $row, cbint_get_transaction_formats() );
	$transaction_id = (int) $wpdb->insert_id;

	cbint_log_payment_event( $payment_context, [
		'transaction_id' => $transaction_id,
		'post_id'        => $row['post_id'],
		'event_source'   => 'transaction',
		'event_type'     => 'created',
		'payload'        => [
			'transaction' => $row,
		],
	] );

	return $transaction_id;

}


/**
 *      transaction notifications
 * */

add_action('rest_api_init', function () {
	register_rest_route('payments/v1', '/bold/webhook', [
		'methods'  => 'POST',
		'callback' => 'cbint_handle_bold_webhook',
		'permission_callback' => '__return_true',
	]);
});

function cbint_handle_bold_webhook( WP_REST_Request $request ) {
	$raw_body            = $request->get_body();
	$received_signature  = (string) $request->get_header( 'x-bold-signature' );
	$matched_environment = cbint_match_bold_webhook_environment( $raw_body, $received_signature );

	if ( ! $matched_environment ) {
		return new WP_REST_Response( [ 'error' => 'Invalid Bold signature' ], 401 );
	}

	$body = json_decode( $raw_body, true );

	if ( ! is_array( $body ) || empty( $body['type'] ) || empty( $body['data'] ) ) {
		return new WP_REST_Response( [ 'error' => 'Invalid Bold payload' ], 400 );
	}

	$payment_context = cbint_build_bold_webhook_payment_context( $body, $matched_environment['environment'] );
	$reference_id    = $payment_context['gateway_reference'];
	$event_type      = sanitize_key( $body['type'] );
	$status_payload  = cbint_build_bold_webhook_status_payload( $body );
	$completion_trace = cbint_get_payment_completion_trace( 'bold', $matched_environment['environment'], 'webhook' );

	if ( $reference_id === '' ) {
		return new WP_REST_Response( [ 'error' => 'Missing Bold reference' ], 400 );
	}

	$result = cbint_finalize_bold_transaction_by_reference( $reference_id, [
		'environment'          => $matched_environment['environment'],
		'status_payload'       => $status_payload,
		'raw_payload'         => $raw_body,
		'event_source'        => 'webhook',
		'event_type'          => $event_type,
		'touchpoint'          => 'rest.bold_webhook.' . $completion_trace['current_source_role'],
		'status_override'     => $body['type'],
		'log_payload'         => $raw_body,
		'log_meta'            => [
			'completion_trace' => $completion_trace,
		],
	] );

	if ( $result['status'] === 'duplicate_ignored' ) {
		return new WP_REST_Response( [
			'status'     => 'duplicate_ignored',
			'reference'  => $reference_id,
			'event_type' => $body['type'],
		], 200 );
	}

	if ( $result['status'] === 'transaction_not_found' ) {
		if ( ! cbint_is_duplicate_payment_event( 'bold', 'webhook_pending', $reference_id, $raw_body, 'transaction_not_ready' ) ) {
			cbint_log_payment_event( $payment_context, [
				'event_source' => 'webhook_pending',
				'event_type'   => 'transaction_not_ready',
				'payload'      => [
					'completion_trace' => cbint_get_payment_completion_trace( 'bold', $matched_environment['environment'], 'webhook_pending' ),
					'message'        => 'Webhook received before the local transaction was available.',
					'environment'    => $matched_environment['environment'],
					'status_payload' => $status_payload,
					'raw_payload'    => $raw_body,
				],
			] );
		}

		return new WP_REST_Response( [
			'status'     => 'transaction_not_ready',
			'reference'  => $reference_id,
			'event_type' => $event_type,
		], 202 );
	}

	if ( ! empty( $result['payment_context'] ) ) {
		$payment_context = $result['payment_context'];
	}

	return new WP_REST_Response( [
		'status'              => $result['status'],
		'reference'           => $reference_id,
		'payment'             => cbint_get_payment_status_response( $payment_context ),
		'reservation_attempt' => $result['reservation_attempt'] ?? [],
	], 200 );
}


register_activation_hook( __FILE__, function() {
	cbint_ensure_payment_status_schedule();
});
register_deactivation_hook( __FILE__, function() {
	wp_clear_scheduled_hook( 'my_payment_status_cron' );
});

add_action( 'my_payment_status_cron', 'my_check_payments_status' );

function cbint_ensure_payment_status_schedule() {
	$hook           = 'my_payment_status_cron';
	$expected       = 'cada_15_min';
	$scheduled_time = wp_next_scheduled( $hook );
	$current_event  = function_exists( 'wp_get_scheduled_event' ) ? wp_get_scheduled_event( $hook ) : null;

	if ( $current_event && $current_event->schedule === $expected ) {
		return;
	}

	if ( $scheduled_time ) {
		wp_unschedule_event( $scheduled_time, $hook );
	}

	wp_schedule_event( time() + MINUTE_IN_SECONDS, $expected, $hook );
}

add_action( 'init', 'cbint_ensure_payment_status_schedule' );

function cbint_fetch_bold_transaction_status( $reference_id, $environment = '' ) {
	$reference_id = trim( (string) $reference_id );
	$environment  = sanitize_key( $environment ?: cbint_get_active_payment_environment() );

	if ( $reference_id === '' ) {
		return new WP_Error( 'cbint_missing_reference', 'Bold status lookup requires a reference ID.' );
	}

	$credentials = cbint_get_bold_credentials( $environment );

	if ( empty( $credentials['api_key'] ) ) {
		return new WP_Error( 'cbint_missing_bold_api_key', 'Bold API key is not configured for the selected environment.' );
	}

	$response = wp_remote_get(
		cbint_get_bold_status_api_base_url() . rawurlencode( $reference_id ),
		[
			'timeout' => 15,
			'headers' => [
				'Authorization' => 'x-api-key ' . $credentials['api_key'],
				'Accept'        => 'application/json',
			],
		]
	);

	if ( is_wp_error( $response ) ) {
		return $response;
	}

	$status_code = (int) wp_remote_retrieve_response_code( $response );
	$body        = wp_remote_retrieve_body( $response );
	$payload     = json_decode( $body, true );

	if ( ! is_array( $payload ) ) {
		return new WP_Error( 'cbint_invalid_bold_status_response', 'Bold status lookup returned an invalid response body.' );
	}

	if ( $status_code < 200 || $status_code >= 300 ) {
		return new WP_Error(
			'cbint_bold_status_http_error',
			'Bold status lookup failed.',
			[
				'status_code' => $status_code,
				'payload'     => $payload,
			]
		);
	}

	return $payload;
}

function cbint_get_stale_bold_transactions( $limit = 20 ) {
	global $wpdb;

	$defaults      = cbint_get_payment_retry_defaults();
	$limit         = max( 1, (int) $limit );
	$max_attempts  = max( 1, (int) $defaults['max_attempts'] );
	$retry_states  = cbint_get_retryable_payment_states();
	$placeholders  = implode( ', ', array_fill( 0, count( $retry_states ), '%s' ) );
	$table         = $wpdb->prefix . 'booking_transactions';
	$current_time  = current_time( 'mysql' );
	$stale_before  = wp_date(
		'Y-m-d H:i:s',
		current_time( 'timestamp' ) - ( max( 1, (int) $defaults['stale_after_minutes'] ) * MINUTE_IN_SECONDS )
	);

	$query = "
		SELECT *
		FROM $table
		WHERE payment_provider = %s
			AND internal_status IN ($placeholders)
			AND retry_count < %d
			AND reference_id <> ''
			AND (reservation_status IS NULL OR reservation_status <> %s)
			AND (retry_after IS NULL OR retry_after <= %s)
			AND (
				(last_status_check_at IS NULL AND created_at <= %s)
				OR (last_status_check_at IS NOT NULL AND last_status_check_at <= %s)
			)
		ORDER BY COALESCE(last_status_check_at, created_at) ASC, id ASC
		LIMIT %d
	";

	$params = array_merge(
		[ 'bold' ],
		$retry_states,
		[
			$max_attempts,
			'confirmed',
			$current_time,
			$stale_before,
			$stale_before,
			$limit,
		]
	);

	return $wpdb->get_results( $wpdb->prepare( $query, $params ) );
}

function my_check_payments_status() {
	cbint_ensure_payment_storage_schema();
	$bold_transactions = cbint_get_stale_bold_transactions();

	if ( empty( $bold_transactions ) ) {
		return;
	}

	foreach ( $bold_transactions as $transaction ) {
		$environment      = sanitize_key( $transaction->payment_environment ?: cbint_get_active_payment_environment() );
		$reference_id     = $transaction->reference_id ?: $transaction->invoice;
		$completion_trace = cbint_get_payment_completion_trace( 'bold', $environment, 'cron' );

		$result = cbint_finalize_bold_transaction_by_reference( $reference_id, [
			'environment'          => $environment,
			'transaction'          => $transaction,
			'event_source'         => 'cron',
			'event_type'           => 'status_retry_fallback',
			'touchpoint'           => 'cron.bold_status_retry.' . $completion_trace['current_source_role'],
			'log_meta'             => [
				'completion_trace' => $completion_trace,
				'lookup_reason'    => 'scheduled_retry',
			],
		] );

		if ( $result['status'] === 'fetch_error' ) {
			cbint_log_payment_event( $result['payment_context'], [
				'transaction_id' => $transaction->id,
				'post_id'        => $transaction->post_id,
				'event_source'   => 'cron',
				'event_type'     => 'status_retry_error',
				'payload'        => [
					'completion_trace' => $completion_trace,
					'message' => $result['error']->get_error_message(),
					'data'    => $result['error']->get_error_data(),
				],
			] );

			continue;
		}
	}


}


add_filter( 'cron_schedules', function( $schedules ) {
	$schedules['cada_15_min'] = [
		'interval' => 900,
		'display'  => 'Every 15 minutes'
	];
	return $schedules;
});
