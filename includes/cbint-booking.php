<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'booking/cbint-booking-sources.php';
require_once plugin_dir_path( __FILE__ ) . 'booking/cbint-booking-widget-core.php';
require_once plugin_dir_path( __FILE__ ) . 'booking/cbint-booking-pricing.php';
require_once plugin_dir_path( __FILE__ ) . 'booking/cbint-booking-availability.php';
require_once plugin_dir_path( __FILE__ ) . 'booking/cbint-booking-rendering.php';
require_once plugin_dir_path( __FILE__ ) . 'booking/cbint-booking-reservation-model.php';
require_once plugin_dir_path( __FILE__ ) . 'booking/cbint-booking-checkout.php';
require_once plugin_dir_path( __FILE__ ) . 'booking/cbint-booking-elementor.php';

function cbint_register_booking_hooks() {
	add_action( 'wp_ajax_tax_and_fee', 'cbint_ajax_tax_and_fee' );
	add_action( 'wp_ajax_nopriv_tax_and_fee', 'cbint_ajax_tax_and_fee' );
	add_action( 'wp_ajax_get_available_room_types', 'cbint_ajax_get_available_room_types' );
	add_action( 'wp_ajax_nopriv_get_available_room_types', 'cbint_ajax_get_available_room_types' );
	add_action( 'wp_ajax_get_available_room_types_directory', 'cbint_ajax_get_available_room_types_directory' );
	add_action( 'wp_ajax_nopriv_get_available_room_types_directory', 'cbint_ajax_get_available_room_types_directory' );
	add_action( 'wp_ajax_get_hotel_details', 'cbint_ajax_get_hotel_details' );
	add_action( 'wp_ajax_nopriv_get_hotel_details', 'cbint_ajax_get_hotel_details' );
	add_action( 'wp_ajax_get_room_pricing', 'cbint_ajax_get_room_pricing' );
	add_action( 'wp_ajax_nopriv_get_room_pricing', 'cbint_ajax_get_room_pricing' );
	add_action( 'wp_ajax_render_room_template', 'cbint_ajax_render_room_template' );
	add_action( 'wp_ajax_nopriv_render_room_template', 'cbint_ajax_render_room_template' );
	add_action( 'wp_ajax_render_booking_directory_room_card', 'cbint_ajax_render_booking_directory_room_card' );
	add_action( 'wp_ajax_nopriv_render_booking_directory_room_card', 'cbint_ajax_render_booking_directory_room_card' );
	add_action( 'wp_ajax_prepare_bold_checkout', 'cbint_ajax_prepare_bold_checkout' );
	add_action( 'wp_ajax_nopriv_prepare_bold_checkout', 'cbint_ajax_prepare_bold_checkout' );

	add_shortcode( 'cb_property_name', 'cbint_booking_property_name_shortcode' );
	add_shortcode( 'cb_property_terms', 'cbint_booking_property_terms_shortcode' );
}

function cbint_boot_booking() {
	cbint_boot_booking_elementor();
	cbint_register_booking_hooks();
}

function get_cloudbeds_details( $property_id, $key ) {
	return cbint_get_cloudbeds_property_details(
		cbint_build_booking_source_from_values(
			[
				'api_key'     => $key,
				'property_id' => $property_id,
			]
		)
	);
}

function cbint_booking_property_name_shortcode() {
	return cbint_get_booking_property_name( get_the_ID() );
}

function cbint_booking_property_terms_shortcode() {
	return cbint_get_booking_property_terms( get_the_ID() );
}

cbint_boot_booking();
