<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_get_booking_source_defaults() {
	return [
		'post_id'           => 0,
		'post_title'        => '',
		'post_slug'         => '',
		'post_permalink'    => '',
		'post_status'       => '',
		'directory_enabled' => true,
		'directory_label_override' => '',
		'directory_display_label'  => '',
		'directory_sort_order'     => 0,
		'directory_group_label'    => '',
		'directory_is_broken'      => false,
		'directory_is_searchable'  => true,
		'client_id'         => '',
		'client_secret'     => '',
		'api_key'           => '',
		'refresh_token'     => '',
		'access_token'      => '',
		'token_expires'     => '',
		'property_id'       => '',
		'redirect_type'     => '',
		'redirect_page_id'  => 0,
		'redirect_url'      => '',
		'resolved_redirect' => '',
	];
}

function cbint_normalize_booking_source( array $source = [] ) {
	$defaults = cbint_get_booking_source_defaults();
	$source   = wp_parse_args( $source, $defaults );

	$source['post_id']           = (int) $source['post_id'];
	$source['post_title']        = sanitize_text_field( (string) $source['post_title'] );
	$source['post_slug']         = sanitize_title( (string) $source['post_slug'] );
	$source['post_permalink']    = esc_url_raw( (string) $source['post_permalink'] );
	$source['post_status']       = sanitize_key( (string) $source['post_status'] );
	$source['directory_enabled'] = ! in_array( $source['directory_enabled'], [ false, 0, '0', 'false', 'no' ], true );
	$source['directory_label_override'] = sanitize_text_field( (string) $source['directory_label_override'] );
	$source['directory_display_label']  = sanitize_text_field( (string) $source['directory_display_label'] );
	$source['directory_sort_order']     = (int) $source['directory_sort_order'];
	$source['directory_group_label']    = sanitize_text_field( (string) $source['directory_group_label'] );
	$source['directory_is_broken']      = ! empty( $source['directory_is_broken'] );
	$source['directory_is_searchable']  = ! empty( $source['directory_is_searchable'] );
	$source['client_id']         = sanitize_text_field( (string) $source['client_id'] );
	$source['client_secret']     = sanitize_text_field( (string) $source['client_secret'] );
	$source['api_key']           = sanitize_text_field( (string) $source['api_key'] );
	$source['refresh_token']     = sanitize_text_field( (string) $source['refresh_token'] );
	$source['access_token']      = sanitize_text_field( (string) $source['access_token'] );
	$source['token_expires']     = sanitize_text_field( (string) $source['token_expires'] );
	$source['property_id']       = sanitize_text_field( (string) $source['property_id'] );
	$source['redirect_type']     = sanitize_key( (string) $source['redirect_type'] );
	$source['redirect_page_id']  = (int) $source['redirect_page_id'];
	$source['redirect_url']      = esc_url_raw( (string) $source['redirect_url'] );
	$source['resolved_redirect'] = esc_url_raw( (string) $source['resolved_redirect'] );

	return $source;
}

function cbint_get_booking_source_directory_display_label( array $source = [] ) {
	$override = sanitize_text_field( (string) ( $source['directory_label_override'] ?? '' ) );

	if ( $override !== '' ) {
		return $override;
	}

	return sanitize_text_field( (string) ( $source['post_title'] ?? '' ) );
}

function cbint_is_booking_source_broken( array $source = [] ) {
	$required_fields = [
		'client_id',
		'client_secret',
		'api_key',
		'refresh_token',
		'property_id',
	];

	foreach ( $required_fields as $field ) {
		if ( empty( $source[ $field ] ) ) {
			return true;
		}
	}

	return false;
}

function cbint_prepare_booking_source_directory_state( array $source = [] ) {
	$source['directory_display_label'] = cbint_get_booking_source_directory_display_label( $source );
	$source['directory_is_broken']     = cbint_is_booking_source_broken( $source );
	$source['directory_is_searchable'] = ! empty( $source['directory_enabled'] ) && empty( $source['directory_is_broken'] );

	return cbint_normalize_booking_source( $source );
}

function cbint_build_booking_source_from_post( WP_Post $post ) {
	$post_id = (int) $post->ID;

	return cbint_prepare_booking_source_directory_state(
		[
			'post_id'           => $post_id,
			'post_title'        => get_the_title( $post_id ),
			'post_slug'         => (string) $post->post_name,
			'post_permalink'    => (string) get_permalink( $post_id ),
			'post_status'       => (string) $post->post_status,
			'directory_enabled' => carbon_get_post_meta( $post_id, 'cbint_directory_enabled' ),
			'directory_label_override' => (string) carbon_get_post_meta( $post_id, 'cbint_directory_label' ),
			'directory_sort_order'     => (int) carbon_get_post_meta( $post_id, 'cbint_directory_sort_order' ),
			'directory_group_label'    => (string) carbon_get_post_meta( $post_id, 'cbint_directory_group_label' ),
			'client_id'         => (string) carbon_get_post_meta( $post_id, 'client_id' ),
			'client_secret'     => (string) carbon_get_post_meta( $post_id, 'client_secret' ),
			'api_key'           => (string) carbon_get_post_meta( $post_id, 'cbint_x_api_key' ),
			'refresh_token'     => (string) carbon_get_post_meta( $post_id, 'refresh_token' ),
			'access_token'      => (string) carbon_get_post_meta( $post_id, 'access_token' ),
			'token_expires'     => (string) carbon_get_post_meta( $post_id, 'token_expires' ),
			'property_id'       => (string) carbon_get_post_meta( $post_id, 'cbint_hotel_id' ),
			'redirect_type'     => (string) carbon_get_post_meta( $post_id, 'cbint_redirect_type' ),
			'redirect_page_id'  => (int) carbon_get_post_meta( $post_id, 'cbint_redirect_page' ),
			'redirect_url'      => (string) carbon_get_post_meta( $post_id, 'cbint_redirect_url' ),
			'resolved_redirect' => (string) cbint_get_booking_redirect_url( $post_id ),
		]
	);
}

function cbint_get_booking_source( $post_id ) {
	$post_id = (int) $post_id;

	if ( $post_id <= 0 ) {
		return [];
	}

	$post = get_post( $post_id );

	if ( ! $post || $post->post_type !== 'booking' ) {
		return [];
	}

	return cbint_build_booking_source_from_post( $post );
}

function cbint_get_booking_sources( array $args = [] ) {
	$directory_context    = ! empty( $args['directory_context'] );
	$include_unsearchable = ! empty( $args['include_unsearchable'] );
	$include_broken       = ! empty( $args['include_broken'] );

	unset( $args['directory_context'], $args['include_unsearchable'], $args['include_broken'] );

	$query_args = wp_parse_args(
		$args,
		[
			'post_type'      => 'booking',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		]
	);

	$posts   = get_posts( $query_args );
	$sources = [];

	foreach ( $posts as $post ) {
		if ( ! $post instanceof WP_Post ) {
			continue;
		}

		$source = cbint_build_booking_source_from_post( $post );

		if ( empty( $source['post_id'] ) ) {
			continue;
		}

		$sources[] = $source;
	}

	usort(
		$sources,
		function( $left, $right ) {
			$left_order  = (int) ( $left['directory_sort_order'] ?? 0 );
			$right_order = (int) ( $right['directory_sort_order'] ?? 0 );

			if ( $left_order !== $right_order ) {
				return $left_order <=> $right_order;
			}

			return strcasecmp(
				(string) ( $left['directory_display_label'] ?? $left['post_title'] ?? '' ),
				(string) ( $right['directory_display_label'] ?? $right['post_title'] ?? '' )
			);
		}
	);

	if ( $directory_context ) {
		$sources = array_values(
			array_filter(
				$sources,
				function( $source ) use ( $include_unsearchable, $include_broken ) {
					if ( ! $include_unsearchable && empty( $source['directory_is_searchable'] ) ) {
						return false;
					}

					if ( ! $include_broken && ! empty( $source['directory_is_broken'] ) ) {
						return false;
					}

					return true;
				}
			)
		);
	}

	return $sources;
}

function cbint_normalize_booking_source_ids( $source_ids ) {
	if ( is_string( $source_ids ) ) {
		$source_ids = explode( ',', $source_ids );
	}

	if ( ! is_array( $source_ids ) ) {
		$source_ids = [];
	}

	$normalized = [];

	foreach ( $source_ids as $source_id ) {
		$source_id = (int) $source_id;

		if ( $source_id <= 0 ) {
			continue;
		}

		$normalized[] = $source_id;
	}

	return array_values( array_unique( $normalized ) );
}

function cbint_get_booking_sources_by_ids( $source_ids, array $args = [] ) {
	$source_ids = cbint_normalize_booking_source_ids( $source_ids );

	if ( empty( $source_ids ) ) {
		return [];
	}

	return cbint_get_booking_sources(
		array_merge(
			$args,
			[
			'post__in'       => $source_ids,
			'orderby'        => 'post__in',
			'posts_per_page' => count( $source_ids ),
			]
		)
	);
}

function cbint_get_booking_directory_sources( array $args = [] ) {
	$args['directory_context'] = true;

	return cbint_get_booking_sources( $args );
}

function cbint_build_booking_source_from_values( array $args = [] ) {
	$post_id = isset( $args['post_id'] ) ? (int) $args['post_id'] : 0;
	$source  = $post_id > 0 ? cbint_get_booking_source( $post_id ) : [];

	if ( ! is_array( $source ) ) {
		$source = [];
	}

	if ( isset( $args['api_key'] ) && $args['api_key'] !== '' ) {
		$source['api_key'] = sanitize_text_field( (string) $args['api_key'] );
	}

	if ( isset( $args['client_id'] ) && $args['client_id'] !== '' ) {
		$source['client_id'] = sanitize_text_field( (string) $args['client_id'] );
	}

	if ( isset( $args['client_secret'] ) && $args['client_secret'] !== '' ) {
		$source['client_secret'] = sanitize_text_field( (string) $args['client_secret'] );
	}

	if ( isset( $args['refresh_token'] ) && $args['refresh_token'] !== '' ) {
		$source['refresh_token'] = sanitize_text_field( (string) $args['refresh_token'] );
	}

	if ( isset( $args['access_token'] ) && $args['access_token'] !== '' ) {
		$source['access_token'] = sanitize_text_field( (string) $args['access_token'] );
	}

	if ( isset( $args['token_expires'] ) && $args['token_expires'] !== '' ) {
		$source['token_expires'] = sanitize_text_field( (string) $args['token_expires'] );
	}

	if ( isset( $args['property_id'] ) && $args['property_id'] !== '' ) {
		$source['property_id'] = sanitize_text_field( (string) $args['property_id'] );
	}

	if ( isset( $args['redirect_url'] ) && $args['redirect_url'] !== '' ) {
		$source['resolved_redirect'] = esc_url_raw( (string) $args['redirect_url'] );
	}

	$source = wp_parse_args(
		$source,
		[
			'post_id'     => $post_id,
			'post_title'  => $post_id > 0 ? get_the_title( $post_id ) : '',
			'post_slug'   => $post_id > 0 ? get_post_field( 'post_name', $post_id ) : '',
			'post_permalink' => $post_id > 0 ? get_permalink( $post_id ) : '',
			'post_status' => $post_id > 0 ? get_post_status( $post_id ) : '',
		]
	);

	return cbint_normalize_booking_source( $source );
}

function cbint_get_booking_source_id_from_request( array $request = [] ) {
	$keys = [
		'cbint_booking_source',
		'cbint_source',
		'postid',
		'id',
	];

	foreach ( $keys as $key ) {
		if ( empty( $request[ $key ] ) ) {
			continue;
		}

		$source_id = (int) $request[ $key ];

		if ( $source_id > 0 ) {
			return $source_id;
		}
	}

	return 0;
}

function cbint_get_booking_source_ids_from_request( array $request = [] ) {
	$source_id_keys = [
		'source_ids',
		'sourceIds',
		'sources',
	];

	foreach ( $source_id_keys as $key ) {
		if ( empty( $request[ $key ] ) ) {
			continue;
		}

		return cbint_normalize_booking_source_ids( $request[ $key ] );
	}

	$source_id = cbint_get_booking_source_id_from_request( $request );

	if ( $source_id > 0 ) {
		return [ $source_id ];
	}

	return [];
}

function cbint_get_booking_source_for_runtime( $fallback_post_id = 0, array $request = [] ) {
	$source_id = cbint_get_booking_source_id_from_request( $request );

	if ( $source_id > 0 ) {
		$source = cbint_get_booking_source( $source_id );

		if ( ! empty( $source['post_id'] ) ) {
			return $source;
		}
	}

	return cbint_get_booking_source( $fallback_post_id );
}

function cbint_get_booking_script_context_from_source( array $source = [], $fallback_post_id = 0 ) {
	$post_id = (int) ( $source['post_id'] ?? $fallback_post_id );

	return cbint_normalize_booking_widget_frontend_config(
		[
			'ajax_url'       => admin_url( 'admin-ajax.php' ),
			'id'             => $post_id,
			'post_id'        => $post_id,
			'key'            => (string) ( $source['api_key'] ?? '' ),
			'access_token'   => (string) ( $source['access_token'] ?? '' ),
			'property'       => (string) ( $source['property_id'] ?? '' ),
			'redirect'       => (string) ( $source['resolved_redirect'] ?? '' ),
			'post_permalink' => (string) ( $source['post_permalink'] ?? '' ),
			'source_mode'    => 'single',
			'source_ids'     => $post_id > 0 ? [ $post_id ] : [],
			'active_source_id' => $post_id,
		]
	);
}

function cbint_get_booking_source_from_request( array $request = [] ) {
	$post_id = isset( $request['postid'] ) ? $request['postid'] : ( $request['id'] ?? 0 );
	$source  = cbint_build_booking_source_from_values(
		[
			'post_id'      => $post_id,
			'api_key'      => isset( $request['key'] ) ? $request['key'] : '',
			'access_token' => isset( $request['access_token'] ) ? $request['access_token'] : '',
			'property_id'  => isset( $request['property'] ) ? $request['property'] : ( $request['propertyID'] ?? '' ),
			'redirect_url' => isset( $request['redirect'] ) ? $request['redirect'] : '',
		]
	);

	if ( empty( $source['post_id'] ) ) {
		return $source;
	}

	if ( ! empty( $source['api_key'] ) && ! empty( $source['property_id'] ) ) {
		return $source;
	}

	$stored_source = cbint_get_booking_source( (int) $source['post_id'] );

	if ( empty( $stored_source['post_id'] ) ) {
		return $source;
	}

	if ( ! empty( $source['property_id'] ) ) {
		$stored_source['property_id'] = $source['property_id'];
	}

	if ( ! empty( $source['redirect_url'] ) ) {
		$stored_source['redirect_url'] = $source['redirect_url'];
	}

	if ( ! empty( $source['resolved_redirect'] ) ) {
		$stored_source['resolved_redirect'] = $source['resolved_redirect'];
	}

	return $stored_source;
}

function cbint_get_booking_script_context( $post_id ) {
	return cbint_get_booking_script_context_from_source( cbint_get_booking_source( $post_id ), $post_id );
}
