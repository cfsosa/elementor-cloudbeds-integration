<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_boot_booking_elementor() {
	add_action( 'elementor/widgets/widgets_registered', 'cbint_register_booking_widgets' );
}

function cbint_register_booking_widgets( $widgets_manager ) {
	require_once CBINT_PLUGIN_PATH . 'widgets/booking-main-widget.php';
	require_once CBINT_PLUGIN_PATH . 'widgets/booking-directory-widget.php';

	$widgets_manager->register( new \Elementor\Booking_Single_Widget() );
	$widgets_manager->register( new \Elementor\Booking_Directory_Widget() );
}

function cbint_get_booking_widget_source_options() {
	$options = [];
	$sources = cbint_get_booking_directory_sources();

	foreach ( $sources as $source ) {
		$post_id = (int) ( $source['post_id'] ?? 0 );

		if ( $post_id <= 0 ) {
			continue;
		}

		$label = trim(
			sprintf(
				'%1$s (%2$s)',
				(string) ( $source['directory_display_label'] ?? $source['post_title'] ?? '' ),
				(string) ( $source['property_id'] ?? '' )
			)
		);

		$options[ $post_id ] = $label !== '()' ? $label : (string) ( $source['directory_display_label'] ?? $source['post_title'] ?? $post_id );
	}

	return $options;
}

function cbint_get_booking_directory_render_args_from_elementor_settings( array $settings = [], $widget_id = '' ) {
	$switchers = [
		'show_source_title',
		'show_property_name',
		'show_property_id',
		'show_date_summary',
	];
	$scope_args = cbint_normalize_booking_widget_scope_args(
		[
			'widget_id'        => $widget_id,
			'source_mode'      => $settings['source_mode'] ?? 'all',
			'selected_sources' => $settings['selected_source_ids'] ?? [],
		],
		[
			'source_mode' => 'all',
		]
	);
	$args      = array_merge(
		$scope_args,
		[
			'result_mode'      => $settings['result_mode'] ?? 'grouped',
			'empty_state_text' => $settings['empty_state_text'] ?? __( 'No available units were found for the selected dates.', 'cbint' ),
		]
	);

	foreach ( $switchers as $switcher ) {
		$args[ $switcher ] = ( $settings[ $switcher ] ?? 'yes' ) === 'yes';
	}

	return $args;
}

function cbint_get_booking_directory_request_state( $widget_id ) {
	return cbint_get_booking_widget_request_date_range_state(
		$widget_id,
		[
			'widget_param_key'         => 'cbint_directory_widget',
			'date_param_keys'          => cbint_get_booking_widget_date_query_param_keys(),
			'fallback_date_param_keys' => [
				[
					'checkin'  => 'cbint_directory_checkin',
					'checkout' => 'cbint_directory_checkout',
				],
			],
		]
	);
}

function cbint_get_booking_directory_source_scope_for_render( array $args ) {
	return cbint_resolve_booking_widget_source_scope(
		$args,
		[
			'directory_context' => true,
		]
	);
}

function cbint_get_booking_directory_sources_for_render( array $args ) {
	$scope = cbint_get_booking_directory_source_scope_for_render( $args );

	return $scope['sources'];
}

function cbint_render_booking_directory_query_fields( array $exclude = [] ) {
	foreach ( $_GET as $key => $value ) {
		$key = (string) $key;

		if ( in_array( $key, $exclude, true ) ) {
			continue;
		}

		if ( is_array( $value ) ) {
			continue;
		}

		printf(
			'<input type="hidden" name="%1$s" value="%2$s">',
			esc_attr( $key ),
			esc_attr( sanitize_text_field( wp_unslash( $value ) ) )
		);
	}
}

function cbint_get_booking_directory_handoff_url( array $item = [] ) {
	$source      = isset( $item['source'] ) && is_array( $item['source'] ) ? $item['source'] : [];
	$property    = isset( $item['property'] ) && is_array( $item['property'] ) ? $item['property'] : [];
	$room        = isset( $item['room'] ) && is_array( $item['room'] ) ? $item['room'] : [];
	$source_id   = (int) ( $source['post_id'] ?? 0 );
	$property_id = (string) ( $property['property_id'] ?? '' );
	$room_type   = (string) ( $room['roomTypeID'] ?? '' );
	$base_url    = '';

	if ( ! empty( $source['resolved_redirect'] ) ) {
		$base_url = (string) $source['resolved_redirect'];
	} elseif ( ! empty( $source['post_permalink'] ) ) {
		$base_url = (string) $source['post_permalink'];
	}

	if ( $source_id <= 0 || $base_url === '' ) {
		return '';
	}

	return add_query_arg(
		[
			'cbint_booking_source'   => $source_id,
			'cbint_booking_property' => $property_id,
			'cbint_room_type'        => $room_type,
			'checkin'                => $property['checkin'] ?? '',
			'checkout'               => $property['checkout'] ?? '',
		],
		$base_url
	);
}

function cbint_get_booking_directory_room_template_options( array $item, array $args = [] ) {
	$source = isset( $item['source'] ) && is_array( $item['source'] ) ? $item['source'] : [];

	return [
		'mode'           => 'directory',
		'booking_url'    => cbint_get_booking_directory_handoff_url( $item ),
		'button_label'   => __( 'Select', 'cbint' ),
		'source_post_id' => (int) ( $source['post_id'] ?? 0 ),
	];
}

function cbint_render_booking_directory_result_context( array $item, array $args = [] ) {
	$source        = isset( $item['source'] ) && is_array( $item['source'] ) ? $item['source'] : [];
	$property      = isset( $item['property'] ) && is_array( $item['property'] ) ? $item['property'] : [];
	$stay_summary  = cbint_get_booking_widget_stay_summary( $property['checkin'] ?? '', $property['checkout'] ?? '' );
	$has_context   = (
		( ! empty( $args['show_source_title'] ) && ! empty( $source['directory_display_label'] ) ) ||
		( ! empty( $args['show_property_name'] ) && ! empty( $property['property_name'] ) ) ||
		( ! empty( $args['show_property_id'] ) && ! empty( $property['property_id'] ) ) ||
		( ! empty( $args['show_date_summary'] ) && ! empty( $stay_summary ) )
	);

	if ( ! $has_context ) {
		return '';
	}

	ob_start();
	?>
	<div class="cbint-booking-directory__result-context">
		<?php if ( ! empty( $args['show_source_title'] ) && ! empty( $source['directory_display_label'] ) ) : ?>
			<p class="cbint-booking-directory__meta-item">
				<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'Source', 'cbint' ); ?></span>
				<span class="cbint-booking-directory__meta-value"><?php echo esc_html( $source['directory_display_label'] ); ?></span>
			</p>
		<?php endif; ?>

		<?php if ( ! empty( $args['show_property_name'] ) && ! empty( $property['property_name'] ) ) : ?>
			<p class="cbint-booking-directory__meta-item">
				<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'Property', 'cbint' ); ?></span>
				<span class="cbint-booking-directory__meta-value"><?php echo esc_html( $property['property_name'] ); ?></span>
			</p>
		<?php endif; ?>

		<?php if ( ! empty( $args['show_property_id'] ) && ! empty( $property['property_id'] ) ) : ?>
			<p class="cbint-booking-directory__meta-item">
				<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'Property ID', 'cbint' ); ?></span>
				<span class="cbint-booking-directory__meta-value"><?php echo esc_html( $property['property_id'] ); ?></span>
			</p>
		<?php endif; ?>

		<?php if ( ! empty( $args['show_date_summary'] ) && ! empty( $stay_summary ) ) : ?>
			<p class="cbint-booking-directory__meta-item">
				<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'Stay', 'cbint' ); ?></span>
				<span class="cbint-booking-directory__meta-value"><?php echo esc_html( $stay_summary['range_label'] ); ?></span>
			</p>
		<?php endif; ?>
	</div>
	<?php

	return ob_get_clean();
}

function cbint_get_booking_directory_result_card_markup( array $item, array $args = [] ) {
	$property       = isset( $item['property'] ) && is_array( $item['property'] ) ? $item['property'] : [];
	$room           = isset( $item['room'] ) && is_array( $item['room'] ) ? $item['room'] : [];
	$currency       = isset( $property['property_currency'] ) && is_array( $property['property_currency'] ) ? $property['property_currency'] : [];
	$render_options = cbint_get_booking_directory_room_template_options( $item, $args );
	$context_markup = cbint_render_booking_directory_result_context( $item, $args );
	$room_markup    = cbint_render_room_template_markup( $property['property_id'] ?? 0, $currency, $room, $render_options );

	return sprintf(
		'<div class="cbint-booking-directory__result-card">%1$s%2$s</div>',
		$context_markup,
		$room_markup
	);
}

function cbint_render_booking_directory_room_card( array $item, array $args ) {
	echo cbint_get_booking_directory_result_card_markup( $item, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

function cbint_get_booking_directory_group_card_args( array $args ) {
	return array_merge(
		$args,
		[
			'show_source_title'  => false,
			'show_property_name' => false,
			'show_property_id'   => false,
			'show_date_summary'  => false,
		]
	);
}

function cbint_render_booking_directory_group_card( array $source, array $property, array $room, array $args ) {
	cbint_render_booking_directory_room_card(
		[
			'source'   => $source,
			'property' => $property,
			'room'     => $room,
		],
		cbint_get_booking_directory_group_card_args( $args )
	);
}

function cbint_render_booking_directory_results( array $results, array $args ) {
	$result_mode = $args['result_mode'] ?? 'grouped';

	if ( $result_mode === 'flat' ) {
		$items = isset( $results['items'] ) && is_array( $results['items'] ) ? $results['items'] : [];

		if ( empty( $items ) ) {
			echo '<p class="cbint-booking-directory__empty">' . esc_html( $args['empty_state_text'] ) . '</p>';
			return;
		}

		echo '<div class="cbint-booking-directory__results cbint-booking-directory__results--flat">';

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			cbint_render_booking_directory_room_card( $item, $args );
		}

		echo '</div>';
		return;
	}

	$groups = isset( $results['groups'] ) && is_array( $results['groups'] ) ? $results['groups'] : [];

	if ( empty( $groups ) ) {
		echo '<p class="cbint-booking-directory__empty">' . esc_html( $args['empty_state_text'] ) . '</p>';
		return;
	}

	echo '<div class="cbint-booking-directory__results cbint-booking-directory__results--grouped">';

	foreach ( $groups as $group ) {
		if ( ! is_array( $group ) ) {
			continue;
		}

		$source       = isset( $group['source'] ) && is_array( $group['source'] ) ? $group['source'] : [];
		$property     = isset( $group['property'] ) && is_array( $group['property'] ) ? $group['property'] : [];
		$rooms        = isset( $group['rooms'] ) && is_array( $group['rooms'] ) ? $group['rooms'] : [];
		$stay_summary = cbint_get_booking_widget_stay_summary( $property['checkin'] ?? '', $property['checkout'] ?? '' );

		echo '<section class="cbint-booking-directory__group">';

		if ( ! empty( $args['show_source_title'] ) && ! empty( $source['directory_display_label'] ) ) {
			echo '<h3 class="cbint-booking-directory__group-title">' . esc_html( $source['directory_display_label'] ) . '</h3>';
		}

		if ( ! empty( $args['show_property_name'] ) && ! empty( $property['property_name'] ) ) {
			echo '<p class="cbint-booking-directory__group-subtitle">' . esc_html( $property['property_name'] ) . '</p>';
		}

		if ( ! empty( $args['show_property_id'] ) && ! empty( $property['property_id'] ) ) {
			echo '<p class="cbint-booking-directory__group-subtitle">' . esc_html( sprintf( __( 'Property ID: %s', 'cbint' ), $property['property_id'] ) ) . '</p>';
		}

		if ( ! empty( $args['show_date_summary'] ) && ! empty( $stay_summary ) ) {
			echo '<p class="cbint-booking-directory__group-subtitle">' . esc_html( $stay_summary['range_label'] ) . '</p>';
		}

		echo '<div class="cbint-booking-directory__group-rooms">';

		foreach ( $rooms as $room ) {
			if ( ! is_array( $room ) ) {
				continue;
			}

			cbint_render_booking_directory_group_card( $source, $property, $room, $args );
		}

		echo '</div>';
		echo '</section>';
	}

	echo '</div>';
}

function cbint_ajax_render_booking_directory_room_card() {
	$item = isset( $_POST['item'] ) && is_array( $_POST['item'] ) ? wp_unslash( $_POST['item'] ) : [];
	$args = isset( $_POST['args'] ) && is_array( $_POST['args'] ) ? wp_unslash( $_POST['args'] ) : [];

	if ( empty( $item ) ) {
		wp_die();
	}

	echo cbint_get_booking_directory_result_card_markup( $item, $args ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wp_die();
}

function cbint_get_booking_directory_frontend_config( array $args, array $sources = [], array $source_scope = [] ) {
	$source_ids       = ! empty( $source_scope['source_ids'] ) ? $source_scope['source_ids'] : wp_list_pluck( $sources, 'post_id' );
	$active_source_id = ! empty( $source_scope['active_source_id'] ) ? (int) $source_scope['active_source_id'] : 0;

	return array_merge(
		cbint_normalize_booking_widget_frontend_config(
		[
			'widget_id'          => $args['widget_id'] ?? '',
			'source_mode'        => $args['source_mode'] ?? 'all',
			'source_ids'         => $source_ids,
			'active_source_id'   => $active_source_id,
		]
		),
		[
			'result_mode'        => sanitize_key( (string) ( $args['result_mode'] ?? 'grouped' ) ),
			'empty_state_text'   => sanitize_text_field( (string) ( $args['empty_state_text'] ?? '' ) ),
			'show_source_title'  => ! empty( $args['show_source_title'] ),
			'show_property_name' => ! empty( $args['show_property_name'] ),
			'show_property_id'   => ! empty( $args['show_property_id'] ),
			'show_date_summary'  => ! empty( $args['show_date_summary'] ),
		]
	);
}

function cbint_render_booking_directory_widget( array $args = [] ) {
	$args          = wp_parse_args(
		$args,
		[
			'widget_id'         => '',
			'source_mode'       => 'all',
			'selected_sources'  => [],
			'result_mode'       => 'grouped',
			'empty_state_text'  => __( 'No available units were found for the selected dates.', 'cbint' ),
			'show_source_title' => true,
			'show_property_name' => true,
			'show_property_id'  => false,
			'show_date_summary' => true,
		]
	);
	$source_scope  = cbint_get_booking_directory_source_scope_for_render( $args );
	$sources       = $source_scope['sources'];
	$request_state = cbint_get_booking_directory_request_state( $args['widget_id'] );
	$source_ids    = $source_scope['source_ids'];
	$config        = cbint_get_booking_directory_frontend_config( $args, $sources, $source_scope );
	$results       = null;
	$errors        = [];

	if ( $request_state['is_active'] && $request_state['has_dates'] && ! empty( $source_ids ) ) {
		$date_range = cbint_normalize_booking_date_range( $request_state['checkin'], $request_state['checkout'] );
		$results    = cbint_fetch_multi_source_available_room_types( $source_ids, $date_range );

		if ( is_wp_error( $results ) ) {
			$errors[] = $results->get_error_message();
			$results  = null;
		} elseif ( ! empty( $results['errors'] ) && is_array( $results['errors'] ) ) {
			foreach ( $results['errors'] as $error ) {
				if ( ! is_array( $error ) || empty( $error['message'] ) ) {
					continue;
				}

				$errors[] = $error['message'];
			}
		}
	}

	ob_start();
	?>
	<section
		class="cbint-booking-directory cbint-booking-directory--<?php echo esc_attr( $args['result_mode'] ); ?> cbint-booking-ui"
		data-cbint-booking-directory="yes"
		data-widget-id="<?php echo esc_attr( $args['widget_id'] ); ?>"
		data-source-count="<?php echo esc_attr( count( $sources ) ); ?>"
		data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
		<div id="rooms-step-1" class="cbint-booking-directory__step cbint-booking-directory__step--search cbint-booking-ui__step cbint-booking-ui__step--availability" data-role="step-1">
			<?php
			ob_start();
			cbint_render_booking_directory_query_fields(
				[
					'cbint_directory_widget',
					'checkin',
					'checkout',
					'cbint_directory_checkin',
					'cbint_directory_checkout',
				]
			);
			$query_fields_html = ob_get_clean();

			echo cbint_render_booking_date_search_panel(
				[
					'query_fields'   => $query_fields_html,
					'hidden_fields'  => [
						[
							'name'  => 'cbint_directory_widget',
							'value' => $args['widget_id'],
						],
					],
					'input_value'    => $request_state['display_value'],
					'checkin_value'  => $request_state['checkin'],
					'checkout_value' => $request_state['checkout'],
				]
			);
			?>

			<div id="rooms-main" class="cbint-booking-directory__main cbint-booking-ui__main" data-role="rooms-main">
				<div id="rooms-available" class="cbint-booking-directory__results-shell cbint-booking-ui__results" data-role="directory-results-shell">
					<?php if ( empty( $sources ) ) : ?>
						<p class="cbint-booking-directory__empty"><?php echo esc_html( $args['empty_state_text'] ); ?></p>
					<?php elseif ( ! empty( $errors ) ) : ?>
						<div class="cbint-booking-directory__notice">
							<?php foreach ( $errors as $error_message ) : ?>
								<p><?php echo esc_html( $error_message ); ?></p>
							<?php endforeach; ?>
						</div>
						<?php if ( $results ) : ?>
							<?php cbint_render_booking_directory_results( $results, $args ); ?>
						<?php endif; ?>
					<?php elseif ( $results ) : ?>
						<?php cbint_render_booking_directory_results( $results, $args ); ?>
					<?php else : ?>
						<p class="cbint-booking-directory__intro">
							<?php
							echo esc_html(
								sprintf(
									_n(
										'Search availability across %s booking source.',
										'Search availability across %s booking sources.',
										count( $sources ),
										'cbint'
									),
									number_format_i18n( count( $sources ) )
								)
							);
							?>
						</p>
					<?php endif; ?>
				</div>

				<?php
				echo cbint_render_booking_summary_panel(
					[
						'summary_id' => 'rooms-guests',
					]
				);
				?>
			</div>
		</div>

		<div id="rooms-step-2" class="cbint-booking-directory__step cbint-booking-directory__step--review cbint-booking-ui__step cbint-booking-ui__step--reservation" data-role="step-2">
			<?php
			echo cbint_render_booking_reservation_form(
				cbint_get_booking_reservation_form_defaults(
					[
						'invoice_placeholder' => __( 'Select your rooms to review the booking summary.', 'cbint' ),
					]
				)
			);
			?>
		</div>

		<div id="room-modal" class="cbint-booking-directory__modal cbint-booking-ui__modal" data-role="room-modal" style="display:none;">
			<div class="room-modal-content cbint-booking-ui__modal-content">
				<p class="room-modal-close cbint-booking-ui__modal-close"><?php echo esc_html__( 'Close&nbsp;&times;', 'cbint' ); ?></p>
				<div class="room-modal-body cbint-booking-ui__modal-body" data-role="room-modal-body"></div>
			</div>
		</div>
	</section>
	<?php

	return ob_get_clean();
}
