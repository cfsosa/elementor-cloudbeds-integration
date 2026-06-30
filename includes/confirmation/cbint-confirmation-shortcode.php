<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_boot_confirmation_shortcode() {
	add_shortcode( 'cbint_booking_confirmation', 'cbint_booking_confirmation_shortcode' );
}

function cbint_booking_confirmation_shortcode() {
	return cbint_render_booking_confirmation();
}
