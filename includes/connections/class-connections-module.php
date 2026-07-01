<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point for future Cloudbeds connection entities and services.
 */
class CBINT_Connections_Module {

	/**
	 * Register connection-layer services.
	 *
	 * @return void
	 */
	public static function register() {
		CBINT_Connection_Post_Type::register();
		CBINT_Connection_Admin::register();
	}
}

if ( ! function_exists( 'cbint_get_connection_repository' ) ) {
	/**
	 * Return the shared connection repository instance.
	 *
	 * @return CBINT_Connection_Repository
	 */
	function cbint_get_connection_repository() {
		static $repository = null;

		if ( null === $repository ) {
			$repository = new CBINT_Connection_Repository();
		}

		return $repository;
	}
}

if ( ! function_exists( 'cbint_get_connection_service' ) ) {
	/**
	 * Return the shared connection service instance.
	 *
	 * @return CBINT_Connection_Service
	 */
	function cbint_get_connection_service() {
		static $service = null;

		if ( null === $service ) {
			$service = new CBINT_Connection_Service( cbint_get_connection_repository() );
		}

		return $service;
	}
}

if ( ! function_exists( 'cbint_get_oauth_callback_handler' ) ) {
	/**
	 * Return the shared OAuth callback state handler.
	 *
	 * @return CBINT_OAuth_Callback_Handler
	 */
	function cbint_get_oauth_callback_handler() {
		static $handler = null;

		if ( null === $handler ) {
			$handler = new CBINT_OAuth_Callback_Handler();
		}

		return $handler;
	}
}
