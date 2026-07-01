<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point for future legacy migration tooling.
 */
class CBINT_Migration_Module {

	/**
	 * Register migration-layer services.
	 *
	 * @return void
	 */
	public static function register() {
		// Migration services are resolved lazily through helper accessors.
	}
}

if ( ! function_exists( 'cbint_get_legacy_migrator' ) ) {
	/**
	 * Return the shared legacy migrator instance.
	 *
	 * @return CBINT_Legacy_Migrator
	 */
	function cbint_get_legacy_migrator() {
		static $migrator = null;

		if ( null === $migrator ) {
			$migrator = new CBINT_Legacy_Migrator();
		}

		return $migrator;
	}
}
