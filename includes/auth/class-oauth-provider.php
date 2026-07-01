<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Legacy-compatible OAuth provider with isolated refresh behavior.
 */
class CBINT_OAuth_Provider implements CBINT_Authentication_Provider {

	/**
	 * Legacy booking post ID when the provider is backed by booking meta.
	 *
	 * @var int
	 */
	protected $post_id = 0;

	/**
	 * Legacy credential source.
	 *
	 * @var array<string, mixed>
	 */
	protected $source = [];

	/**
	 * Shared Cloudbeds client used for token refresh.
	 *
	 * @var CBINT_Cloudbeds_Client
	 */
	protected $client;

	/**
	 * Last provider error.
	 *
	 * @var WP_Error|null
	 */
	protected $last_error = null;

	/**
	 * Refresh threshold in seconds.
	 *
	 * @var int
	 */
	protected $refresh_threshold = 60;

	/**
	 * Optional persistence callback for non-booking token owners.
	 *
	 * @var callable|null
	 */
	protected $persist_callback = null;

	/**
	 * Optional redirect URI override.
	 *
	 * @var string
	 */
	protected $redirect_uri = '';

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed>      $args Provider arguments.
	 * @param CBINT_Cloudbeds_Client|null $client Shared client.
	 */
	public function __construct( array $args = [], ?CBINT_Cloudbeds_Client $client = null ) {
		$this->post_id            = isset( $args['post_id'] ) ? (int) $args['post_id'] : 0;
		$this->source             = $this->normalize_source( isset( $args['source'] ) && is_array( $args['source'] ) ? $args['source'] : $args );
		$this->refresh_threshold  = isset( $args['refresh_threshold'] ) ? max( 0, (int) $args['refresh_threshold'] ) : 60;
		$this->persist_callback   = isset( $args['persist_callback'] ) && is_callable( $args['persist_callback'] ) ? $args['persist_callback'] : null;
		$this->redirect_uri       = isset( $args['redirect_uri'] ) ? esc_url_raw( (string) $args['redirect_uri'] ) : '';
		$this->client             = $client ?: cbint_get_cloudbeds_client();
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_bearer_token() {
		if ( $this->has_valid_access_token() ) {
			$this->last_error = null;
			return (string) $this->source['access_token'];
		}

		return $this->refresh_access_token();
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_connected() {
		return '' !== (string) $this->source['refresh_token'] || '' !== (string) $this->source['access_token'];
	}

	/**
	 * {@inheritDoc}
	 */
	public function test_connection() {
		$token = $this->get_bearer_token();

		if ( '' !== $token ) {
			return [
				'success' => true,
				'message' => 'OAuth access token is available.',
			];
		}

		$error = $this->get_last_error();

		return [
			'success' => false,
			'message' => $error instanceof WP_Error ? $error->get_error_message() : 'OAuth connection requires attention.',
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_auth_headers() {
		$token = $this->get_bearer_token();

		if ( '' === $token ) {
			return [];
		}

		return [
			'Authorization' => 'Bearer ' . $token,
		];
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_last_error() {
		return $this->last_error;
	}

	/**
	 * Return the current access token without refreshing it.
	 *
	 * @return string
	 */
	public function get_current_access_token() {
		return (string) $this->source['access_token'];
	}

	/**
	 * Return the current token expiration timestamp.
	 *
	 * @return int
	 */
	public function get_token_expires() {
		return (int) $this->source['token_expires'];
	}

	/**
	 * Refresh the OAuth access token using the saved refresh token.
	 *
	 * @return string
	 */
	protected function refresh_access_token() {
		$refresh_token = (string) $this->source['refresh_token'];
		$client_id     = (string) $this->source['client_id'];
		$client_secret = (string) $this->source['client_secret'];

		if ( '' === $refresh_token || '' === $client_id || '' === $client_secret ) {
			$this->last_error = new WP_Error(
				'cbint_oauth_reconnect_required',
				'Cloudbeds OAuth credentials are incomplete. Reconnection is required.'
			);

			return '';
		}

		$response = $this->client->post(
			'access_token',
			[
				'form_encoded' => true,
				'body'         => [
					'grant_type'    => 'refresh_token',
					'refresh_token' => $refresh_token,
					'redirect_uri'  => $this->get_redirect_uri(),
					'client_id'     => $client_id,
					'client_secret' => $client_secret,
				],
			]
		);

		if ( ! CBINT_Cloudbeds_Response::is_success( $response ) ) {
			$error            = CBINT_Cloudbeds_Response::to_wp_error( $response );
			$this->last_error = new WP_Error(
				'cbint_oauth_refresh_failed',
				$error->get_error_message(),
				$error->get_error_data()
			);

			return '';
		}

		$data = isset( $response['data'] ) && is_array( $response['data'] ) ? $response['data'] : [];

		if ( empty( $data['access_token'] ) || ! is_string( $data['access_token'] ) ) {
			$this->last_error = new WP_Error(
				'cbint_oauth_refresh_missing_token',
				'Cloudbeds did not return a usable OAuth access token.'
			);

			return '';
		}

		$this->source['access_token'] = sanitize_text_field( $data['access_token'] );

		if ( ! empty( $data['refresh_token'] ) && is_string( $data['refresh_token'] ) ) {
			$this->source['refresh_token'] = sanitize_text_field( $data['refresh_token'] );
		}

		if ( isset( $data['expires_in'] ) ) {
			$this->source['token_expires'] = time() + max( 0, (int) $data['expires_in'] );
		} else {
			$this->source['token_expires'] = time();
		}

		$this->persist_tokens();
		$this->last_error = null;

		return (string) $this->source['access_token'];
	}

	/**
	 * Persist refreshed token data back to legacy booking meta.
	 *
	 * @return void
	 */
	protected function persist_tokens() {
		if ( is_callable( $this->persist_callback ) ) {
			call_user_func(
				$this->persist_callback,
				[
					'access_token'  => (string) $this->source['access_token'],
					'refresh_token' => (string) $this->source['refresh_token'],
					'token_expires' => (int) $this->source['token_expires'],
				]
			);
			return;
		}

		if ( $this->post_id <= 0 || ! function_exists( 'carbon_set_post_meta' ) ) {
			return;
		}

		carbon_set_post_meta( $this->post_id, 'access_token', (string) $this->source['access_token'] );
		carbon_set_post_meta( $this->post_id, 'token_expires', (int) $this->source['token_expires'] );

		if ( ! empty( $this->source['refresh_token'] ) ) {
			carbon_set_post_meta( $this->post_id, 'refresh_token', (string) $this->source['refresh_token'] );
		}
	}

	/**
	 * Determine whether the current access token is still valid.
	 *
	 * @return bool
	 */
	protected function has_valid_access_token() {
		$token   = (string) $this->source['access_token'];
		$expires = (int) $this->source['token_expires'];

		if ( '' === $token ) {
			return false;
		}

		if ( $expires <= 0 ) {
			return false;
		}

		return time() < ( $expires - $this->refresh_threshold );
	}

	/**
	 * Normalize provider source values.
	 *
	 * @param array<string, mixed> $source Raw source values.
	 * @return array<string, mixed>
	 */
	protected function normalize_source( array $source ) {
		return [
			'client_id'     => sanitize_text_field( (string) ( $source['client_id'] ?? '' ) ),
			'client_secret' => sanitize_text_field( (string) ( $source['client_secret'] ?? '' ) ),
			'refresh_token' => sanitize_text_field( (string) ( $source['refresh_token'] ?? '' ) ),
			'access_token'  => sanitize_text_field( (string) ( $source['access_token'] ?? '' ) ),
			'token_expires' => (int) ( $source['token_expires'] ?? 0 ),
		];
	}

	/**
	 * Preserve the current legacy redirect URI behavior during migration.
	 *
	 * @return string
	 */
	protected function get_redirect_uri() {
		if ( '' !== $this->redirect_uri ) {
			return $this->redirect_uri;
		}

		$legacy_url = 'https://en.casacol.co/';

		if ( $this->post_id > 0 && function_exists( 'get_permalink' ) ) {
			$permalink = get_permalink( $this->post_id );

			if ( is_string( $permalink ) && '' !== $permalink ) {
				$legacy_url = $permalink;
			}
		}

		// Preserve the current hard-coded behavior until the dedicated callback flow is introduced.
		return 'https://en.casacol.co/';
	}
}
