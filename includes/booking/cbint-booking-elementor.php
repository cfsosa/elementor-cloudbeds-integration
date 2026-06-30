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
		'show_rate_summary',
	];
	$args      = [
		'widget_id'         => sanitize_key( (string) $widget_id ),
		'source_mode'       => $settings['source_mode'] ?? 'all',
		'selected_sources'  => cbint_normalize_booking_source_ids( $settings['selected_source_ids'] ?? [] ),
		'result_mode'       => $settings['result_mode'] ?? 'grouped',
		'empty_state_text'  => $settings['empty_state_text'] ?? __( 'No available units were found for the selected dates.', 'cbint' ),
	];

	foreach ( $switchers as $switcher ) {
		$args[ $switcher ] = ( $settings[ $switcher ] ?? 'yes' ) === 'yes';
	}

	return $args;
}

function cbint_get_booking_directory_request_state( $widget_id ) {
	$request_widget_id = isset( $_GET['cbint_directory_widget'] ) ? sanitize_key( wp_unslash( $_GET['cbint_directory_widget'] ) ) : '';
	$checkin           = isset( $_GET['cbint_directory_checkin'] ) ? sanitize_text_field( wp_unslash( $_GET['cbint_directory_checkin'] ) ) : '';
	$checkout          = isset( $_GET['cbint_directory_checkout'] ) ? sanitize_text_field( wp_unslash( $_GET['cbint_directory_checkout'] ) ) : '';
	$is_active         = $widget_id !== '' && $request_widget_id === $widget_id;
	$has_dates         = $checkin !== '' && $checkout !== '';

	return [
		'widget_id' => $request_widget_id,
		'checkin'   => $checkin,
		'checkout'  => $checkout,
		'is_active' => $is_active,
		'has_dates' => $has_dates,
	];
}

function cbint_get_booking_directory_sources_for_render( array $args ) {
	if ( ( $args['source_mode'] ?? 'all' ) === 'manual' ) {
		return cbint_get_booking_sources_by_ids(
			$args['selected_sources'] ?? [],
			[
				'directory_context' => true,
			]
		);
	}

	return cbint_get_booking_directory_sources();
}

function cbint_format_booking_directory_currency( $currency ) {
	if ( ! is_array( $currency ) ) {
		return '';
	}

	$symbol = sanitize_text_field( (string) ( $currency['symbol'] ?? $currency['currencySymbol'] ?? '' ) );
	$code   = sanitize_text_field( (string) ( $currency['code'] ?? $currency['currencyCode'] ?? '' ) );

	return trim( $symbol . ' ' . $code );
}

function cbint_get_booking_directory_lowest_rate( array $room ) {
	$rates = isset( $room['rates'] ) && is_array( $room['rates'] ) ? $room['rates'] : [];
	$best  = null;

	foreach ( $rates as $rate ) {
		if ( ! is_array( $rate ) || ! isset( $rate['roomRate'] ) ) {
			continue;
		}

		$value = (float) $rate['roomRate'];

		if ( $best === null || $value < $best ) {
			$best = $value;
		}
	}

	return $best;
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

function cbint_render_booking_directory_room_card( array $item, array $args ) {
	$source        = isset( $item['source'] ) && is_array( $item['source'] ) ? $item['source'] : [];
	$property      = isset( $item['property'] ) && is_array( $item['property'] ) ? $item['property'] : [];
	$room          = isset( $item['room'] ) && is_array( $item['room'] ) ? $item['room'] : [];
	$currency      = cbint_format_booking_directory_currency( $property['property_currency'] ?? [] );
	$starting_rate = cbint_get_booking_directory_lowest_rate( $room );
	$rate_count    = isset( $room['rates'] ) && is_array( $room['rates'] ) ? count( $room['rates'] ) : 0;
	$handoff_url   = cbint_get_booking_directory_handoff_url( $item );
	?>
	<article class="cbint-booking-directory__card">
		<?php if ( ! empty( $room['roomTypeName'] ) ) : ?>
			<h3 class="cbint-booking-directory__room-title"><?php echo esc_html( $room['roomTypeName'] ); ?></h3>
		<?php endif; ?>

		<div class="cbint-booking-directory__meta">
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

			<?php if ( ! empty( $args['show_date_summary'] ) && ! empty( $property['checkin'] ) && ! empty( $property['checkout'] ) ) : ?>
				<p class="cbint-booking-directory__meta-item">
					<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'Stay', 'cbint' ); ?></span>
					<span class="cbint-booking-directory__meta-value"><?php echo esc_html( sprintf( __( '%1$s to %2$s', 'cbint' ), $property['checkin'], $property['checkout'] ) ); ?></span>
				</p>
			<?php endif; ?>

			<?php if ( ! empty( $args['show_rate_summary'] ) ) : ?>
				<?php if ( $starting_rate !== null ) : ?>
					<p class="cbint-booking-directory__meta-item cbint-booking-directory__meta-item--price">
						<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'From', 'cbint' ); ?></span>
						<span class="cbint-booking-directory__meta-value cbint-booking-directory__price-value">
							<?php
							echo esc_html(
								sprintf(
									$currency !== '' ? __( '%1$s %2$s', 'cbint' ) : __( '%2$s', 'cbint' ),
									$currency,
									number_format_i18n( $starting_rate, 2 )
								)
							);
							?>
						</span>
					</p>
				<?php endif; ?>

				<?php if ( $rate_count > 0 ) : ?>
					<p class="cbint-booking-directory__meta-item cbint-booking-directory__meta-item--rates">
						<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'Rates', 'cbint' ); ?></span>
						<span class="cbint-booking-directory__meta-value"><?php echo esc_html( sprintf( _n( '%s rate available', '%s rates available', $rate_count, 'cbint' ), number_format_i18n( $rate_count ) ) ); ?></span>
					</p>
				<?php endif; ?>
			<?php endif; ?>

			<?php if ( ! empty( $room['maxGuests'] ) ) : ?>
				<p class="cbint-booking-directory__meta-item">
					<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'Max guests', 'cbint' ); ?></span>
					<span class="cbint-booking-directory__meta-value"><?php echo esc_html( (int) $room['maxGuests'] ); ?></span>
				</p>
			<?php endif; ?>

			<?php if ( isset( $room['roomsAvailable'] ) ) : ?>
				<p class="cbint-booking-directory__meta-item">
					<span class="cbint-booking-directory__meta-label"><?php echo esc_html__( 'Units available', 'cbint' ); ?></span>
					<span class="cbint-booking-directory__meta-value"><?php echo esc_html( (int) $room['roomsAvailable'] ); ?></span>
				</p>
			<?php endif; ?>
		</div>

		<?php if ( $handoff_url !== '' ) : ?>
			<div class="cbint-booking-directory__actions">
				<a class="cbint-booking-directory__handoff" href="<?php echo esc_url( $handoff_url ); ?>">
					<?php echo esc_html__( 'Continue To Booking', 'cbint' ); ?>
				</a>
			</div>
		<?php endif; ?>
	</article>
	<?php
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

		$source   = isset( $group['source'] ) && is_array( $group['source'] ) ? $group['source'] : [];
		$property = isset( $group['property'] ) && is_array( $group['property'] ) ? $group['property'] : [];
		$rooms    = isset( $group['rooms'] ) && is_array( $group['rooms'] ) ? $group['rooms'] : [];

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

		if ( ! empty( $args['show_date_summary'] ) && ! empty( $property['checkin'] ) && ! empty( $property['checkout'] ) ) {
			echo '<p class="cbint-booking-directory__group-subtitle">' . esc_html( sprintf( __( '%1$s to %2$s', 'cbint' ), $property['checkin'], $property['checkout'] ) ) . '</p>';
		}

		echo '<div class="cbint-booking-directory__group-rooms">';

		foreach ( $rooms as $room ) {
			if ( ! is_array( $room ) ) {
				continue;
			}

			$card_args                       = $args;
			$card_args['show_source_title']  = false;
			$card_args['show_property_name'] = false;
			$card_args['show_property_id']   = false;
			$card_args['show_date_summary']  = false;

			cbint_render_booking_directory_room_card(
				[
					'source'   => $source,
					'property' => $property,
					'room'     => $room,
				],
				$card_args
			);
		}

		echo '</div>';
		echo '</section>';
	}

	echo '</div>';
}

function cbint_get_booking_directory_frontend_config( array $args, array $sources = [] ) {
	return [
		'widget_id'          => sanitize_key( (string) ( $args['widget_id'] ?? '' ) ),
		'source_mode'        => sanitize_key( (string) ( $args['source_mode'] ?? 'all' ) ),
		'source_ids'         => cbint_normalize_booking_source_ids( wp_list_pluck( $sources, 'post_id' ) ),
		'result_mode'        => sanitize_key( (string) ( $args['result_mode'] ?? 'grouped' ) ),
		'empty_state_text'   => sanitize_text_field( (string) ( $args['empty_state_text'] ?? '' ) ),
		'show_source_title'  => ! empty( $args['show_source_title'] ),
		'show_property_name' => ! empty( $args['show_property_name'] ),
		'show_property_id'   => ! empty( $args['show_property_id'] ),
		'show_date_summary'  => ! empty( $args['show_date_summary'] ),
		'show_rate_summary'  => ! empty( $args['show_rate_summary'] ),
	];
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
			'show_rate_summary' => true,
		]
	);
	$sources       = cbint_get_booking_directory_sources_for_render( $args );
	$request_state = cbint_get_booking_directory_request_state( $args['widget_id'] );
	$source_ids    = wp_list_pluck( $sources, 'post_id' );
	$config        = cbint_get_booking_directory_frontend_config( $args, $sources );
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
		class="cbint-booking-directory cbint-booking-directory--<?php echo esc_attr( $args['result_mode'] ); ?>"
		data-cbint-booking-directory="yes"
		data-widget-id="<?php echo esc_attr( $args['widget_id'] ); ?>"
		data-source-count="<?php echo esc_attr( count( $sources ) ); ?>"
		data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
		<form class="cbint-booking-directory__search" data-role="directory-search-form" method="get">
			<?php
			cbint_render_booking_directory_query_fields(
				[
					'cbint_directory_widget',
					'cbint_directory_checkin',
					'cbint_directory_checkout',
				]
			);
			?>
			<input type="hidden" name="cbint_directory_widget" value="<?php echo esc_attr( $args['widget_id'] ); ?>">
			<label class="cbint-booking-directory__field" data-role="directory-checkin-field">
				<span><?php echo esc_html__( 'Check-in', 'cbint' ); ?></span>
				<input type="date" data-role="directory-checkin" name="cbint_directory_checkin" value="<?php echo esc_attr( $request_state['checkin'] ); ?>">
			</label>
			<label class="cbint-booking-directory__field" data-role="directory-checkout-field">
				<span><?php echo esc_html__( 'Check-out', 'cbint' ); ?></span>
				<input type="date" data-role="directory-checkout" name="cbint_directory_checkout" value="<?php echo esc_attr( $request_state['checkout'] ); ?>">
			</label>
			<button type="submit" data-role="directory-submit" class="cbint-booking-directory__submit"><?php echo esc_html__( 'Search Availability', 'cbint' ); ?></button>
		</form>

		<div class="cbint-booking-directory__results-shell" data-role="directory-results-shell">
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
	</section>
	<?php

	return ob_get_clean();
}
