<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Minimal logger contract for future sanitized diagnostics.
 */
interface CBINT_Logger {

	/**
	 * Record a log event.
	 *
	 * @param string               $level Logging severity.
	 * @param string               $message Human-readable message.
	 * @param array<string, mixed> $context Structured event context.
	 * @return void
	 */
	public function log( $level, $message, array $context = [] );
}
