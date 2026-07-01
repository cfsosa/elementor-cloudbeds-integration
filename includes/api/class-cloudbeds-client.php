<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared Cloudbeds HTTP client for future service-layer migrations.
 */
class CBINT_Cloudbeds_Client {

	/**
	 * Base URL for Cloudbeds API requests.
	 *
	 * @var string
	 */
	protected $base_url = '';

	/**
	 * Request timeout in seconds.
	 *
	 * @var int
	 */
	protected $timeout = 30;

	/**
	 * Logger instance used for sanitized diagnostics.
	 *
	 * @var CBINT_Logger
	 */
	protected $logger;

	/**
	 * Constructor.
	 *
	 * @param array<string, mixed> $args Client configuration.
	 * @param CBINT_Logger|null    $logger Logger instance.
	 */
	public function __construct( array $args = [], ?CBINT_Logger $logger = null ) {
		$this->base_url = untrailingslashit(
			(string) ( $args['base_url'] ?? CBINT_Cloudbeds_Config::get_api_base_url() )
		);
		$this->timeout  = max(
			1,
			(int) ( $args['timeout'] ?? CBINT_Cloudbeds_Config::get_request_timeout() )
		);
		$this->logger   = $logger ?: new CBINT_Null_Logger();
	}

	/**
	 * Execute a GET request against a named Cloudbeds endpoint.
	 *
	 * @param string               $endpoint Endpoint name.
	 * @param array<string, mixed> $args Request arguments.
	 * @return array<string, mixed>
	 */
	public function get( $endpoint, array $args = [] ) {
		return $this->request( 'GET', $endpoint, $args );
	}

	/**
	 * Execute a POST request against a named Cloudbeds endpoint.
	 *
	 * @param string               $endpoint Endpoint name.
	 * @param array<string, mixed> $args Request arguments.
	 * @return array<string, mixed>
	 */
	public function post( $endpoint, array $args = [] ) {
		return $this->request( 'POST', $endpoint, $args );
	}

	/**
	 * Execute a request against a named Cloudbeds endpoint.
	 *
	 * @param string               $method HTTP method.
	 * @param string               $endpoint Endpoint name.
	 * @param array<string, mixed> $args Request arguments.
	 * @return array<string, mixed>
	 */
	public function request( $method, $endpoint, array $args = [] ) {
		$query = isset( $args['query'] ) && is_array( $args['query'] ) ? $args['query'] : [];
		$url   = $this->build_endpoint_url( $endpoint, $query );

		return $this->request_url( $method, $url, $args );
	}

	/**
	 * Execute a request against an already-built URL.
	 *
	 * @param string               $method HTTP method.
	 * @param string               $url Absolute request URL.
	 * @param array<string, mixed> $args Request arguments.
	 * @return array<string, mixed>
	 */
	public function request_url( $method, $url, array $args = [] ) {
		$method     = strtoupper( sanitize_key( (string) $method ) );
		$correlation_id = ! empty( $args['correlation_id'] )
			? sanitize_text_field( (string) $args['correlation_id'] )
			: wp_generate_uuid4();
		$started_at = microtime( true );
		$provider_headers = $this->resolve_provider_headers( $args );

		if ( is_wp_error( $provider_headers ) ) {
			return CBINT_Cloudbeds_Response::from_wp_error( $provider_headers );
		}

		$headers    = $this->build_headers( $args, $provider_headers );
		$body       = $this->normalize_body( $args, $headers );
		$timeout    = isset( $args['timeout'] ) ? max( 1, (int) $args['timeout'] ) : $this->timeout;
		$request    = [
			'method'  => $method,
			'timeout' => $timeout,
			'headers' => $headers,
		];

		if ( null !== $body ) {
			$request['body'] = $body;
		}

		$this->log_request(
			'debug',
			'Dispatching Cloudbeds request.',
			$method,
			$url,
			[
				'timeout'  => $timeout,
				'headers'  => $headers,
				'has_body' => null !== $body,
				'correlation_id' => $correlation_id,
			]
		);

		if ( 'GET' === $method ) {
			$remote = wp_remote_get( $url, $request );
		} elseif ( 'POST' === $method ) {
			$remote = wp_remote_post( $url, $request );
		} else {
			$remote = wp_remote_request( $url, $request );
		}

		if ( is_wp_error( $remote ) ) {
			$this->log_request(
				'error',
				'Cloudbeds request failed before receiving a response.',
				$method,
				$url,
				[
					'error_code' => $remote->get_error_code(),
					'message'    => $remote->get_error_message(),
					'duration_ms' => (int) round( ( microtime( true ) - $started_at ) * 1000 ),
					'correlation_id' => $correlation_id,
				]
			);

			return CBINT_Cloudbeds_Response::from_wp_error( $remote );
		}

		return $this->normalize_remote_response( $method, $url, $remote, $correlation_id, $started_at );
	}

	/**
	 * Build a full endpoint URL from the configured base URL.
	 *
	 * @param string               $endpoint Endpoint name.
	 * @param array<string, mixed> $query Query arguments.
	 * @return string
	 */
	public function build_endpoint_url( $endpoint, array $query = [] ) {
		$endpoint = ltrim( (string) $endpoint, '/' );
		$url      = trailingslashit( $this->base_url ) . $endpoint;

		if ( ! empty( $query ) ) {
			$url = add_query_arg( $query, $url );
		}

		return $url;
	}

	/**
	 * Build request headers from normalized request arguments.
	 *
	 * @param array<string, mixed>  $args Request arguments.
	 * @param array<string, string> $provider_headers Provider-resolved auth headers.
	 * @return array<string, string>
	 */
	protected function build_headers( array $args, array $provider_headers = [] ) {
		$headers = [
			'Accept' => 'application/json',
		];

		if ( ! empty( $args['headers'] ) && is_array( $args['headers'] ) ) {
			foreach ( $args['headers'] as $key => $value ) {
				if ( is_int( $key ) || ! is_string( $key ) ) {
					continue;
				}

				$headers[ $key ] = (string) $value;
			}
		}

		foreach ( $provider_headers as $key => $value ) {
			$headers[ $key ] = (string) $value;
		}

		if ( empty( $provider_headers ) && ! empty( $args['authorization'] ) ) {
			$headers['Authorization'] = (string) $args['authorization'];
		} elseif ( empty( $provider_headers ) && ! empty( $args['bearer_token'] ) ) {
			$headers['Authorization'] = 'Bearer ' . sanitize_text_field( (string) $args['bearer_token'] );
		}

		if ( empty( $provider_headers ) && ! empty( $args['legacy_api_key'] ) ) {
			$headers['x-api-key'] = sanitize_text_field( (string) $args['legacy_api_key'] );
		}

		if ( ! empty( $args['form_encoded'] ) ) {
			$headers['Content-Type'] = 'application/x-www-form-urlencoded';
		}

		return $headers;
	}

	/**
	 * Resolve provider-driven auth headers when a provider is supplied.
	 *
	 * @param array<string, mixed> $args Request arguments.
	 * @return array<string, string>|WP_Error
	 */
	protected function resolve_provider_headers( array $args ) {
		if ( empty( $args['auth_provider'] ) ) {
			return [];
		}

		$provider = $args['auth_provider'];

		if ( ! $provider instanceof CBINT_Authentication_Provider ) {
			return new WP_Error( 'cbint_invalid_auth_provider', 'Cloudbeds request received an invalid authentication provider.' );
		}

		$headers = $provider->get_auth_headers();

		if ( ! empty( $headers ) ) {
			return $headers;
		}

		$error = $provider->get_last_error();

		if ( $error instanceof WP_Error ) {
			return $error;
		}

		return new WP_Error( 'cbint_auth_unavailable', 'Cloudbeds authentication is not available.' );
	}

	/**
	 * Normalize request bodies for the WordPress HTTP API.
	 *
	 * @param array<string, mixed>        $args Request arguments.
	 * @param array<string, string>|mixed $headers Request headers.
	 * @return array<string, mixed>|string|null
	 */
	protected function normalize_body( array $args, $headers ) {
		if ( ! array_key_exists( 'body', $args ) ) {
			return null;
		}

		$body = $args['body'];

		if (
			is_array( $body ) &&
			! empty( $headers['Content-Type'] ) &&
			'application/x-www-form-urlencoded' === strtolower( (string) $headers['Content-Type'] )
		) {
			return http_build_query( $body );
		}

		return $body;
	}

	/**
	 * Normalize a WordPress HTTP response into the shared response shape.
	 *
	 * @param string               $method HTTP method.
	 * @param string               $url Request URL.
	 * @param array<string, mixed> $remote Remote response.
	 * @return array<string, mixed>
	 */
	protected function normalize_remote_response( $method, $url, array $remote, $correlation_id = '', $started_at = null ) {
		$status_code = (int) wp_remote_retrieve_response_code( $remote );
		$body        = (string) wp_remote_retrieve_body( $remote );
		$decoded     = null;
		$duration_ms = null !== $started_at ? (int) round( ( microtime( true ) - (float) $started_at ) * 1000 ) : null;

		if ( '' !== $body ) {
			$decoded = json_decode( $body, true );
		} else {
			$decoded = [];
		}

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $decoded ) ) {
			$message = 'Cloudbeds returned an invalid response.';

			$this->log_request(
				'error',
				$message,
				$method,
				$url,
				[
					'status_code' => $status_code,
					'body'        => $body,
					'duration_ms' => $duration_ms,
					'correlation_id' => $correlation_id,
				]
			);

			return CBINT_Cloudbeds_Response::error(
				'cbint_cloudbeds_invalid_json',
				$message,
				$status_code > 0 ? $status_code : 502
			);
		}

		if ( $status_code < 200 || $status_code >= 300 ) {
			$message = $this->extract_error_message( $decoded );

			$this->log_request(
				'error',
				'Cloudbeds request returned a non-success status.',
				$method,
				$url,
				[
					'status_code' => $status_code,
					'response'    => $decoded,
					'duration_ms' => $duration_ms,
					'correlation_id' => $correlation_id,
				]
			);

			return CBINT_Cloudbeds_Response::error(
				'cbint_cloudbeds_http_error',
				$message,
				$status_code,
				$decoded
			);
		}

		$this->log_request(
			'debug',
			'Cloudbeds request completed successfully.',
			$method,
			$url,
			[
				'status_code' => $status_code,
				'duration_ms' => $duration_ms,
				'correlation_id' => $correlation_id,
			]
		);

		return CBINT_Cloudbeds_Response::success( $decoded, $status_code );
	}

	/**
	 * Extract a human-readable error message from a decoded API payload.
	 *
	 * @param array<string, mixed> $decoded Decoded API payload.
	 * @return string
	 */
	protected function extract_error_message( array $decoded ) {
		foreach ( [ 'message', 'error', 'description' ] as $key ) {
			if ( ! empty( $decoded[ $key ] ) && is_string( $decoded[ $key ] ) ) {
				return $decoded[ $key ];
			}
		}

		return 'Cloudbeds request failed.';
	}

	/**
	 * Emit sanitized request logs without leaking credentials.
	 *
	 * @param string               $level Logging level.
	 * @param string               $message Log message.
	 * @param string               $method HTTP method.
	 * @param string               $url Request URL.
	 * @param array<string, mixed> $context Additional log context.
	 * @return void
	 */
	protected function log_request( $level, $message, $method, $url, array $context = [] ) {
		$this->logger->log(
			$level,
			$message,
			CBINT_Log_Sanitizer::sanitize_context(
				array_merge(
					[
						'method' => $method,
						'url'    => $url,
					],
					$context
				)
			)
		);
	}
}
