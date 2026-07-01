<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Centralized defaults for future Cloudbeds configuration.
 */
class CBINT_Cloudbeds_Config {

	/**
	 * Return stable option keys and default values without changing runtime reads yet.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return [
			'client_id_option'                  => 'cbint_cloudbeds_client_id',
			'client_secret_option'              => 'cbint_cloudbeds_client_secret',
			'default_auth_strategy_option'      => 'cbint_cloudbeds_default_auth_strategy',
			'api_base_url_option'               => 'cbint_cloudbeds_api_base_url',
			'request_timeout_option'            => 'cbint_cloudbeds_request_timeout',
			'debug_logging_option'              => 'cbint_cloudbeds_debug_logging',
			'log_retention_days_option'         => 'cbint_cloudbeds_log_retention_days',
			'default_auth_strategy'             => 'partner_api_key',
			'api_base_url'                      => 'https://api.cloudbeds.com/api/v1.3',
			'request_timeout'                   => 30,
			'debug_logging'                     => false,
			'log_retention_days'                => 14,
			'authorization_url'                 => 'https://hotels.cloudbeds.com/connect',
			'callback_state_ttl'                => 900,
			'redirect_action'                   => 'cbint_cloudbeds_callback',
			'legacy_booking_connection_meta_key'=> 'cbint_cloudbeds_connection_id',
			'logger_option'                     => 'cbint_cloudbeds_logs',
			'booking_migration_status_meta_key' => '_cbint_cloudbeds_migration_status',
			'booking_migration_version_meta_key'=> '_cbint_cloudbeds_migration_version',
			'booking_migration_date_meta_key'   => '_cbint_cloudbeds_migration_date',
			'booking_migration_connection_meta_key' => '_cbint_cloudbeds_migration_connection_id',
			'booking_migration_previous_connection_meta_key' => '_cbint_cloudbeds_migration_previous_connection_id',
			'booking_migration_error_meta_key'  => '_cbint_cloudbeds_migration_error',
			'booking_migration_strategy_meta_key' => '_cbint_cloudbeds_migration_strategy',
		];
	}

	/**
	 * Fetch one default value by key.
	 *
	 * @param string $key Default map key.
	 * @param mixed  $fallback Fallback value.
	 * @return mixed
	 */
	public static function get_default( $key, $fallback = null ) {
		$defaults = self::get_defaults();

		if ( array_key_exists( $key, $defaults ) ) {
			return $defaults[ $key ];
		}

		return $fallback;
	}

	/**
	 * Future global callback URI used by the connection flow.
	 *
	 * @return string
	 */
	public static function get_callback_url() {
		if ( ! function_exists( 'admin_url' ) ) {
			return '';
		}

		return (string) admin_url(
			sprintf(
				'admin-post.php?action=%s',
				rawurlencode( (string) self::get_default( 'redirect_action', 'cbint_cloudbeds_callback' ) )
			)
		);
	}

	/**
	 * Return the configured Cloudbeds authorization URL.
	 *
	 * @return string
	 */
	public static function get_authorization_url() {
		return esc_url_raw(
			(string) self::get_default( 'authorization_url', 'https://hotels.cloudbeds.com/connect' )
		);
	}

	/**
	 * Return the OAuth callback state TTL in seconds.
	 *
	 * @return int
	 */
	public static function get_callback_state_ttl() {
		return max( 60, (int) self::get_default( 'callback_state_ttl', 900 ) );
	}

	/**
	 * Return the configured Cloudbeds API base URL.
	 *
	 * @return string
	 */
	public static function get_api_base_url() {
		$option_key = (string) self::get_default( 'api_base_url_option', '' );
		$default    = (string) self::get_default( 'api_base_url', '' );

		if ( $option_key !== '' && function_exists( 'get_option' ) ) {
			$value = get_option( $option_key, $default );

			if ( is_string( $value ) && $value !== '' ) {
				return untrailingslashit( $value );
			}
		}

		return untrailingslashit( $default );
	}

	/**
	 * Return the configured request timeout.
	 *
	 * @return int
	 */
	public static function get_request_timeout() {
		$option_key = (string) self::get_default( 'request_timeout_option', '' );
		$default    = (int) self::get_default( 'request_timeout', 30 );

		if ( $option_key !== '' && function_exists( 'get_option' ) ) {
			$value = (int) get_option( $option_key, $default );

			if ( $value > 0 ) {
				return $value;
			}
		}

		return max( 1, $default );
	}

	/**
	 * Return the configured default authentication strategy.
	 *
	 * @return string
	 */
	public static function get_default_auth_strategy() {
		$option_key = (string) self::get_default( 'default_auth_strategy_option', '' );
		$default    = sanitize_key( (string) self::get_default( 'default_auth_strategy', 'partner_api_key' ) );

		if ( $option_key !== '' && function_exists( 'get_option' ) ) {
			$value = sanitize_key( (string) get_option( $option_key, $default ) );

			if ( in_array( $value, [ 'partner_api_key', 'oauth', 'legacy_x_api_key' ], true ) ) {
				return $value;
			}
		}

		return $default;
	}

	/**
	 * Return the configured debug logging flag.
	 *
	 * @return bool
	 */
	public static function is_debug_logging_enabled() {
		$option_key = (string) self::get_default( 'debug_logging_option', '' );
		$default    = ! empty( self::get_default( 'debug_logging', false ) );

		if ( $option_key !== '' && function_exists( 'get_option' ) ) {
			return ! empty( get_option( $option_key, $default ? '1' : '0' ) );
		}

		return $default;
	}

	/**
	 * Return the configured log retention period in days.
	 *
	 * @return int
	 */
	public static function get_log_retention_days() {
		$option_key = (string) self::get_default( 'log_retention_days_option', '' );
		$default    = max( 1, (int) self::get_default( 'log_retention_days', 14 ) );

		if ( $option_key !== '' && function_exists( 'get_option' ) ) {
			$value = (int) get_option( $option_key, $default );

			if ( $value > 0 ) {
				return $value;
			}
		}

		return $default;
	}

	/**
	 * Return the configured Cloudbeds client ID.
	 *
	 * @return string
	 */
	public static function get_client_id() {
		return self::get_string_option(
			(string) self::get_default( 'client_id_option', '' )
		);
	}

	/**
	 * Return the configured Cloudbeds client secret.
	 *
	 * @return string
	 */
	public static function get_client_secret() {
		return self::get_string_option(
			(string) self::get_default( 'client_secret_option', '' )
		);
	}

	/**
	 * Return the relevant option keys for settings page registration.
	 *
	 * @return array<string, string>
	 */
	public static function get_option_keys() {
		return [
			'client_id'             => (string) self::get_default( 'client_id_option', '' ),
			'client_secret'         => (string) self::get_default( 'client_secret_option', '' ),
			'default_auth_strategy' => (string) self::get_default( 'default_auth_strategy_option', '' ),
			'api_base_url'          => (string) self::get_default( 'api_base_url_option', '' ),
			'request_timeout'       => (string) self::get_default( 'request_timeout_option', '' ),
			'debug_logging'         => (string) self::get_default( 'debug_logging_option', '' ),
			'log_retention_days'    => (string) self::get_default( 'log_retention_days_option', '' ),
		];
	}

	/**
	 * Read a string option safely.
	 *
	 * @param string $option_key Option name.
	 * @return string
	 */
	protected static function get_string_option( $option_key ) {
		if ( '' === $option_key || ! function_exists( 'get_option' ) ) {
			return '';
		}

		return sanitize_text_field( (string) get_option( $option_key, '' ) );
	}
}
