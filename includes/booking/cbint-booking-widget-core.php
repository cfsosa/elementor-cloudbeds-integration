<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_get_booking_widget_scope_defaults() {
	return [
		'widget_id'        => '',
		'source_mode'      => 'single',
		'selected_sources' => [],
	];
}

function cbint_normalize_booking_widget_scope_args( array $args = [], array $defaults = [] ) {
	$args = wp_parse_args( $args, array_merge( cbint_get_booking_widget_scope_defaults(), $defaults ) );

	$allowed_source_modes = [ 'single', 'manual', 'all' ];
	$source_mode          = sanitize_key( (string) $args['source_mode'] );

	if ( ! in_array( $source_mode, $allowed_source_modes, true ) ) {
		$source_mode = 'single';
	}

	return [
		'widget_id'        => sanitize_key( (string) $args['widget_id'] ),
		'source_mode'      => $source_mode,
		'selected_sources' => cbint_normalize_booking_source_ids( $args['selected_sources'] ),
	];
}

function cbint_resolve_booking_widget_source_scope( array $args = [], array $options = [] ) {
	$scope_args           = cbint_normalize_booking_widget_scope_args( $args );
	$default_source_id    = isset( $options['default_source_id'] ) ? (int) $options['default_source_id'] : 0;
	$directory_context    = ! empty( $options['directory_context'] );
	$include_unsearchable = ! empty( $options['include_unsearchable'] );
	$include_broken       = ! empty( $options['include_broken'] );
	$sources              = [];

	if ( $scope_args['source_mode'] === 'manual' ) {
		$sources = cbint_get_booking_sources_by_ids(
			$scope_args['selected_sources'],
			[
				'directory_context'    => $directory_context,
				'include_unsearchable' => $include_unsearchable,
				'include_broken'       => $include_broken,
			]
		);
	} elseif ( $scope_args['source_mode'] === 'all' ) {
		$sources = cbint_get_booking_sources(
			[
				'directory_context'    => $directory_context,
				'include_unsearchable' => $include_unsearchable,
				'include_broken'       => $include_broken,
			]
		);
	} elseif ( $default_source_id > 0 ) {
		$sources = cbint_get_booking_sources_by_ids(
			[ $default_source_id ],
			[
				'directory_context'    => $directory_context,
				'include_unsearchable' => $include_unsearchable,
				'include_broken'       => $include_broken,
			]
		);
	}

	$source_ids = cbint_normalize_booking_source_ids( wp_list_pluck( $sources, 'post_id' ) );

	return [
		'widget_id'        => $scope_args['widget_id'],
		'source_mode'      => $scope_args['source_mode'],
		'selected_sources' => $scope_args['selected_sources'],
		'source_ids'       => $source_ids,
		'sources'          => $sources,
		'source_count'     => count( $sources ),
		'active_source_id' => ! empty( $source_ids ) ? (int) $source_ids[0] : $default_source_id,
	];
}

function cbint_get_booking_widget_frontend_config_defaults() {
	return [
		'ajax_url'         => admin_url( 'admin-ajax.php' ),
		'id'               => 0,
		'post_id'          => 0,
		'widget_id'        => '',
		'key'              => '',
		'access_token'     => '',
		'property'         => '',
		'redirect'         => '',
		'post_permalink'   => '',
		'source_mode'      => 'single',
		'source_ids'       => [],
		'active_source_id' => 0,
	];
}

function cbint_normalize_booking_widget_frontend_config( array $config = [], array $defaults = [] ) {
	$config = wp_parse_args( $config, array_merge( cbint_get_booking_widget_frontend_config_defaults(), $defaults ) );

	return [
		'ajax_url'         => esc_url_raw( (string) $config['ajax_url'] ),
		'id'               => (int) $config['id'],
		'post_id'          => (int) $config['post_id'],
		'widget_id'        => sanitize_key( (string) $config['widget_id'] ),
		'key'              => sanitize_text_field( (string) $config['key'] ),
		'access_token'     => sanitize_text_field( (string) $config['access_token'] ),
		'property'         => sanitize_text_field( (string) $config['property'] ),
		'redirect'         => esc_url_raw( (string) $config['redirect'] ),
		'post_permalink'   => esc_url_raw( (string) $config['post_permalink'] ),
		'source_mode'      => sanitize_key( (string) $config['source_mode'] ),
		'source_ids'       => cbint_normalize_booking_source_ids( $config['source_ids'] ),
		'active_source_id' => (int) $config['active_source_id'],
	];
}

function cbint_get_booking_widget_date_query_param_keys( array $overrides = [] ) {
	$keys = wp_parse_args(
		$overrides,
		[
			'checkin'  => 'checkin',
			'checkout' => 'checkout',
		]
	);

	return [
		'checkin'  => sanitize_key( (string) $keys['checkin'] ),
		'checkout' => sanitize_key( (string) $keys['checkout'] ),
	];
}

function cbint_get_booking_widget_stay_summary( $checkin = '', $checkout = '', $display_value = '' ) {
	$checkin      = is_string( $checkin ) ? $checkin : '';
	$checkout     = is_string( $checkout ) ? $checkout : '';
	$display_value = is_string( $display_value ) ? $display_value : '';

	if ( $checkin === '' || $checkout === '' ) {
		return null;
	}

	try {
		$checkin_date = new DateTime( $checkin );
		$checkout_date = new DateTime( $checkout );
	} catch ( Exception $exception ) {
		return null;
	}

	$nights = (int) $checkout_date->diff( $checkin_date )->format( '%a' );

	return [
		'nights'       => $nights,
		'nights_label' => sprintf( __( '%s Nights', 'cbint' ), number_format_i18n( $nights ) ),
		'range_label'  => $display_value !== '' ? sanitize_text_field( $display_value ) : sanitize_text_field( sprintf( __( '%1$s to %2$s', 'cbint' ), $checkin, $checkout ) ),
	];
}

function cbint_get_booking_widget_request_date_range_state( $widget_id = '', array $args = [] ) {
	$args              = wp_parse_args(
		$args,
		[
			'widget_param_key'         => 'cbint_directory_widget',
			'date_param_keys'          => [],
			'fallback_date_param_keys' => [],
		]
	);
	$widget_param_key  = sanitize_key( (string) $args['widget_param_key'] );
	$date_param_keys   = cbint_get_booking_widget_date_query_param_keys( is_array( $args['date_param_keys'] ) ? $args['date_param_keys'] : [] );
	$fallback_keys     = [];
	$request_widget_id = isset( $_GET[ $widget_param_key ] ) ? sanitize_key( wp_unslash( $_GET[ $widget_param_key ] ) ) : '';
	$checkin           = '';
	$checkout          = '';

	if ( ! empty( $args['fallback_date_param_keys'] ) && is_array( $args['fallback_date_param_keys'] ) ) {
		foreach ( $args['fallback_date_param_keys'] as $fallback_key_set ) {
			if ( ! is_array( $fallback_key_set ) ) {
				continue;
			}

			$fallback_keys[] = cbint_get_booking_widget_date_query_param_keys( $fallback_key_set );
		}
	}

	foreach ( array_merge( [ $date_param_keys ], $fallback_keys ) as $key_set ) {
		$current_checkin  = isset( $_GET[ $key_set['checkin'] ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key_set['checkin'] ] ) ) : '';
		$current_checkout = isset( $_GET[ $key_set['checkout'] ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key_set['checkout'] ] ) ) : '';

		if ( '' === $current_checkin || '' === $current_checkout ) {
			continue;
		}

		$checkin  = $current_checkin;
		$checkout = $current_checkout;
		break;
	}

	$is_active         = $widget_id !== '' && $request_widget_id === $widget_id;
	$has_dates         = $checkin !== '' && $checkout !== '';
	$date_range        = $has_dates ? cbint_normalize_booking_date_range( $checkin, $checkout ) : [ 'checkin' => '', 'checkout' => '' ];
	$display_value     = $has_dates ? sprintf( '%1$s to %2$s', $date_range['checkin'], $date_range['checkout'] ) : '';

	return [
		'widget_id'     => $request_widget_id,
		'checkin'       => $date_range['checkin'],
		'checkout'      => $date_range['checkout'],
		'is_active'     => $is_active,
		'has_dates'     => $has_dates,
		'display_value' => $display_value,
		'stay_summary'  => cbint_get_booking_widget_stay_summary( $date_range['checkin'], $date_range['checkout'], $display_value ),
	];
}
