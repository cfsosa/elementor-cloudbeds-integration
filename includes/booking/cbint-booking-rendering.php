<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_get_booking_room_photo_url( array $room ) {
	if ( ! empty( $room['roomTypePhotos'][0]['image'] ) ) {
		return esc_url( $room['roomTypePhotos'][0]['image'] );
	}

	return '';
}

function cbint_build_room_guest_options_html( array $charges, $from, $to ) {
	$options = '';

	for ( $count = $from; $count <= $to; $count++ ) {
		$extra = isset( $charges[ $count ] ) ? $charges[ $count ] : 0;
		$options .= '<option value="' . esc_attr( $count ) . '" data-extra="' . esc_attr( $extra ) . '">' . esc_html( $count ) . '</option>';
	}

	return $options;
}

function cbint_prepare_room_template_context( $post_id, array $currency, array $room ) {
	$room     = cbint_prepare_booking_room_data( $room );
	$currency = wp_parse_args(
		$currency,
		[
			'code'           => '',
			'symbol'         => '',
			'currencySymbol' => '',
			'currencyCode'   => '',
		]
	);
	$currency['currencySymbol'] = (string) ( $currency['currencySymbol'] ?: $currency['symbol'] );
	$currency['currencyCode']   = (string) ( $currency['currencyCode'] ?: $currency['code'] );

	return [
		'post_id'          => (int) $post_id,
		'currency'         => $currency,
		'room'             => $room,
		'photo'            => cbint_get_booking_room_photo_url( $room ),
		'adults_options'   => cbint_build_room_guest_options_html(
			! empty( $room['adultsExtraCharge'] ) && is_array( $room['adultsExtraCharge'] ) ? $room['adultsExtraCharge'] : [],
			1,
			(int) $room['maxGuests']
		),
		'children_options' => cbint_build_room_guest_options_html(
			! empty( $room['childrenExtraCharge'] ) && is_array( $room['childrenExtraCharge'] ) ? $room['childrenExtraCharge'] : [],
			0,
			max( 0, (int) $room['maxGuests'] - 1 )
		),
	];
}

function cbint_get_room_template_render_options( array $options = [] ) {
	return wp_parse_args(
		$options,
		[
			'mode'           => 'single',
			'booking_url'    => '',
			'button_label'   => '',
			'source_post_id' => 0,
		]
	);
}

function cbint_get_room_template_rate_action_markup( array $rate, array $options = [] ) {
	$options = cbint_get_room_template_render_options( $options );
	$label   = $options['button_label'];

	if ( $label === '' ) {
		$label = __( 'Select', 'cbint' );
	}

	if ( $options['mode'] === 'directory' ) {
		return sprintf(
			'<button type="button" class="select-rate" data-rateid="%1$s" data-rate="%2$s" data-booking-url="%3$s">%4$s</button>',
			esc_attr( $rate['roomRateID'] ),
			esc_attr( $rate['roomRate'] ),
			esc_url( (string) $options['booking_url'] ),
			esc_html( $label )
		);
	}

	return sprintf(
		'<button class="select-rate" data-rateid="%1$s" data-rate="%2$s">%3$s</button>',
		esc_attr( $rate['roomRateID'] ),
		esc_attr( $rate['roomRate'] ),
		esc_html( $label )
	);
}

function cbint_render_room_template_markup( $post_id, array $currency, array $room, array $options = [] ) {
	$context          = cbint_prepare_room_template_context( $post_id, $currency, $room );
	$room             = $context['room'];
	$currency         = $context['currency'];
	$photo            = $context['photo'];
	$adults_options   = $context['adults_options'];
	$children_options = $context['children_options'];
	$options          = cbint_get_room_template_render_options( $options );
	$svg_path         = CBINT_PLUGIN_PATH . 'images/brand-svg/Casacol_Icons_regular_Guests-14.svg';
	$svg              = file_get_contents( $svg_path );
	$gallery_id       = ( $options['mode'] === 'directory' && ! empty( $options['source_post_id'] ) )
		? sanitize_key( $options['source_post_id'] . '-' . $room['roomTypeID'] )
		: sanitize_key( (string) $room['roomTypeID'] );

	ob_start();
	?>
	<div
		class="room-card"
		data-room="<?php echo esc_attr( $room['roomTypeID'] ); ?>"
		data-room-render-mode="<?php echo esc_attr( $options['mode'] ); ?>"
		<?php if ( $options['booking_url'] !== '' ) : ?>
			data-booking-url="<?php echo esc_url( $options['booking_url'] ); ?>"
		<?php endif; ?>
		<?php if ( ! empty( $options['source_post_id'] ) ) : ?>
			data-source-post-id="<?php echo esc_attr( (int) $options['source_post_id'] ); ?>"
		<?php endif; ?>>
		<div class="room-header">
			<div class="room-image">
				<img class="room-description-btn" src="<?php echo $photo; ?>" alt="<?php echo esc_attr( $room['roomTypeName'] ); ?>">
			</div>
			<div class="room-info">
				<h3><?php echo esc_html( $room['roomTypeName'] ); ?></h3>
				<p class="room-g"><strong><?php echo esc_html__( 'Max guests:', 'cbint' ); ?></strong> <?php echo $svg; ?> <?php echo (int) $room['maxGuests']; ?></p>

				<button class="room-description-btn" data-room="<?php echo esc_attr( $room['roomTypeID'] ); ?>">
					<?php echo esc_html__( 'Room Details', 'cbint' ); ?>
				</button>

				<?php if ( ! empty( $room['roomsAvailable'] ) ) : ?>
					<div class="room-quantity <?php echo (int) $room['roomsAvailable'] === 1 ? 'hidden' : ''; ?>">
						<label><?php echo esc_html__( 'Required Rooms', 'cbint' ); ?>
							<select name="roomQuantity" class="room-quantity-select">
								<?php for ( $i = 1; $i <= (int) $room['roomsAvailable']; $i++ ) : ?>
									<option value="<?php echo $i; ?>" <?php selected( $i, 1 ); ?>>
										<?php echo $i; ?>
									</option>
								<?php endfor; ?>
							</select>
						</label>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<div class="room-body">
			<?php if ( ! empty( $room['rates'] ) ) : ?>
				<?php
				usort(
					$room['rates'],
					function( $left, $right ) {
						return $left['roomRate'] <=> $right['roomRate'];
					}
				);
				?>

				<div class="rate-options price">
					<?php foreach ( $room['rates'] as $index => $rate ) : ?>
						<div class="rate-option <?php echo $index === 0 ? 'best-rate' : 'old-rate'; ?>">
							<span class="rate-name"><?php echo esc_html( $rate['ratePlanNamePublic'] ); ?></span>
							<?php if ( ! empty( $rate['derivedValue'] ) ) : ?>
								<span class="rate-discount">(<?php echo esc_html( $rate['derivedValue'] ); ?>%)</span>
							<?php endif; ?>
							<span class="rate-price"><small><?php echo esc_html( $currency['currencySymbol'] . ' ' . $currency['currencyCode'] ); ?></small>&nbsp;<?php echo number_format( $rate['roomRate'] ); ?></span>
							<?php echo cbint_get_room_template_rate_action_markup( $rate, $options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<form class="checkout-room">
				<div class="room-info">
					<input type="text" name="propertyID" value="<?php echo esc_attr( $post_id ); ?>" readonly hidden>
					<input type="text" name="roomTypeID" value="<?php echo esc_attr( $room['roomTypeID'] ); ?>" readonly hidden>
					<input type="text" name="roomRateID" value="" readonly hidden>
					<input type="text" name="sourcePostId" value="<?php echo esc_attr( (int) $options['source_post_id'] ); ?>" readonly hidden>
					<label><?php echo esc_html__( 'Total Price: ', 'cbint' ); ?><small><?php echo esc_html( $currency['currencySymbol'] . ' ' . $currency['currencyCode'] ); ?></small>
						<input class="price" type="text" name="totalPrice" value="" readonly>
					</label>
				</div>

				<div class="room-guests">
					<label><?php echo esc_html__( 'Max Guests:', 'cbint' ); ?>
						<input type="number" name="maxGuests" value="<?php echo esc_attr( $room['maxGuests'] ); ?>" readonly style="width: 64px;">
					</label>
					<label><?php echo esc_html__( 'Adults:', 'cbint' ); ?>
						<select class="adults" data-max="<?php echo esc_attr( (int) $room['maxGuests'] ); ?>">
							<?php echo $adults_options; ?>
						</select>
					</label>
					<label><?php echo esc_html__( 'Children:', 'cbint' ); ?>
						<select class="children">
							<?php echo $children_options; ?>
						</select>
					</label>
				</div>
			</form>
		</div>

		<div class="room-description">
			<h3><?php echo esc_html( $room['roomTypeName'] ); ?></h3>

			<div class="room-gallery" id="<?php echo esc_attr( $gallery_id ); ?>" data-caption="<?php echo esc_attr( $room['roomTypeName'] ); ?>">
				<?php if ( ! empty( $room['roomTypePhotos'] ) ) : ?>
					<?php foreach ( $room['roomTypePhotos'] as $index => $gallery_photo ) : ?>
						<?php
						$json          = json_encode(
							[
								'url'       => $gallery_photo['image'],
								'slideshow' => esc_attr( $gallery_id ),
							],
							JSON_UNESCAPED_SLASHES
						);
						$base64        = base64_encode( $json );
						$url_compatible = '#' . urlencode( 'elementor-action:action=lightbox&settings=' ) . $base64;
						$total         = count( $room['roomTypePhotos'] );
						$visible       = ( $total < 5 && $index === 0 ) || ( $total >= 5 && $index < 5 );
						?>
						<a href="<?php echo esc_url( $gallery_photo['image'] ); ?>"
							class="gallery-item <?php echo $visible ? '' : 'is-hidden'; ?>"
							data-elementor-open-lightbox="yes"
							data-elementor-lightbox-slideshow="<?php echo esc_attr( $gallery_id ); ?>"
							data-elementor-lightbox-title="<?php echo esc_attr( $room['roomTypeName'] ); ?>"
							data-e-action-hash="<?php echo esc_attr( $url_compatible ); ?>">
							<img src="<?php echo esc_url( $gallery_photo['image'] ); ?>" alt="<?php echo esc_attr( $room['roomTypeName'] ); ?>">
						</a>
					<?php endforeach; ?>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $room['roomTypeDescription'] ) ) : ?>
				<div class="room-features-wrap">
					<h4><?php echo esc_html__( 'Room Description', 'cbint' ); ?></h4>
					<span><?php echo $room['roomTypeDescription']; ?></span>
				</div>
			<?php endif; ?>
			<?php if ( ! empty( $room['roomTypeFeatures'] ) ) : ?>
				<div class="room-features-wrap">
					<h4><?php echo esc_html__( 'Show Features', 'cbint' ); ?></h4>
					<ul class="room-features">
						<?php foreach ( $room['roomTypeFeatures'] as $feature ) : ?>
							<li><?php echo esc_html( $feature ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</div>
	</div>
	<?php

	return ob_get_clean();
}

function cbint_render_booking_date_search_panel( array $args = [] ) {
	$args = wp_parse_args(
		$args,
		[
			'form_class'      => 'cbint-booking-directory__search cbint-booking-ui__search',
			'form_method'     => 'get',
			'query_fields'    => '',
			'hidden_fields'   => [],
			'title'           => __( 'Select your Dates', 'cbint' ),
			'input_id'        => 'daterange',
			'input_name'      => 'daterange',
			'input_value'     => '',
			'placeholder'     => __( 'Check-in — Check-out', 'cbint' ),
			'checkin_name'    => 'checkin',
			'checkin_value'   => '',
			'checkout_name'   => 'checkout',
			'checkout_value'  => '',
		]
	);

	ob_start();
	?>
	<form class="<?php echo esc_attr( $args['form_class'] ); ?>" data-role="booking-search-form" method="<?php echo esc_attr( $args['form_method'] ); ?>">
		<?php echo $args['query_fields']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php foreach ( $args['hidden_fields'] as $hidden_field ) : ?>
			<?php if ( empty( $hidden_field['name'] ) ) : ?>
				<?php continue; ?>
			<?php endif; ?>
			<input
				type="hidden"
				name="<?php echo esc_attr( $hidden_field['name'] ); ?>"
				value="<?php echo esc_attr( $hidden_field['value'] ?? '' ); ?>">
		<?php endforeach; ?>
		<div id="rooms-date" class="cbint-booking-ui__date" data-role="date-panel">
			<label>
				<h3><?php echo esc_html( $args['title'] ); ?></h3>
				<input
					type="text"
					id="<?php echo esc_attr( $args['input_id'] ); ?>"
					name="<?php echo esc_attr( $args['input_name'] ); ?>"
					data-role="daterange"
					class="flatpickr flatpickr-input"
					placeholder="<?php echo esc_attr( $args['placeholder'] ); ?>"
					value="<?php echo esc_attr( $args['input_value'] ); ?>"
					readonly="readonly">
				<input type="hidden" data-role="checkin" name="<?php echo esc_attr( $args['checkin_name'] ); ?>" value="<?php echo esc_attr( $args['checkin_value'] ); ?>">
				<input type="hidden" data-role="checkout" name="<?php echo esc_attr( $args['checkout_name'] ); ?>" value="<?php echo esc_attr( $args['checkout_value'] ); ?>">
			</label>
		</div>
	</form>
	<?php

	return ob_get_clean();
}

function cbint_render_booking_summary_panel( array $args = [] ) {
	$args = wp_parse_args(
		$args,
		[
			'summary_id'          => 'rooms-guests',
			'summary_class'       => '',
			'heading'             => __( 'Reservation Summary', 'cbint' ),
			'dates_cart_id'       => 'dates-cart',
			'rooms_cart_id'       => 'rooms-cart',
			'bill_cart_id'        => 'bill-cart',
			'bill_subtotal_id'    => 'bill-subtotal',
			'bill_fees_id'        => 'bill-fees',
			'bill_total_fees_id'  => 'bill-total-fees',
			'bill_grand_total_id' => 'bill-grand-total',
			'step_button_id'      => 'rooms-go-step-2',
			'step_button_class'   => '',
			'step_button_label'   => __( 'Book Now', 'cbint' ),
			'step_button_disabled' => true,
		]
	);

	$summary_class     = trim( 'cbint-booking-ui__summary ' . $args['summary_class'] );
	$step_button_class = trim( $args['step_button_class'] . ( $args['step_button_disabled'] ? ' disabled' : '' ) );

	ob_start();
	?>
	<div
		<?php if ( $args['summary_id'] !== '' ) : ?>
			id="<?php echo esc_attr( $args['summary_id'] ); ?>"
		<?php endif; ?>
		class="<?php echo esc_attr( $summary_class ); ?>"
		data-role="rooms-guests">
		<h3><?php echo esc_html( $args['heading'] ); ?></h3>
		<div id="<?php echo esc_attr( $args['dates_cart_id'] ); ?>" data-role="dates-cart"></div>
		<div id="<?php echo esc_attr( $args['rooms_cart_id'] ); ?>" data-role="rooms-cart"></div>
		<div id="<?php echo esc_attr( $args['bill_cart_id'] ); ?>" data-role="bill-cart">
			<div class="bill-item subtotal">
				<span><?php echo esc_html__( 'Subtotal', 'cbint' ); ?></span>
				<small><?php echo esc_html__( '$ USD', 'cbint' ); ?></small>
				<span class="amount" id="<?php echo esc_attr( $args['bill_subtotal_id'] ); ?>">0</span>
			</div>
			<div class="bill-fees-list" id="<?php echo esc_attr( $args['bill_fees_id'] ); ?>"></div>
			<div class="bill-item total-fees">
				<span><?php echo esc_html__( 'Total Fees', 'cbint' ); ?></span>
				<small><?php echo esc_html__( '$ USD', 'cbint' ); ?></small>
				<span class="amount" id="<?php echo esc_attr( $args['bill_total_fees_id'] ); ?>">0</span>
			</div>
			<div class="bill-item grand-total">
				<span><?php echo esc_html__( 'Grand Total', 'cbint' ); ?></span>
				<small><?php echo esc_html__( '$ USD', 'cbint' ); ?></small>
				<span class="amount" id="<?php echo esc_attr( $args['bill_grand_total_id'] ); ?>">0</span>
			</div>
		</div>
		<button
			type="button"
			<?php if ( $args['step_button_id'] !== '' ) : ?>
				id="<?php echo esc_attr( $args['step_button_id'] ); ?>"
			<?php endif; ?>
			data-role="go-step-2"
			<?php disabled( ! empty( $args['step_button_disabled'] ) ); ?>
			class="<?php echo esc_attr( $step_button_class ); ?>"><?php echo esc_html( $args['step_button_label'] ); ?></button>
	</div>
	<?php

	return ob_get_clean();
}

function cbint_get_booking_reservation_form_defaults( array $args = [] ) {
	return wp_parse_args(
		$args,
		[
			'form_id'        => 'reservation-form',
			'form_left_id'   => 'form-left',
			'form_right_id'  => 'form-right',
			'invoice_id'     => 'rooms-invoice',
			'country_id'     => 'guestCountry',
			'phone_id'       => 'guestPhone',
			'back_button_id' => 'rooms-back-step-1',
		]
	);
}

function cbint_render_booking_reservation_form( array $args = [] ) {
	$args = wp_parse_args(
		$args,
		[
			'form_id'             => '',
			'form_class'          => '',
			'form_left_id'        => '',
			'form_left_class'     => '',
			'form_right_id'       => '',
			'form_right_class'    => '',
			'invoice_id'          => '',
			'invoice_class'       => '',
			'country_id'          => '',
			'phone_id'            => '',
			'back_button_id'      => '',
			'back_button_class'   => '',
			'header_class'        => '',
			'submit_button_class' => '',
			'invoice_placeholder' => '',
		]
	);

	$form_class       = trim( 'cbint-booking-reservation__form ' . $args['form_class'] );
	$form_left_class  = trim( 'cbint-booking-reservation__panel cbint-booking-reservation__panel--guest ' . $args['form_left_class'] );
	$form_right_class = trim( 'cbint-booking-reservation__panel cbint-booking-reservation__panel--invoice ' . $args['form_right_class'] );
	$invoice_class    = trim( 'cbint-booking-reservation__invoice ' . $args['invoice_class'] );
	$header_class     = trim( 'double cbint-booking-reservation__header ' . $args['header_class'] );
	$back_class       = trim( 'cbint-booking-reservation__back ' . $args['back_button_class'] );
	$submit_class     = trim( 'cbint-booking-reservation__submit ' . $args['submit_button_class'] );

	ob_start();
	?>
	<form
		<?php if ( $args['form_id'] !== '' ) : ?>
			id="<?php echo esc_attr( $args['form_id'] ); ?>"
		<?php endif; ?>
		class="<?php echo esc_attr( $form_class ); ?>"
		data-role="reservation-form">
		<div
			<?php if ( $args['form_left_id'] !== '' ) : ?>
				id="<?php echo esc_attr( $args['form_left_id'] ); ?>"
			<?php endif; ?>
			class="<?php echo esc_attr( $form_left_class ); ?>"
			data-role="form-left">
			<div class="<?php echo esc_attr( $header_class ); ?>">
				<h3><?php echo esc_html__( 'Guest Information', 'cbint' ); ?></h3>
				<button
					type="button"
					<?php if ( $args['back_button_id'] !== '' ) : ?>
						id="<?php echo esc_attr( $args['back_button_id'] ); ?>"
					<?php endif; ?>
					class="<?php echo esc_attr( $back_class ); ?>"
					data-role="back-step-1"><?php echo esc_html__( 'Back to Rooms', 'cbint' ); ?></button>
			</div>
			<label class="single"><span><?php echo esc_html__( 'First Name', 'cbint' ); ?></span>
				<input type="text" name="guestFirstName" required>
			</label>
			<label class="single"><span><?php echo esc_html__( 'Last Name', 'cbint' ); ?></span>
				<input type="text" name="guestLastName" required>
			</label>
			<label class="single"><span><?php echo esc_html__( 'Email', 'cbint' ); ?></span>
				<input type="email" name="guestEmail" required>
			</label>
			<label class="single"><span><?php echo esc_html__( 'Gender', 'cbint' ); ?></span>
				<select name="guestGender" required>
					<option value="M"><?php echo esc_html__( 'Male', 'cbint' ); ?></option>
					<option value="F"><?php echo esc_html__( 'Female', 'cbint' ); ?></option>
					<option value="O"><?php echo esc_html__( 'Other', 'cbint' ); ?></option>
				</select>
			</label>
			<label class="single"><span><?php echo esc_html__( 'Country', 'cbint' ); ?></span>
				<select
					name="guestCountry"
					<?php if ( $args['country_id'] !== '' ) : ?>
						id="<?php echo esc_attr( $args['country_id'] ); ?>"
					<?php endif; ?>
					data-role="guest-country"
					required></select>
			</label>
			<label class="single"><span><?php echo esc_html__( 'Zip', 'cbint' ); ?></span>
				<input type="text" name="guestZip" required>
			</label>
			<label class="single"><span><?php echo esc_html__( 'Phone', 'cbint' ); ?></span>
				<input
					type="tel"
					name="guestPhone"
					<?php if ( $args['phone_id'] !== '' ) : ?>
						id="<?php echo esc_attr( $args['phone_id'] ); ?>"
					<?php endif; ?>
					data-role="guest-phone"
					required>
			</label>
			<input type="hidden" name="paymentMethod" value="credit">
			<input type="hidden" name="sendEmailConfirmation" value="true">
		</div>

		<div
			<?php if ( $args['form_right_id'] !== '' ) : ?>
				id="<?php echo esc_attr( $args['form_right_id'] ); ?>"
			<?php endif; ?>
			class="<?php echo esc_attr( $form_right_class ); ?>"
			data-role="form-right">
			<h3><?php echo esc_html__( 'Reservation Invoice', 'cbint' ); ?></h3>
			<div
				<?php if ( $args['invoice_id'] !== '' ) : ?>
					id="<?php echo esc_attr( $args['invoice_id'] ); ?>"
				<?php endif; ?>
				class="<?php echo esc_attr( $invoice_class ); ?>"
				data-role="rooms-invoice">
				<?php if ( $args['invoice_placeholder'] !== '' ) : ?>
					<p><?php echo esc_html( $args['invoice_placeholder'] ); ?></p>
				<?php endif; ?>
			</div>
			<label class="labelTerms">
				<input type="checkbox" required>
				<span><?php echo esc_html__( 'I have read and accept the', 'cbint' ); ?>&nbsp;<a href="#terms-container"><?php echo esc_html__( 'Terms & Conditions', 'cbint' ); ?></a>.</span>
			</label>

			<input type="hidden" name="startDate" value="">
			<input type="hidden" name="endDate" value="">
			<input type="hidden" name="propertyID" value="">
			<input type="hidden" name="bookingSourcePostId" value="">
			<button type="submit" class="<?php echo esc_attr( $submit_class ); ?>"><?php echo esc_html__( 'Confirm Reservation', 'cbint' ); ?></button>
		</div>
	</form>
	<?php

	return ob_get_clean();
}

function cbint_ajax_render_room_template() {
	$post_id  = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	$currency = isset( $_POST['currency'] ) && is_array( $_POST['currency'] ) ? wp_unslash( $_POST['currency'] ) : [];
	$room     = isset( $_POST['room'] ) && is_array( $_POST['room'] ) ? wp_unslash( $_POST['room'] ) : [];
	$options  = isset( $_POST['render_options'] ) && is_array( $_POST['render_options'] ) ? wp_unslash( $_POST['render_options'] ) : [];

	echo cbint_render_room_template_markup( $post_id, $currency, $room, $options ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	wp_die();
}

function cbint_get_cloudbeds_property_details( array $source ) {
	$property_id = sanitize_text_field( (string) ( $source['property_id'] ?? '' ) );
	$cache_key   = 'cloudbeds_property_' . $property_id;
	$cached      = get_transient( $cache_key );

	if ( $cached ) {
		return $cached;
	}

	$data = cbint_fetch_booking_hotel_details( $source );

	if ( is_wp_error( $data ) ) {
		return [];
	}

	if ( ! empty( $data['success'] ) && ! empty( $data['data'] ) ) {
		set_transient( $cache_key, $data['data'], MINUTE_IN_SECONDS * 15 );
		return $data['data'];
	}

	return [];
}

function cbint_get_booking_property_name( $post_id ) {
	$source = cbint_get_booking_source( $post_id );

	if ( empty( $source['property_id'] ) || empty( $source['api_key'] ) ) {
		return '';
	}

	$data = cbint_get_cloudbeds_property_details( $source );

	return esc_html( $data['propertyName'] ?? '' );
}

function cbint_get_booking_property_terms( $post_id ) {
	$source = cbint_get_booking_source( $post_id );

	if ( empty( $source['property_id'] ) || empty( $source['api_key'] ) ) {
		return '';
	}

	$data = cbint_get_cloudbeds_property_details( $source );

	return $data['propertyPolicy']['propertyTermsAndConditions'] ?? '';
}
