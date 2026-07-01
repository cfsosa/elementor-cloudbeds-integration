<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point for future domain services.
 */
class CBINT_Services_Module {

	/**
	 * Register service-layer components.
	 *
	 * @return void
	 */
	public static function register() {
		// Service instances are resolved lazily through helper accessors below.
	}
}

if ( ! function_exists( 'cbint_get_property_service' ) ) {
	/**
	 * Return the shared property service instance.
	 *
	 * @return CBINT_Property_Service
	 */
	function cbint_get_property_service() {
		static $service = null;

		if ( null === $service ) {
			$service = new CBINT_Property_Service();
		}

		return $service;
	}
}

if ( ! function_exists( 'cbint_get_availability_service' ) ) {
	/**
	 * Return the shared availability service instance.
	 *
	 * @return CBINT_Availability_Service
	 */
	function cbint_get_availability_service() {
		static $service = null;

		if ( null === $service ) {
			$service = new CBINT_Availability_Service();
		}

		return $service;
	}
}

if ( ! function_exists( 'cbint_get_rate_service' ) ) {
	/**
	 * Return the shared rate service instance.
	 *
	 * @return CBINT_Rate_Service
	 */
	function cbint_get_rate_service() {
		static $service = null;

		if ( null === $service ) {
			$service = new CBINT_Rate_Service();
		}

		return $service;
	}
}

if ( ! function_exists( 'cbint_get_taxes_service' ) ) {
	/**
	 * Return the shared taxes service instance.
	 *
	 * @return CBINT_Taxes_Service
	 */
	function cbint_get_taxes_service() {
		static $service = null;

		if ( null === $service ) {
			$service = new CBINT_Taxes_Service();
		}

		return $service;
	}
}

if ( ! function_exists( 'cbint_get_reservation_service' ) ) {
	/**
	 * Return the shared reservation service instance.
	 *
	 * @return CBINT_Reservation_Service
	 */
	function cbint_get_reservation_service() {
		static $service = null;

		if ( null === $service ) {
			$service = new CBINT_Reservation_Service();
		}

		return $service;
	}
}
