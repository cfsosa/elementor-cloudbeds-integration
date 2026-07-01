<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Service layer for connection normalization and lifecycle-safe persistence.
 */
class CBINT_Connection_Service {

	/**
	 * Repository instance.
	 *
	 * @var CBINT_Connection_Repository
	 */
	protected $repository;

	/**
	 * Constructor.
	 *
	 * @param CBINT_Connection_Repository|null $repository Repository dependency.
	 */
	public function __construct( ?CBINT_Connection_Repository $repository = null ) {
		$this->repository = $repository ?: new CBINT_Connection_Repository();
	}

	/**
	 * Return normalized connection data.
	 *
	 * @param int    $connection_id Connection post ID.
	 * @param string $context Context name.
	 * @return array<string, mixed>
	 */
	public function get_connection( $connection_id, $context = 'raw' ) {
		$connection_id = (int) $connection_id;

		if ( 'admin' === $context ) {
			return $this->repository->get_connection_for_admin( $connection_id );
		}

		return $this->repository->get_connection( $connection_id, false );
	}

	/**
	 * Save normalized connection data.
	 *
	 * @param int                  $connection_id Connection post ID.
	 * @param array<string, mixed> $data Submitted data.
	 * @return array<string, mixed>
	 */
	public function save_connection( $connection_id, array $data ) {
		$connection_id = (int) $connection_id;
		$existing      = $this->repository->get_connection( $connection_id, false );
		$normalized    = $this->normalize_connection_input( $data, $existing );

		return $this->repository->save_connection( $connection_id, $normalized );
	}

	/**
	 * Update the connection status and related timestamps.
	 *
	 * @param int    $connection_id Connection post ID.
	 * @param string $status Status slug.
	 * @param string $error_code Error code.
	 * @param string $error_message Error message.
	 * @return array<string, mixed>
	 */
	public function update_status( $connection_id, $status, $error_code = '', $error_message = '' ) {
		$status  = $this->normalize_status( $status );
		$payload = [
			'connection_status'  => $status,
			'last_error_code'    => sanitize_key( (string) $error_code ),
			'last_error_message' => sanitize_textarea_field( (string) $error_message ),
		];

		if ( 'connected' === $status ) {
			$payload['last_verified_at'] = current_time( 'mysql' );
		}

		if ( in_array( $status, [ 'error', 'expired', 'revoked' ], true ) ) {
			$payload['last_failed_at'] = current_time( 'mysql' );
		}

		return $this->repository->save_connection( (int) $connection_id, $payload );
	}

	/**
	 * Return the status options available to connection records.
	 *
	 * @return array<string, string>
	 */
	public function get_status_options() {
		return [
			'not_configured' => __( 'Not Configured', 'elementor-cloudbeds-integration' ),
			'pending'        => __( 'Pending', 'elementor-cloudbeds-integration' ),
			'connected'      => __( 'Connected', 'elementor-cloudbeds-integration' ),
			'expired'        => __( 'Expired', 'elementor-cloudbeds-integration' ),
			'revoked'        => __( 'Revoked', 'elementor-cloudbeds-integration' ),
			'error'          => __( 'Error', 'elementor-cloudbeds-integration' ),
			'legacy'         => __( 'Legacy', 'elementor-cloudbeds-integration' ),
		];
	}

	/**
	 * Return the supported authentication strategies.
	 *
	 * @return array<string, string>
	 */
	public function get_auth_strategy_options() {
		return [
			'partner_api_key' => __( 'Partner API Key', 'elementor-cloudbeds-integration' ),
			'oauth'           => __( 'OAuth', 'elementor-cloudbeds-integration' ),
			'legacy_x_api_key'=> __( 'Legacy X-API-KEY', 'elementor-cloudbeds-integration' ),
		];
	}

	/**
	 * Return whether a connection ID is valid.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return bool
	 */
	public function is_connection( $connection_id ) {
		return $this->repository->is_connection( (int) $connection_id );
	}

	/**
	 * Resolve the appropriate authentication provider for a connection.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return CBINT_Authentication_Provider|WP_Error
	 */
	public function get_auth_provider( $connection_id ) {
		$connection = $this->repository->get_connection( (int) $connection_id, false );

		if ( empty( $connection['id'] ) ) {
			return new WP_Error( 'cbint_connection_not_found', 'Cloudbeds connection could not be found.' );
		}

		return cbint_get_auth_provider_factory()->create_from_connection( $connection );
	}

	/**
	 * Build the Cloudbeds authorization URL for a connection.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return string|WP_Error
	 */
	public function get_authorization_url( $connection_id ) {
		$connection_id = (int) $connection_id;
		$connection    = $this->repository->get_connection( $connection_id, false );
		$client_id     = CBINT_Cloudbeds_Config::get_client_id();
		$client_secret = CBINT_Cloudbeds_Config::get_client_secret();

		if ( empty( $connection['id'] ) ) {
			return new WP_Error( 'cbint_connection_not_found', 'Cloudbeds connection could not be found.' );
		}

		if ( '' === $client_id || '' === $client_secret ) {
			return new WP_Error( 'cbint_missing_global_oauth_settings', 'Cloudbeds Client ID and Client Secret must be configured before connecting.' );
		}

		$state = cbint_get_oauth_callback_handler()->create_state( $connection_id, get_current_user_id() );

		if ( is_wp_error( $state ) ) {
			return $state;
		}

		return add_query_arg(
			[
				'response_type' => 'code',
				'client_id'     => $client_id,
				'redirect_uri'  => CBINT_Cloudbeds_Config::get_callback_url(),
				'state'         => $state,
			],
			CBINT_Cloudbeds_Config::get_authorization_url()
		);
	}

	/**
	 * Complete the Cloudbeds authorization exchange and verify the connection.
	 *
	 * @param int    $connection_id Connection post ID.
	 * @param string $authorization_code Returned callback code.
	 * @return array<string, mixed>|WP_Error
	 */
	public function complete_authorization( $connection_id, $authorization_code ) {
		$connection_id       = (int) $connection_id;
		$authorization_code  = sanitize_text_field( (string) $authorization_code );
		$connection          = $this->repository->get_connection( $connection_id, false );

		if ( empty( $connection['id'] ) ) {
			return new WP_Error( 'cbint_connection_not_found', 'Cloudbeds connection could not be found.' );
		}

		if ( '' === $authorization_code ) {
			return new WP_Error( 'cbint_missing_authorization_code', 'Cloudbeds did not return an authorization code.' );
		}

		$partner_exchange = $this->exchange_authorization_code(
			$authorization_code,
			'urn:ietf:params:oauth:grant-type:api-key'
		);

		if ( ! is_wp_error( $partner_exchange ) ) {
			$partner_api_key = $this->extract_partner_api_key_from_payload( $partner_exchange );

			if ( '' !== $partner_api_key ) {
				$this->apply_exchange_payload(
					$connection_id,
					$connection,
					$partner_exchange,
					'partner_api_key'
				);

				return $this->verify_connection_after_authorization( $connection_id );
			}
		}

		$oauth_exchange = $this->exchange_authorization_code( $authorization_code, 'authorization_code' );

		if ( is_wp_error( $oauth_exchange ) ) {
			$error = $oauth_exchange;

			if ( is_wp_error( $partner_exchange ) ) {
				$error = new WP_Error(
					$error->get_error_code(),
					$error->get_error_message(),
					[
						'partner_grant_error' => $partner_exchange->get_error_message(),
						'oauth_grant_error'   => $oauth_exchange->get_error_message(),
					]
				);
			}

			$this->record_error( $connection_id, $error->get_error_code(), $error->get_error_message(), 'authorization_exchange' );

			return $error;
		}

		$this->apply_exchange_payload(
			$connection_id,
			$connection,
			$oauth_exchange,
			'oauth'
		);

		return $this->verify_connection_after_authorization( $connection_id );
	}

	/**
	 * Test a connection and optionally update property details on success.
	 *
	 * @param int  $connection_id Connection post ID.
	 * @param bool $sync_on_success Whether to persist property details.
	 * @return array<string, mixed>|WP_Error
	 */
	public function test_connection( $connection_id, $sync_on_success = false ) {
		$connection_id = (int) $connection_id;
		$response      = $this->fetch_property_details_response( $connection_id );

		if ( is_wp_error( $response ) ) {
			$this->record_error( $connection_id, $response->get_error_code(), $response->get_error_message(), 'test_connection' );
			return $response;
		}

		if ( $sync_on_success ) {
			$sync_result = $this->synchronize_property_details( $connection_id, $response );

			if ( is_wp_error( $sync_result ) ) {
				return $sync_result;
			}

			return $sync_result;
		}

		$this->clear_error_state( $connection_id, 'connected' );

		return $this->repository->get_connection( $connection_id, false );
	}

	/**
	 * Retrieve and store the latest property details for a connection.
	 *
	 * @param int                        $connection_id Connection post ID.
	 * @param array<string, mixed>|null  $response Optional prior API response.
	 * @return array<string, mixed>|WP_Error
	 */
	public function synchronize_property_details( $connection_id, ?array $response = null ) {
		$connection_id = (int) $connection_id;
		$response      = null === $response ? $this->fetch_property_details_response( $connection_id ) : $response;

		if ( is_wp_error( $response ) ) {
			$this->record_error( $connection_id, $response->get_error_code(), $response->get_error_message(), 'sync_property_details' );
			return $response;
		}

		$property = $this->extract_property_data_from_response( $response );

		if ( '' === $property['property_id'] && '' === $property['property_name'] ) {
			$error = new WP_Error( 'cbint_missing_property_details', 'Cloudbeds did not return usable property details for this connection.' );
			$this->record_error( $connection_id, $error->get_error_code(), $error->get_error_message(), 'sync_property_details' );
			return $error;
		}

		$this->repository->save_connection(
			$connection_id,
			[
				'property_id'        => $property['property_id'],
				'property_name'      => $property['property_name'],
				'connection_status'  => 'connected',
				'last_verified_at'   => current_time( 'mysql' ),
				'last_failed_at'     => '',
				'last_error_code'    => '',
				'last_error_message' => '',
			]
		);

		$this->clear_error_state( $connection_id, 'connected' );

		return $this->repository->get_connection( $connection_id, false );
	}

	/**
	 * Disconnect a connection by clearing stored credentials.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return array<string, mixed>|WP_Error
	 */
	public function disconnect_connection( $connection_id ) {
		$connection_id = (int) $connection_id;
		$connection    = $this->repository->get_connection( $connection_id, false );

		if ( empty( $connection['id'] ) ) {
			return new WP_Error( 'cbint_connection_not_found', 'Cloudbeds connection could not be found.' );
		}

		return $this->repository->save_connection(
			$connection_id,
			[
				'partner_api_key'      => '',
				'oauth_access_token'   => '',
				'oauth_refresh_token'  => '',
				'oauth_token_expires'  => '',
				'legacy_x_api_key'     => '',
				'connection_status'    => 'not_configured',
				'last_verified_at'     => '',
				'last_failed_at'       => '',
				'last_error_code'      => '',
				'last_error_message'   => '',
				'recent_errors'        => [],
			]
		);
	}

	/**
	 * Append a sanitized error entry to the connection history.
	 *
	 * @param int    $connection_id Connection post ID.
	 * @param string $code Error code.
	 * @param string $message Error message.
	 * @param string $context Error context.
	 * @return array<string, mixed>
	 */
	public function record_error( $connection_id, $code, $message, $context = '' ) {
		$connection    = $this->repository->get_connection( (int) $connection_id, false );
		$recent_errors = isset( $connection['recent_errors'] ) && is_array( $connection['recent_errors'] ) ? $connection['recent_errors'] : [];

		array_unshift(
			$recent_errors,
			[
				'timestamp' => current_time( 'mysql' ),
				'code'      => sanitize_key( (string) $code ),
				'message'   => sanitize_textarea_field( (string) $message ),
				'context'   => sanitize_text_field( (string) $context ),
			]
		);

		$recent_errors = array_slice( array_values( $recent_errors ), 0, 10 );

		cbint_get_logger()->log(
			'error',
			'Connection error recorded.',
			[
				'connection_id' => (int) $connection_id,
				'error_code'    => sanitize_key( (string) $code ),
				'message'       => sanitize_textarea_field( (string) $message ),
				'context'       => sanitize_text_field( (string) $context ),
			]
		);

		return $this->repository->save_connection(
			(int) $connection_id,
			[
				'connection_status'  => 'error',
				'last_failed_at'     => current_time( 'mysql' ),
				'last_error_code'    => sanitize_key( (string) $code ),
				'last_error_message' => sanitize_textarea_field( (string) $message ),
				'recent_errors'      => $recent_errors,
			]
		);
	}

	/**
	 * Create a new connection entity.
	 *
	 * @param array<string, mixed> $data Initial connection data.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create_connection( array $data ) {
		return $this->repository->create_connection(
			$this->normalize_connection_input( $data, [] )
		);
	}

	/**
	 * Clear error fields while preserving sanitized history.
	 *
	 * @param int    $connection_id Connection post ID.
	 * @param string $status Status to set.
	 * @return array<string, mixed>
	 */
	public function clear_error_state( $connection_id, $status = 'connected' ) {
		return $this->repository->save_connection(
			(int) $connection_id,
			[
				'connection_status'  => $this->normalize_status( $status ),
				'last_verified_at'   => current_time( 'mysql' ),
				'last_error_code'    => '',
				'last_error_message' => '',
			]
		);
	}

	/**
	 * Normalize incoming admin form data.
	 *
	 * @param array<string, mixed> $data Submitted data.
	 * @param array<string, mixed> $existing Existing connection data.
	 * @return array<string, mixed>
	 */
	protected function normalize_connection_input( array $data, array $existing ) {
		$normalized = [
			'name'               => sanitize_text_field( (string) ( $data['name'] ?? $existing['name'] ?? '' ) ),
			'property_id'        => sanitize_text_field( (string) ( $data['property_id'] ?? $existing['property_id'] ?? '' ) ),
			'property_name'      => sanitize_text_field( (string) ( $data['property_name'] ?? $existing['property_name'] ?? '' ) ),
			'auth_strategy'      => $this->normalize_auth_strategy( $data['auth_strategy'] ?? $existing['auth_strategy'] ?? '' ),
			'oauth_token_expires'=> sanitize_text_field( (string) ( $data['oauth_token_expires'] ?? $existing['oauth_token_expires'] ?? '' ) ),
			'connection_status'  => $this->normalize_status( $data['connection_status'] ?? $existing['connection_status'] ?? '' ),
			'last_verified_at'   => sanitize_text_field( (string) ( $data['last_verified_at'] ?? $existing['last_verified_at'] ?? '' ) ),
			'last_failed_at'     => sanitize_text_field( (string) ( $data['last_failed_at'] ?? $existing['last_failed_at'] ?? '' ) ),
			'last_error_code'    => sanitize_key( (string) ( $data['last_error_code'] ?? $existing['last_error_code'] ?? '' ) ),
			'last_error_message' => sanitize_textarea_field( (string) ( $data['last_error_message'] ?? $existing['last_error_message'] ?? '' ) ),
			'migration_status'   => sanitize_text_field( (string) ( $data['migration_status'] ?? $existing['migration_status'] ?? '' ) ),
			'migration_version'  => sanitize_text_field( (string) ( $data['migration_version'] ?? $existing['migration_version'] ?? '' ) ),
		];

		$normalized['partner_api_key']     = $this->preserve_secret( $data['partner_api_key'] ?? null, $existing['partner_api_key'] ?? '' );
		$normalized['oauth_access_token']  = $this->preserve_secret( $data['oauth_access_token'] ?? null, $existing['oauth_access_token'] ?? '' );
		$normalized['oauth_refresh_token'] = $this->preserve_secret( $data['oauth_refresh_token'] ?? null, $existing['oauth_refresh_token'] ?? '' );
		$normalized['legacy_x_api_key']    = $this->preserve_secret( $data['legacy_x_api_key'] ?? null, $existing['legacy_x_api_key'] ?? '' );

		return $normalized;
	}

	/**
	 * Preserve an existing secret when a blank replacement is submitted.
	 *
	 * @param mixed  $value Submitted value.
	 * @param string $existing Existing stored value.
	 * @return string
	 */
	protected function preserve_secret( $value, $existing ) {
		$value = trim( (string) $value );

		if ( '' === $value ) {
			return sanitize_text_field( (string) $existing );
		}

		return sanitize_text_field( $value );
	}

	/**
	 * Normalize auth strategy.
	 *
	 * @param mixed $strategy Strategy value.
	 * @return string
	 */
	protected function normalize_auth_strategy( $strategy ) {
		$strategy = sanitize_key( (string) $strategy );

		if ( ! array_key_exists( $strategy, $this->get_auth_strategy_options() ) ) {
			return CBINT_Cloudbeds_Config::get_default_auth_strategy();
		}

		return $strategy;
	}

	/**
	 * Normalize connection status.
	 *
	 * @param mixed $status Status value.
	 * @return string
	 */
	protected function normalize_status( $status ) {
		$status = sanitize_key( (string) $status );

		if ( ! array_key_exists( $status, $this->get_status_options() ) ) {
			return 'not_configured';
		}

		return $status;
	}

	/**
	 * Exchange an authorization code using the requested grant type.
	 *
	 * @param string $authorization_code Callback code.
	 * @param string $grant_type Cloudbeds grant type.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function exchange_authorization_code( $authorization_code, $grant_type ) {
		$response = cbint_get_cloudbeds_client()->post(
			'access_token',
			[
				'form_encoded' => true,
				'body'         => [
					'grant_type'         => $grant_type,
					'code'               => $authorization_code,
					'authorization_code' => $authorization_code,
					'redirect_uri'       => CBINT_Cloudbeds_Config::get_callback_url(),
					'client_id'          => CBINT_Cloudbeds_Config::get_client_id(),
					'client_secret'      => CBINT_Cloudbeds_Config::get_client_secret(),
				],
			]
		);

		if ( ! CBINT_Cloudbeds_Response::is_success( $response ) ) {
			return CBINT_Cloudbeds_Response::to_wp_error( $response );
		}

		return $response;
	}

	/**
	 * Persist a successful authorization exchange payload.
	 *
	 * @param int                  $connection_id Connection post ID.
	 * @param array<string, mixed> $connection Existing connection.
	 * @param array<string, mixed> $response Successful token response.
	 * @param string               $strategy Target auth strategy.
	 * @return array<string, mixed>
	 */
	protected function apply_exchange_payload( $connection_id, array $connection, array $response, $strategy ) {
		$data       = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : [];
		$api_key    = $this->extract_partner_api_key_from_payload( $response );
		$payload    = [
			'auth_strategy'       => $this->normalize_auth_strategy( $strategy ),
			'connection_status'   => 'pending',
			'last_failed_at'      => '',
			'last_error_code'     => '',
			'last_error_message'  => '',
		];

		if ( 'partner_api_key' === $strategy && '' !== $api_key ) {
			$payload['partner_api_key']     = $api_key;
			$payload['oauth_access_token']  = '';
			$payload['oauth_refresh_token'] = '';
			$payload['oauth_token_expires'] = '';
		} else {
			$payload['partner_api_key']     = '';
			$payload['oauth_access_token']  = sanitize_text_field( (string) ( $data['access_token'] ?? $connection['oauth_access_token'] ?? '' ) );
			$payload['oauth_refresh_token'] = sanitize_text_field( (string) ( $data['refresh_token'] ?? $connection['oauth_refresh_token'] ?? '' ) );

			if ( isset( $data['expires_in'] ) ) {
				$payload['oauth_token_expires'] = (string) ( time() + max( 0, (int) $data['expires_in'] ) );
			} else {
				$payload['oauth_token_expires'] = sanitize_text_field( (string) ( $connection['oauth_token_expires'] ?? '' ) );
			}
		}

		$property = $this->extract_property_data_from_response( $response );

		if ( '' !== $property['property_id'] ) {
			$payload['property_id'] = $property['property_id'];
		}

		if ( '' !== $property['property_name'] ) {
			$payload['property_name'] = $property['property_name'];
		}

		return $this->repository->save_connection( (int) $connection_id, $payload );
	}

	/**
	 * Verify the connection after credentials have been stored.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function verify_connection_after_authorization( $connection_id ) {
		$result = $this->test_connection( (int) $connection_id, true );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $result;
	}

	/**
	 * Request property details for the given connection.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function fetch_property_details_response( $connection_id ) {
		$connection = $this->repository->get_connection( (int) $connection_id, false );
		$provider   = $this->get_auth_provider( (int) $connection_id );

		if ( is_wp_error( $provider ) ) {
			return $provider;
		}

		$query = [];

		if ( ! empty( $connection['property_id'] ) ) {
			$query['propertyID'] = sanitize_text_field( (string) $connection['property_id'] );
		}

		$response = cbint_get_cloudbeds_client()->get(
			'getHotelDetails',
			[
				'auth_provider' => $provider,
				'query'         => $query,
			]
		);

		if ( ! CBINT_Cloudbeds_Response::is_success( $response ) ) {
			return CBINT_Cloudbeds_Response::to_wp_error( $response );
		}

		return $response;
	}

	/**
	 * Extract a partner API key from a response payload when present.
	 *
	 * @param array<string, mixed> $response Token response.
	 * @return string
	 */
	protected function extract_partner_api_key_from_payload( array $response ) {
		$data       = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : [];
		$candidates = [
			$data['partner_api_key'] ?? '',
			$data['api_key'] ?? '',
			$data['access_token'] ?? '',
		];

		foreach ( $candidates as $candidate ) {
			$candidate = sanitize_text_field( (string) $candidate );

			if ( '' !== $candidate && 0 === strpos( $candidate, 'cbat_' ) ) {
				return $candidate;
			}
		}

		return '';
	}

	/**
	 * Extract property details from a Cloudbeds response payload.
	 *
	 * @param array<string, mixed> $response Cloudbeds response.
	 * @return array{property_id:string,property_name:string}
	 */
	protected function extract_property_data_from_response( array $response ) {
		$data      = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : [];
		$candidate = $this->extract_property_candidate( $data );
		$property_id = '';
		$property_name = '';

		if ( isset( $candidate['propertyID'] ) ) {
			$property_id = sanitize_text_field( (string) $candidate['propertyID'] );
		} elseif ( isset( $candidate['propertyId'] ) ) {
			$property_id = sanitize_text_field( (string) $candidate['propertyId'] );
		} elseif ( isset( $candidate['property_id'] ) ) {
			$property_id = sanitize_text_field( (string) $candidate['property_id'] );
		} elseif ( isset( $candidate['hotelID'] ) ) {
			$property_id = sanitize_text_field( (string) $candidate['hotelID'] );
		} elseif ( isset( $candidate['hotel_id'] ) ) {
			$property_id = sanitize_text_field( (string) $candidate['hotel_id'] );
		} elseif ( isset( $candidate['id'] ) ) {
			$property_id = sanitize_text_field( (string) $candidate['id'] );
		}

		if ( isset( $candidate['propertyName'] ) ) {
			$property_name = sanitize_text_field( (string) $candidate['propertyName'] );
		} elseif ( isset( $candidate['property_name'] ) ) {
			$property_name = sanitize_text_field( (string) $candidate['property_name'] );
		} elseif ( isset( $candidate['hotelName'] ) ) {
			$property_name = sanitize_text_field( (string) $candidate['hotelName'] );
		} elseif ( isset( $candidate['hotel_name'] ) ) {
			$property_name = sanitize_text_field( (string) $candidate['hotel_name'] );
		} elseif ( isset( $candidate['name'] ) ) {
			$property_name = sanitize_text_field( (string) $candidate['name'] );
		}

		return [
			'property_id'   => $property_id,
			'property_name' => $property_name,
		];
	}

	/**
	 * Extract the best candidate row from a Cloudbeds response payload.
	 *
	 * @param array<string, mixed> $data Response payload.
	 * @return array<string, mixed>
	 */
	protected function extract_property_candidate( array $data ) {
		if ( isset( $data['data'] ) && is_array( $data['data'] ) ) {
			$nested = $data['data'];

			if ( isset( $nested[0] ) && is_array( $nested[0] ) ) {
				return $nested[0];
			}

			return $nested;
		}

		if ( isset( $data[0] ) && is_array( $data[0] ) ) {
			return $data[0];
		}

		return $data;
	}
}
