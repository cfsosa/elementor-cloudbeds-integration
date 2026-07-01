<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Persistent sanitized logger backed by a WordPress option.
 */
class CBINT_WordPress_Logger implements CBINT_Logger {

	/**
	 * Maximum number of entries retained.
	 *
	 * @var int
	 */
	const MAX_ENTRIES = 250;

	/**
	 * Persist a sanitized log event.
	 *
	 * @param string               $level Logging severity.
	 * @param string               $message Human-readable message.
	 * @param array<string, mixed> $context Structured event context.
	 * @return void
	 */
	public function log( $level, $message, array $context = [] ) {
		$level   = sanitize_key( (string) $level );
		$message = sanitize_text_field( (string) $message );

		if ( '' === $message ) {
			return;
		}

		if ( ! $this->should_store_level( $level ) ) {
			return;
		}

		$entries   = $this->get_entries();
		$sanitized = CBINT_Log_Sanitizer::sanitize_context( $context );

		array_unshift(
			$entries,
			[
				'timestamp' => current_time( 'mysql' ),
				'level'     => $level,
				'message'   => $message,
				'context'   => $sanitized,
			]
		);

		$entries = array_slice( $this->prune_entries( $entries ), 0, self::MAX_ENTRIES );

		update_option( $this->get_option_name(), $entries, false );
	}

	/**
	 * Return recent log entries for diagnostics screens.
	 *
	 * @param int           $limit Maximum number of entries.
	 * @param string[]|null $levels Optional severity filter.
	 * @return array<int, array<string, mixed>>
	 */
	public function get_recent_entries( $limit = 25, ?array $levels = null ) {
		$entries = $this->get_entries();

		if ( is_array( $levels ) && ! empty( $levels ) ) {
			$allowed = array_map( 'sanitize_key', $levels );
			$entries = array_values(
				array_filter(
					$entries,
					static function ( $entry ) use ( $allowed ) {
						return is_array( $entry ) && in_array( sanitize_key( (string) ( $entry['level'] ?? '' ) ), $allowed, true );
					}
				)
			);
		}

		return array_slice( $entries, 0, max( 1, (int) $limit ) );
	}

	/**
	 * Clear retained log entries.
	 *
	 * @return void
	 */
	public function clear() {
		delete_option( $this->get_option_name() );
	}

	/**
	 * Resolve the option name used for storage.
	 *
	 * @return string
	 */
	protected function get_option_name() {
		return (string) CBINT_Cloudbeds_Config::get_default( 'logger_option', 'cbint_cloudbeds_logs' );
	}

	/**
	 * Return normalized log entries.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	protected function get_entries() {
		$entries = get_option( $this->get_option_name(), [] );

		if ( ! is_array( $entries ) ) {
			return [];
		}

		$normalized = [];

		foreach ( $entries as $entry ) {
			if ( ! is_array( $entry ) ) {
				continue;
			}

			$normalized[] = [
				'timestamp' => sanitize_text_field( (string) ( $entry['timestamp'] ?? '' ) ),
				'level'     => sanitize_key( (string) ( $entry['level'] ?? '' ) ),
				'message'   => sanitize_text_field( (string) ( $entry['message'] ?? '' ) ),
				'context'   => isset( $entry['context'] ) && is_array( $entry['context'] )
					? CBINT_Log_Sanitizer::sanitize_context( $entry['context'] )
					: [],
			];
		}

		return $normalized;
	}

	/**
	 * Apply retention pruning.
	 *
	 * @param array<int, array<string, mixed>> $entries Existing entries.
	 * @return array<int, array<string, mixed>>
	 */
	protected function prune_entries( array $entries ) {
		$retention_days = max( 1, (int) CBINT_Cloudbeds_Config::get_log_retention_days() );
		$cutoff         = time() - ( $retention_days * DAY_IN_SECONDS );

		return array_values(
			array_filter(
				$entries,
				static function ( $entry ) use ( $cutoff ) {
					if ( ! is_array( $entry ) || empty( $entry['timestamp'] ) ) {
						return false;
					}

					$timestamp = strtotime( (string) $entry['timestamp'] );

					return false !== $timestamp && $timestamp >= $cutoff;
				}
			)
		);
	}

	/**
	 * Determine whether a log level should be stored.
	 *
	 * @param string $level Severity name.
	 * @return bool
	 */
	protected function should_store_level( $level ) {
		if ( CBINT_Cloudbeds_Config::is_debug_logging_enabled() ) {
			return true;
		}

		return in_array( $level, [ 'error', 'warning', 'critical' ], true );
	}
}
