<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point for future admin screens and handlers.
 */
class CBINT_Admin_Module {

	/**
	 * Register admin-layer services.
	 *
	 * @return void
	 */
	public static function register() {
		CBINT_Cloudbeds_Settings_Page::register();
		CBINT_Diagnostics_Page::register();
		CBINT_Migration_Page::register();
	}
}
