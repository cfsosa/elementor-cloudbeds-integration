<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Entry point for future frontend controllers and assets.
 */
class CBINT_Frontend_Module {

	/**
	 * Shared booking controller instance.
	 *
	 * @var CBINT_Booking_Frontend_Controller|null
	 */
	protected static $booking_controller = null;

	/**
	 * Register frontend-layer services.
	 *
	 * @return void
	 */
	public static function register() {
		self::get_booking_controller();
	}

	/**
	 * Resolve the shared booking controller.
	 *
	 * @return CBINT_Booking_Frontend_Controller
	 */
	public static function get_booking_controller() {
		if ( null === self::$booking_controller ) {
			self::$booking_controller = new CBINT_Booking_Frontend_Controller();
		}

		return self::$booking_controller;
	}
}

/**
 * Resolve the shared frontend booking controller.
 *
 * @return CBINT_Booking_Frontend_Controller
 */
function cbint_get_frontend_booking_controller() {
	return CBINT_Frontend_Module::get_booking_controller();
}
