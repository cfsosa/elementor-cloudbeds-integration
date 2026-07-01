<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repository for reading and writing Cloudbeds connection records.
 */
class CBINT_Connection_Repository {

	/**
	 * Connection post type slug.
	 *
	 * @var string
	 */
	const POST_TYPE = 'cloudbeds_connection';

	/**
	 * Return the supported meta keys and their defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function get_meta_schema() {
		return [
			'property_id'            => '',
			'property_name'          => '',
			'auth_strategy'          => CBINT_Cloudbeds_Config::get_default_auth_strategy(),
			'partner_api_key'        => '',
			'oauth_access_token'     => '',
			'oauth_refresh_token'    => '',
			'oauth_token_expires'    => '',
			'legacy_x_api_key'       => '',
			'connection_status'      => 'not_configured',
			'last_verified_at'       => '',
			'last_failed_at'         => '',
			'last_error_code'        => '',
			'last_error_message'     => '',
			'recent_errors'          => [],
			'connection_created_at'  => '',
			'connection_updated_at'  => '',
			'migration_status'       => '',
			'migration_version'      => '',
		];
	}

	/**
	 * Return normalized connection data.
	 *
	 * @param int  $connection_id Connection post ID.
	 * @param bool $mask_secrets Whether to mask secrets.
	 * @return array<string, mixed>
	 */
	public function get_connection( $connection_id, $mask_secrets = false ) {
		$connection_id = (int) $connection_id;
		$defaults      = $this->get_connection_defaults();
		$post          = get_post( $connection_id );

		if ( ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type ) {
			return $defaults;
		}

		$connection = $defaults;

		$connection['id']            = $connection_id;
		$connection['post_id']       = $connection_id;
		$connection['post_status']   = sanitize_key( (string) $post->post_status );
		$connection['name']          = sanitize_text_field( get_the_title( $connection_id ) );
		$connection['admin_edit_url']= esc_url_raw( (string) get_edit_post_link( $connection_id, 'raw' ) );

		foreach ( $this->get_meta_schema() as $meta_key => $default ) {
			$connection[ $meta_key ] = $this->normalize_meta_value( $meta_key, get_post_meta( $connection_id, $meta_key, true ), $default );
		}

		if ( $mask_secrets ) {
			$connection = $this->mask_connection_secrets( $connection );
		}

		return $connection;
	}

	/**
	 * Persist normalized connection data.
	 *
	 * @param int                  $connection_id Connection post ID.
	 * @param array<string, mixed> $data Normalized data.
	 * @return array<string, mixed>
	 */
	public function save_connection( $connection_id, array $data ) {
		$connection_id = (int) $connection_id;

		if ( $connection_id <= 0 || self::POST_TYPE !== get_post_type( $connection_id ) ) {
			return $this->get_connection_defaults();
		}

		$existing = $this->get_connection( $connection_id, false );
		$merged   = array_merge( $existing, $data );

		if ( ! empty( $merged['name'] ) ) {
			wp_update_post(
				[
					'ID'         => $connection_id,
					'post_title' => sanitize_text_field( (string) $merged['name'] ),
				]
			);
		}

		if ( empty( $existing['connection_created_at'] ) ) {
			$merged['connection_created_at'] = current_time( 'mysql' );
		}

		$merged['connection_updated_at'] = current_time( 'mysql' );

		foreach ( $this->get_meta_schema() as $meta_key => $default ) {
			if ( ! array_key_exists( $meta_key, $merged ) ) {
				continue;
			}

			update_post_meta(
				$connection_id,
				$meta_key,
				$this->normalize_meta_value( $meta_key, $merged[ $meta_key ], $default )
			);
		}

		return $this->get_connection( $connection_id, false );
	}

	/**
	 * Create a new connection entity.
	 *
	 * @param array<string, mixed> $data Initial data.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create_connection( array $data ) {
		$name = sanitize_text_field( (string) ( $data['name'] ?? '' ) );

		if ( '' === $name ) {
			$name = __( 'Migrated Cloudbeds Connection', 'elementor-cloudbeds-integration' );
		}

		$connection_id = wp_insert_post(
			[
				'post_type'   => self::POST_TYPE,
				'post_status' => 'publish',
				'post_title'  => $name,
			],
			true
		);

		if ( is_wp_error( $connection_id ) ) {
			return $connection_id;
		}

		return $this->save_connection( (int) $connection_id, $data );
	}

	/**
	 * Return a sanitized admin representation of a connection.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return array<string, mixed>
	 */
	public function get_connection_for_admin( $connection_id ) {
		$connection = $this->get_connection( $connection_id, true );

		$connection['secrets'] = [
			'partner_api_key_masked'    => $this->mask_secret( (string) ( $connection['partner_api_key_raw'] ?? '' ) ),
			'oauth_access_token_masked' => $this->mask_secret( (string) ( $connection['oauth_access_token_raw'] ?? '' ) ),
			'oauth_refresh_token_masked'=> $this->mask_secret( (string) ( $connection['oauth_refresh_token_raw'] ?? '' ) ),
			'legacy_x_api_key_masked'   => $this->mask_secret( (string) ( $connection['legacy_x_api_key_raw'] ?? '' ) ),
		];

		unset(
			$connection['partner_api_key_raw'],
			$connection['oauth_access_token_raw'],
			$connection['oauth_refresh_token_raw'],
			$connection['legacy_x_api_key_raw']
		);

		return $connection;
	}

	/**
	 * Return whether a post is a connection entity.
	 *
	 * @param int $connection_id Post ID.
	 * @return bool
	 */
	public function is_connection( $connection_id ) {
		return self::POST_TYPE === get_post_type( (int) $connection_id );
	}

	/**
	 * Return default connection data.
	 *
	 * @return array<string, mixed>
	 */
	protected function get_connection_defaults() {
		return array_merge(
			[
				'id'             => 0,
				'post_id'        => 0,
				'post_status'    => '',
				'name'           => '',
				'admin_edit_url' => '',
			],
			$this->get_meta_schema()
		);
	}

	/**
	 * Normalize meta values according to their expected storage type.
	 *
	 * @param string $meta_key Meta key.
	 * @param mixed  $value Raw value.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	protected function normalize_meta_value( $meta_key, $value, $default ) {
		switch ( $meta_key ) {
			case 'recent_errors':
				return $this->normalize_recent_errors( $value );

			case 'request_timeout':
				return max( 1, (int) $value );

			case 'last_error_message':
				return sanitize_textarea_field( (string) $value );

			default:
				if ( is_numeric( $default ) ) {
					return (int) $value;
				}

				return sanitize_text_field( (string) $value );
		}
	}

	/**
	 * Normalize stored recent error entries for safe admin display.
	 *
	 * @param mixed $value Raw meta value.
	 * @return array<int, array<string, string>>
	 */
	protected function normalize_recent_errors( $value ) {
		if ( ! is_array( $value ) ) {
			return [];
		}

		$errors = [];

		foreach ( $value as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$errors[] = [
				'timestamp' => sanitize_text_field( (string) ( $entry['timestamp'] ?? '' ) ),
				'code'      => sanitize_key( (string) ( $entry['code'] ?? '' ) ),
				'message'   => sanitize_textarea_field( (string) ( $entry['message'] ?? '' ) ),
				'context'   => sanitize_text_field( (string) ( $entry['context'] ?? '' ) ),
			];
		}

		return array_values( $errors );
	}

	/**
	 * Mask secret values for admin exposure.
	 *
	 * @param array<string, mixed> $connection Connection array.
	 * @return array<string, mixed>
	 */
	protected function mask_connection_secrets( array $connection ) {
		$secret_keys = [
			'partner_api_key',
			'oauth_access_token',
			'oauth_refresh_token',
			'legacy_x_api_key',
		];

		foreach ( $secret_keys as $secret_key ) {
			$raw_key                    = $secret_key . '_raw';
			$connection[ $raw_key ]     = (string) ( $connection[ $secret_key ] ?? '' );
			$connection[ $secret_key ]  = $this->mask_secret( (string) $connection[ $secret_key ] );
		}

		return $connection;
	}

	/**
	 * Mask a secret value.
	 *
	 * @param string $value Raw secret.
	 * @return string
	 */
	public function mask_secret( $value ) {
		$value  = (string) $value;
		$length = strlen( $value );

		if ( '' === $value ) {
			return '';
		}

		if ( $length <= 4 ) {
			return str_repeat( '*', max( 4, $length ) );
		}

		return substr( $value, 0, 4 ) . str_repeat( '*', max( 4, $length - 8 ) ) . substr( $value, -4 );
	}
}
