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
			'currencySymbol' => '',
			'currencyCode'   => '',
		]
	);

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

function cbint_render_room_template_markup( $post_id, array $currency, array $room ) {
	$context          = cbint_prepare_room_template_context( $post_id, $currency, $room );
	$room             = $context['room'];
	$currency         = $context['currency'];
	$photo            = $context['photo'];
	$adults_options   = $context['adults_options'];
	$children_options = $context['children_options'];
	$svg_path         = CBINT_PLUGIN_PATH . 'images/brand-svg/Casacol_Icons_regular_Guests-14.svg';
	$svg              = file_get_contents( $svg_path );

	ob_start();
	?>
	<div class="room-card" data-room="<?php echo esc_attr( $room['roomTypeID'] ); ?>">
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
							<button class="select-rate" data-rateid="<?php echo esc_attr( $rate['roomRateID'] ); ?>" data-rate="<?php echo esc_attr( $rate['roomRate'] ); ?>">
								<?php echo esc_html__( 'Select', 'cbint' ); ?>
							</button>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<form class="checkout-room">
				<div class="room-info">
					<input type="text" name="propertyID" value="<?php echo esc_attr( $post_id ); ?>" readonly hidden>
					<input type="text" name="roomTypeID" value="<?php echo esc_attr( $room['roomTypeID'] ); ?>" readonly hidden>
					<input type="text" name="roomRateID" value="" readonly hidden>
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

			<div class="room-gallery" id="<?php echo esc_attr( $room['roomTypeID'] ); ?>" data-caption="<?php echo esc_attr( $room['roomTypeName'] ); ?>">
				<?php if ( ! empty( $room['roomTypePhotos'] ) ) : ?>
					<?php foreach ( $room['roomTypePhotos'] as $index => $gallery_photo ) : ?>
						<?php
						$json          = json_encode(
							[
								'url'       => $gallery_photo['image'],
								'slideshow' => esc_attr( $room['roomTypeID'] ),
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
							data-elementor-lightbox-slideshow="<?php echo esc_attr( $room['roomTypeID'] ); ?>"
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

function cbint_ajax_render_room_template() {
	$post_id  = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0;
	$currency = isset( $_POST['currency'] ) && is_array( $_POST['currency'] ) ? wp_unslash( $_POST['currency'] ) : [];
	$room     = isset( $_POST['room'] ) && is_array( $_POST['room'] ) ? wp_unslash( $_POST['room'] ) : [];

	echo cbint_render_room_template_markup( $post_id, $currency, $room ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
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
