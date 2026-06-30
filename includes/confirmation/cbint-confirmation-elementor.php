<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_boot_confirmation_elementor() {
	add_action( 'elementor/widgets/widgets_registered', 'cbint_register_confirmation_widget' );
}

function cbint_register_confirmation_widget( $widgets_manager ) {
	require_once CBINT_PLUGIN_PATH . 'widgets/booking-confirmation-widget.php';
	$widgets_manager->register( new \Elementor\Booking_Confirmation_Widget() );
}

function cbint_get_confirmation_render_args_from_elementor_settings( array $settings = [] ) {
	$switchers = [
		'show_status_hero',
		'show_booking_summary',
		'show_guest_details',
		'show_stay_details',
		'show_rooms',
		'show_payment_reference',
		'show_reservation_id',
		'show_next_steps',
		'show_action_buttons',
	];
	$args      = [
		'display_mode'         => $settings['display_mode'] ?? 'full',
		'empty_state_behavior' => $settings['empty_state_behavior'] ?? 'show_placeholder',
		'support_cta_text'     => $settings['support_cta_text'] ?? '',
		'support_cta_url'      => $settings['support_cta_url']['url'] ?? '',
	];

	foreach ( $switchers as $switcher ) {
		$args[ $switcher ] = ( $settings[ $switcher ] ?? 'yes' ) === 'yes';
	}

	return $args;
}
