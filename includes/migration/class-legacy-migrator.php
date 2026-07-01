<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reversible migrator for legacy booking credentials.
 */
class CBINT_Legacy_Migrator {

	/**
	 * Migration version label.
	 *
	 * @var string
	 */
	const MIGRATION_VERSION = '1.9.0';

	/**
	 * Run a migration mode.
	 *
	 * @param string $mode Operation mode.
	 * @return array<string, mixed>
	 */
	public function run( $mode ) {
		$mode    = sanitize_key( (string) $mode );
		$dry_run = 'dry_run' === $mode;
		$report  = new CBINT_Migration_Report( $mode, $dry_run );
		$post_ids = $this->get_target_booking_ids( $mode );

		cbint_get_logger()->log(
			'info',
			'Cloudbeds migration run started.',
			[
				'mode'      => $mode,
				'dry_run'   => $dry_run,
				'booking_count' => count( $post_ids ),
			]
		);

		foreach ( $post_ids as $post_id ) {
			switch ( $mode ) {
				case 'dry_run':
				case 'migrate':
					$report->add_item( $this->migrate_booking( $post_id, $dry_run ) );
					break;

				case 'verify':
					$report->add_item( $this->verify_booking( $post_id ) );
					break;

				case 'retry':
					$report->add_item( $this->migrate_booking( $post_id, false, true ) );
					break;

				case 'rollback':
					$report->add_item( $this->rollback_booking( $post_id, $dry_run ) );
					break;
			}
		}

		$payload = $report->to_array();

		cbint_get_logger()->log(
			'info',
			'Cloudbeds migration run finished.',
			[
				'mode'    => $mode,
				'summary' => $payload['summary'],
			]
		);

		return $payload;
	}

	/**
	 * Return all booking IDs relevant to a migration mode.
	 *
	 * @param string $mode Operation mode.
	 * @return int[]
	 */
	protected function get_target_booking_ids( $mode ) {
		$args = [
			'post_type'      => 'booking',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'orderby'        => 'ID',
			'order'          => 'ASC',
		];

		switch ( $mode ) {
			case 'retry':
				$args['meta_query'] = [
					[
						'key'     => $this->get_meta_key( 'booking_migration_status_meta_key' ),
						'value'   => [ 'failed', 'requires_migration' ],
						'compare' => 'IN',
					],
				];
				break;

			case 'verify':
			case 'rollback':
				$args['meta_query'] = [
					[
						'key'     => $this->get_meta_key( 'booking_migration_version_meta_key' ),
						'compare' => 'EXISTS',
					],
				];
				break;
		}

		$post_ids = get_posts( $args );

		return array_map( 'intval', is_array( $post_ids ) ? $post_ids : [] );
	}

	/**
	 * Migrate one booking into a reusable connection.
	 *
	 * @param int  $post_id Booking post ID.
	 * @param bool $dry_run Whether to persist changes.
	 * @param bool $force Whether to ignore prior failed status.
	 * @return array<string, mixed>
	 */
	protected function migrate_booking( $post_id, $dry_run = false, $force = false ) {
		$post_id  = (int) $post_id;
		$source   = cbint_get_booking_source( $post_id );
		$post     = get_post( $post_id );
		$analysis = $this->analyze_booking_source( $source );
		$item     = [
			'booking_id'    => $post_id,
			'booking_title' => $post ? get_the_title( $post_id ) : '',
			'status'        => 'skipped',
			'message'       => '',
			'connection_id' => 0,
			'strategy'      => $analysis['strategy'],
			'used_existing' => false,
			'created_new'   => false,
		];

		if ( ! $post || 'booking' !== $post->post_type ) {
			$item['status']  = 'failed';
			$item['message'] = 'Booking record could not be loaded.';
			return $item;
		}

		if ( empty( $analysis['has_legacy_credentials'] ) ) {
			$item['status']  = ! empty( $source['connection_id'] ) ? 'verified' : 'skipped';
			$item['message'] = ! empty( $source['connection_id'] )
				? 'Booking already uses a Cloudbeds connection and has no legacy credentials.'
				: 'No legacy Cloudbeds credentials were detected.';
			$item['connection_id'] = (int) ( $source['connection_id'] ?? 0 );
			return $item;
		}

		if ( '' === $analysis['strategy'] ) {
			$item['status']  = 'failed';
			$item['message'] = 'Legacy credentials were detected but no supported authentication strategy could be inferred.';

			if ( ! $dry_run ) {
				$this->write_booking_migration_meta(
					$post_id,
					[
						'status'  => 'failed',
						'error'   => $item['message'],
						'strategy'=> '',
					]
				);
			}

			return $item;
		}

		if ( ! empty( $source['connection_id'] ) && ! $force ) {
			$item['status']       = 'verified';
			$item['message']      = 'Booking already has an assigned Cloudbeds connection.';
			$item['connection_id']= (int) $source['connection_id'];
			return $item;
		}

		$matched_connection = $this->find_matching_connection( $analysis );
		$connection         = $matched_connection;

		if ( empty( $matched_connection['id'] ) ) {
			$connection = $this->create_connection_from_analysis( $post_id, $analysis, $dry_run );

			if ( is_wp_error( $connection ) ) {
				$item['status']  = 'failed';
				$item['message'] = $connection->get_error_message();

				if ( ! $dry_run ) {
					$this->write_booking_migration_meta(
						$post_id,
						[
							'status'   => 'failed',
							'error'    => $item['message'],
							'strategy' => $analysis['strategy'],
						]
					);
				}

				return $item;
			}

			$item['created_new'] = true;
		} else {
			$item['used_existing'] = true;
		}

		$item['connection_id'] = (int) ( $connection['id'] ?? 0 );

		if ( ! $dry_run && $item['connection_id'] <= 0 ) {
			$item['status']  = 'failed';
			$item['message'] = 'Migration could not resolve a valid Cloudbeds connection.';
			return $item;
		}

		if ( ! $dry_run ) {
			$previous_connection_id = cbint_get_booking_connection_id( $post_id );
			$this->assign_connection_to_booking( $post_id, $item['connection_id'] );
			$this->write_booking_migration_meta(
				$post_id,
				[
					'status'                => 'migrated',
					'connection_id'         => $item['connection_id'],
					'previous_connection_id'=> $previous_connection_id,
					'strategy'              => $analysis['strategy'],
					'error'                 => '',
				]
			);
		}

		$item['status']  = 'migrated';
		$item['message'] = $dry_run
			? ( $item['used_existing']
				? 'Dry run matched this booking to an existing Cloudbeds connection.'
				: 'Dry run would create a reusable Cloudbeds connection for this booking.' )
			: 'Booking migrated to a reusable Cloudbeds connection.';

		cbint_get_logger()->log(
			'info',
			'Legacy booking migration evaluated.',
			[
				'booking_id'      => $post_id,
				'connection_id'   => $item['connection_id'],
				'migration_mode'  => $dry_run ? 'dry_run' : 'migrate',
				'strategy'        => $analysis['strategy'],
				'used_existing'   => $item['used_existing'],
				'created_new'     => $item['created_new'],
			]
		);

		return $item;
	}

	/**
	 * Verify one migrated booking.
	 *
	 * @param int $post_id Booking post ID.
	 * @return array<string, mixed>
	 */
	protected function verify_booking( $post_id ) {
		$post_id        = (int) $post_id;
		$migration_meta = $this->get_booking_migration_meta( $post_id );
		$source         = cbint_get_booking_source( $post_id );
		$connection_id  = (int) ( $migration_meta['connection_id'] ?: $source['connection_id'] );
		$item           = [
			'booking_id'    => $post_id,
			'booking_title' => get_the_title( $post_id ),
			'status'        => 'failed',
			'message'       => '',
			'connection_id' => $connection_id,
			'strategy'      => sanitize_key( (string) ( $migration_meta['strategy'] ?? '' ) ),
			'used_existing' => false,
			'created_new'   => false,
		];

		if ( $connection_id <= 0 ) {
			$item['message'] = 'No migrated Cloudbeds connection is recorded for this booking.';
			return $item;
		}

		if ( ! cbint_get_connection_service()->is_connection( $connection_id ) ) {
			$item['message'] = 'The recorded Cloudbeds connection no longer exists.';
			return $item;
		}

		if ( (int) cbint_get_booking_connection_id( $post_id ) !== $connection_id ) {
			$item['message'] = 'Booking assignment no longer matches the recorded migrated connection.';
			return $item;
		}

		$item['status']  = 'verified';
		$item['message'] = 'Migration metadata and booking assignment are consistent.';

		$this->write_booking_migration_meta(
			$post_id,
			[
				'status'        => 'verified',
				'connection_id' => $connection_id,
				'strategy'      => $item['strategy'],
				'error'         => '',
			]
		);

		return $item;
	}

	/**
	 * Roll back one migrated booking.
	 *
	 * @param int  $post_id Booking post ID.
	 * @param bool $dry_run Whether to persist changes.
	 * @return array<string, mixed>
	 */
	protected function rollback_booking( $post_id, $dry_run = false ) {
		$post_id        = (int) $post_id;
		$migration_meta = $this->get_booking_migration_meta( $post_id );
		$connection_id  = (int) $migration_meta['connection_id'];
		$previous_id    = (int) $migration_meta['previous_connection_id'];
		$item           = [
			'booking_id'    => $post_id,
			'booking_title' => get_the_title( $post_id ),
			'status'        => 'skipped',
			'message'       => '',
			'connection_id' => $connection_id,
			'strategy'      => sanitize_key( (string) ( $migration_meta['strategy'] ?? '' ) ),
			'used_existing' => false,
			'created_new'   => false,
		];

		if ( $connection_id <= 0 && $previous_id <= 0 ) {
			$item['message'] = 'No reversible migration metadata was recorded for this booking.';
			return $item;
		}

		if ( ! $dry_run ) {
			$this->assign_connection_to_booking( $post_id, $previous_id );
			$this->write_booking_migration_meta(
				$post_id,
				[
					'status'        => 'rolled_back',
					'connection_id' => $connection_id,
					'strategy'      => $item['strategy'],
					'error'         => '',
				]
			);

			if ( $connection_id > 0 ) {
				$this->maybe_trash_unused_migrated_connection( $connection_id );
			}
		}

		$item['status']  = 'rolled_back';
		$item['message'] = $dry_run
			? 'Dry run would restore the prior booking connection assignment.'
			: 'Booking connection assignment was rolled back to its prior state.';

		return $item;
	}

	/**
	 * Analyze a booking source for migratable credentials.
	 *
	 * @param array<string, mixed> $source Booking source data.
	 * @return array<string, mixed>
	 */
	protected function analyze_booking_source( array $source ) {
		$api_key       = sanitize_text_field( (string) ( $source['api_key'] ?? '' ) );
		$refresh_token = sanitize_text_field( (string) ( $source['refresh_token'] ?? '' ) );
		$client_id     = sanitize_text_field( (string) ( $source['client_id'] ?? '' ) );
		$client_secret = sanitize_text_field( (string) ( $source['client_secret'] ?? '' ) );
		$access_token  = sanitize_text_field( (string) ( $source['access_token'] ?? '' ) );
		$property_id   = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );
		$property_name = sanitize_text_field( (string) ( $source['property_name'] ?? '' ) );
		$strategy      = '';
		$credential    = '';

		if ( '' !== $api_key && 0 === strpos( $api_key, 'cbat_' ) ) {
			$strategy   = 'partner_api_key';
			$credential = $api_key;
		} elseif ( '' !== $refresh_token ) {
			$strategy   = 'oauth';
			$credential = $refresh_token;
		} elseif ( '' !== $api_key ) {
			$strategy   = 'legacy_x_api_key';
			$credential = $api_key;
		}

		return [
			'strategy'               => $strategy,
			'credential'             => $credential,
			'property_id'            => $property_id,
			'property_name'          => $property_name,
			'client_id'              => $client_id,
			'client_secret'          => $client_secret,
			'refresh_token'          => $refresh_token,
			'access_token'           => $access_token,
			'api_key'                => $api_key,
			'token_expires'          => sanitize_text_field( (string) ( $source['token_expires'] ?? '' ) ),
			'has_legacy_credentials' => ( '' !== $api_key || '' !== $refresh_token || '' !== $access_token || '' !== $client_id || '' !== $client_secret ),
			'signature'              => $this->build_signature(
				$strategy,
				$property_id,
				$credential,
				$client_id,
				$client_secret
			),
		];
	}

	/**
	 * Build a stable reusable signature.
	 *
	 * @param string $strategy Strategy name.
	 * @param string $property_id Property identifier.
	 * @param string $credential Primary credential.
	 * @param string $client_id OAuth client ID.
	 * @param string $client_secret OAuth client secret.
	 * @return string
	 */
	protected function build_signature( $strategy, $property_id, $credential, $client_id = '', $client_secret = '' ) {
		return sha1( implode( '|', [ $strategy, $property_id, $credential, $client_id, $client_secret ] ) );
	}

	/**
	 * Find an existing matching connection.
	 *
	 * @param array<string, mixed> $analysis Analyzed booking credentials.
	 * @return array<string, mixed>
	 */
	protected function find_matching_connection( array $analysis ) {
		if ( '' === (string) $analysis['strategy'] ) {
			return [];
		}

		$credential_key = $this->get_connection_credential_key( (string) $analysis['strategy'] );

		$query = [
			'post_type'      => CBINT_Connection_Repository::POST_TYPE,
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => [
				'relation' => 'AND',
				[
					'key'   => 'auth_strategy',
					'value' => $analysis['strategy'],
				],
				[
					'key'   => $credential_key,
					'value' => (string) $analysis['credential'],
				],
			],
		];

		if ( '' !== (string) $analysis['property_id'] ) {
			$query['meta_query'][] = [
				'key'   => 'property_id',
				'value' => (string) $analysis['property_id'],
			];
		}

		$matches = get_posts( $query );
		$match   = ! empty( $matches[0] ) ? cbint_get_connection_service()->get_connection( (int) $matches[0], 'raw' ) : [];

		if ( ! empty( $match['id'] ) ) {
			return $match;
		}

		if ( 'oauth' === $analysis['strategy'] && '' !== (string) $analysis['refresh_token'] ) {
			$fallback_matches = get_posts(
				[
					'post_type'      => CBINT_Connection_Repository::POST_TYPE,
					'post_status'    => 'any',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_query'     => [
						[
							'key'   => 'oauth_refresh_token',
							'value' => (string) $analysis['refresh_token'],
						],
					],
				]
			);

			if ( ! empty( $fallback_matches[0] ) ) {
				return cbint_get_connection_service()->get_connection( (int) $fallback_matches[0], 'raw' );
			}
		}

		return [];
	}

	/**
	 * Create a reusable connection from legacy booking credentials.
	 *
	 * @param int                  $post_id Booking post ID.
	 * @param array<string, mixed> $analysis Analyzed credential data.
	 * @param bool                 $dry_run Whether to persist the connection.
	 * @return array<string, mixed>|WP_Error
	 */
	protected function create_connection_from_analysis( $post_id, array $analysis, $dry_run = false ) {
		$title = trim(
			sprintf(
				'%s %s',
				get_the_title( $post_id ),
				__( 'Cloudbeds Connection', 'elementor-cloudbeds-integration' )
			)
		);

		$data = [
			'name'              => $title,
			'property_id'       => (string) $analysis['property_id'],
			'property_name'     => (string) $analysis['property_name'],
			'auth_strategy'     => (string) $analysis['strategy'],
			'connection_status' => '' !== (string) $analysis['property_id'] ? 'legacy' : 'not_configured',
			'migration_status'  => 'migrated',
			'migration_version' => self::MIGRATION_VERSION,
		];

		switch ( (string) $analysis['strategy'] ) {
			case 'partner_api_key':
				$data['partner_api_key'] = (string) $analysis['api_key'];
				break;

			case 'oauth':
				$data['oauth_access_token']  = (string) $analysis['access_token'];
				$data['oauth_refresh_token'] = (string) $analysis['refresh_token'];
				$data['oauth_token_expires'] = (string) $analysis['token_expires'];
				break;

			case 'legacy_x_api_key':
				$data['legacy_x_api_key'] = (string) $analysis['api_key'];
				break;
		}

		if ( $dry_run ) {
			return $data;
		}

		return cbint_get_connection_service()->create_connection( $data );
	}

	/**
	 * Assign a connection ID back to a booking.
	 *
	 * @param int $post_id Booking post ID.
	 * @param int $connection_id Connection ID.
	 * @return void
	 */
	protected function assign_connection_to_booking( $post_id, $connection_id ) {
		$meta_key = cbint_get_booking_connection_meta_key();

		if ( function_exists( 'carbon_set_post_meta' ) ) {
			carbon_set_post_meta( (int) $post_id, $meta_key, (int) $connection_id );
		} else {
			update_post_meta( (int) $post_id, $meta_key, (int) $connection_id );
		}
	}

	/**
	 * Write persistent booking migration metadata.
	 *
	 * @param int                  $post_id Booking post ID.
	 * @param array<string, mixed> $data Metadata payload.
	 * @return void
	 */
	protected function write_booking_migration_meta( $post_id, array $data ) {
		$post_id = (int) $post_id;

		update_post_meta( $post_id, $this->get_meta_key( 'booking_migration_status_meta_key' ), sanitize_text_field( (string) ( $data['status'] ?? '' ) ) );
		update_post_meta( $post_id, $this->get_meta_key( 'booking_migration_version_meta_key' ), self::MIGRATION_VERSION );
		update_post_meta( $post_id, $this->get_meta_key( 'booking_migration_date_meta_key' ), current_time( 'mysql' ) );
		update_post_meta( $post_id, $this->get_meta_key( 'booking_migration_connection_meta_key' ), (int) ( $data['connection_id'] ?? 0 ) );
		update_post_meta( $post_id, $this->get_meta_key( 'booking_migration_previous_connection_meta_key' ), (int) ( $data['previous_connection_id'] ?? 0 ) );
		update_post_meta( $post_id, $this->get_meta_key( 'booking_migration_error_meta_key' ), sanitize_textarea_field( (string) ( $data['error'] ?? '' ) ) );
		update_post_meta( $post_id, $this->get_meta_key( 'booking_migration_strategy_meta_key' ), sanitize_key( (string) ( $data['strategy'] ?? '' ) ) );
	}

	/**
	 * Read booking migration metadata.
	 *
	 * @param int $post_id Booking post ID.
	 * @return array<string, mixed>
	 */
	protected function get_booking_migration_meta( $post_id ) {
		$post_id = (int) $post_id;

		return [
			'status'                 => sanitize_text_field( (string) get_post_meta( $post_id, $this->get_meta_key( 'booking_migration_status_meta_key' ), true ) ),
			'version'                => sanitize_text_field( (string) get_post_meta( $post_id, $this->get_meta_key( 'booking_migration_version_meta_key' ), true ) ),
			'date'                   => sanitize_text_field( (string) get_post_meta( $post_id, $this->get_meta_key( 'booking_migration_date_meta_key' ), true ) ),
			'connection_id'          => (int) get_post_meta( $post_id, $this->get_meta_key( 'booking_migration_connection_meta_key' ), true ),
			'previous_connection_id' => (int) get_post_meta( $post_id, $this->get_meta_key( 'booking_migration_previous_connection_meta_key' ), true ),
			'error'                  => sanitize_textarea_field( (string) get_post_meta( $post_id, $this->get_meta_key( 'booking_migration_error_meta_key' ), true ) ),
			'strategy'               => sanitize_key( (string) get_post_meta( $post_id, $this->get_meta_key( 'booking_migration_strategy_meta_key' ), true ) ),
		];
	}

	/**
	 * Trash a generated connection when it is no longer referenced by bookings.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return void
	 */
	protected function maybe_trash_unused_migrated_connection( $connection_id ) {
		$connection_id = (int) $connection_id;

		if ( $connection_id <= 0 ) {
			return;
		}

		$referenced = get_posts(
			[
				'post_type'      => 'booking',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => cbint_get_booking_connection_meta_key(),
				'meta_value'     => $connection_id,
			]
		);

		if ( ! empty( $referenced ) ) {
			return;
		}

		$connection = cbint_get_connection_service()->get_connection( $connection_id, 'raw' );

		if ( self::MIGRATION_VERSION !== (string) ( $connection['migration_version'] ?? '' ) ) {
			return;
		}

		wp_trash_post( $connection_id );
	}

	/**
	 * Resolve a connection meta key for booking migration metadata.
	 *
	 * @param string $config_key Config default key.
	 * @return string
	 */
	protected function get_meta_key( $config_key ) {
		return (string) CBINT_Cloudbeds_Config::get_default( $config_key, '' );
	}

	/**
	 * Resolve the connection field used for a strategy's primary credential.
	 *
	 * @param string $strategy Strategy name.
	 * @return string
	 */
	protected function get_connection_credential_key( $strategy ) {
		switch ( $strategy ) {
			case 'partner_api_key':
				return 'partner_api_key';
			case 'oauth':
				return 'oauth_refresh_token';
			default:
				return 'legacy_x_api_key';
		}
	}
}
