<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Loads refactor scaffolding without changing the legacy runtime.
 */
class CBINT_Module_Loader {

	/**
	 * Prevent duplicate loads when the plugin file is included more than once.
	 *
	 * @var bool
	 */
	protected static $loaded = false;

	/**
	 * Require foundational files and register no-op module entry points.
	 *
	 * @return void
	 */
	public static function load() {
		if ( self::$loaded ) {
			return;
		}

		self::$loaded = true;

		$files = [
			'includes/support/class-plugin-version.php',
			'includes/support/class-cloudbeds-config.php',
			'includes/support/interface-logger.php',
			'includes/support/class-log-sanitizer.php',
			'includes/support/class-null-logger.php',
			'includes/support/class-wordpress-logger.php',
			'includes/support/class-support-module.php',
			'includes/api/class-cloudbeds-error.php',
			'includes/api/class-cloudbeds-response.php',
			'includes/api/class-legacy-cloudbeds-auth-adapter.php',
			'includes/api/class-cloudbeds-client.php',
			'includes/api/class-cloudbeds-client-factory.php',
			'includes/api/class-api-module.php',
			'includes/admin/class-cloudbeds-settings-page.php',
			'includes/admin/class-diagnostics-page.php',
			'includes/admin/class-migration-page.php',
			'includes/admin/class-admin-module.php',
			'includes/auth/interface-authentication-provider.php',
			'includes/auth/class-partner-api-key-provider.php',
			'includes/auth/class-oauth-provider.php',
			'includes/auth/class-legacy-x-api-key-provider.php',
			'includes/auth/class-auth-provider-factory.php',
			'includes/auth/class-auth-module.php',
			'includes/connections/class-connection-repository.php',
			'includes/connections/class-connection-service.php',
			'includes/connections/class-oauth-callback-handler.php',
			'includes/connections/class-connection-admin.php',
			'includes/connections/class-connection-post-type.php',
			'includes/connections/class-connections-module.php',
			'includes/frontend/class-booking-frontend-controller.php',
			'includes/frontend/class-frontend-module.php',
			'includes/migration/class-migration-report.php',
			'includes/migration/class-legacy-migrator.php',
			'includes/migration/class-migration-module.php',
			'includes/services/class-cloudbeds-service.php',
			'includes/services/class-property-service.php',
			'includes/services/class-availability-service.php',
			'includes/services/class-rate-service.php',
			'includes/services/class-taxes-service.php',
			'includes/services/class-reservation-service.php',
			'includes/services/class-services-module.php',
		];

		foreach ( $files as $file ) {
			require_once CBINT_PLUGIN_PATH . $file;
		}

		$modules = [
			'CBINT_Support_Module',
			'CBINT_API_Module',
			'CBINT_Admin_Module',
			'CBINT_Auth_Module',
			'CBINT_Connections_Module',
			'CBINT_Frontend_Module',
			'CBINT_Migration_Module',
			'CBINT_Services_Module',
		];

		foreach ( $modules as $module_class ) {
			if ( class_exists( $module_class ) && is_callable( [ $module_class, 'register' ] ) ) {
				$module_class::register();
			}
		}
	}
}
