<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * No-op logger used until diagnostics persistence is introduced.
 */
class CBINT_Null_Logger implements CBINT_Logger {

	/**
	 * Record nothing while still enforcing context sanitization at call sites.
	 *
	 * @param string               $level Logging severity.
	 * @param string               $message Human-readable message.
	 * @param array<string, mixed> $context Structured event context.
	 * @return void
	 */
	public function log( $level, $message, array $context = [] ) {
		unset( $level, $message, $context );
	}
}
