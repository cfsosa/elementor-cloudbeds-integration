<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function cbint_boot_confirmation_presenter() {
	add_action( 'wp_enqueue_scripts', 'cbint_enqueue_confirmation_styles', 20 );
}

function cbint_enqueue_confirmation_styles() {
	if ( is_admin() ) {
		return;
	}

	wp_add_inline_style( 'cbint-styles', cbint_get_confirmation_styles() );
}

function cbint_get_confirmation_styles() {
	return '
	.cbint-confirmation {
		--cbint-accent: #265b4e;
		--cbint-accent-soft: #eef5f2;
		--cbint-border: rgba(38, 91, 78, 0.14);
		--cbint-divider: rgba(23, 49, 44, 0.08);
		--cbint-heading: #17312c;
		--cbint-text-muted: #51615d;
		--cbint-surface: #ffffff;
		--cbint-surface-alt: #f8fbfa;
		--cbint-shadow: 0 16px 40px rgba(14, 36, 30, 0.06);
		--cbint-hero-glow: rgba(38, 91, 78, 0.16);
		--cbint-action-primary-bg: var(--cbint-accent);
		--cbint-action-primary-text: #ffffff;
		--cbint-action-secondary-bg: var(--cbint-surface);
		--cbint-action-secondary-text: var(--cbint-accent);
		--cbint-action-secondary-border: var(--cbint-border);
		--cbint-action-hover-shadow: 0 12px 24px rgba(14, 36, 30, 0.1);
		margin: 32px 0;
		font-family: inherit;
		color: var(--cbint-heading);
	}
	.cbint-confirmation--compact {
		margin: 20px 0;
	}
	.cbint-confirmation--status-only .cbint-confirmation__grid {
		display: none;
	}
	.cbint-confirmation__shell {
		display: grid;
		gap: 20px;
	}
	.cbint-confirmation__hero,
	.cbint-confirmation__card {
		border: 1px solid var(--cbint-border);
		border-radius: 20px;
		background: var(--cbint-surface);
		box-shadow: var(--cbint-shadow);
	}
	.cbint-confirmation__hero {
		padding: 28px;
		background:
			radial-gradient(circle at top right, var(--cbint-hero-glow), transparent 38%),
			linear-gradient(180deg, var(--cbint-surface) 0%, var(--cbint-surface-alt) 100%);
	}
	.cbint-confirmation__eyebrow {
		margin: 0 0 10px;
		font-size: 12px;
		font-weight: 700;
		letter-spacing: 0.14em;
		text-transform: uppercase;
		color: var(--cbint-accent);
	}
	.cbint-confirmation__title {
		margin: 0 0 10px;
		font-size: clamp(28px, 4vw, 40px);
		line-height: 1.05;
		color: var(--cbint-heading);
	}
	.cbint-confirmation__message,
	.cbint-confirmation__note {
		margin: 0;
		color: var(--cbint-text-muted);
		font-size: 16px;
		line-height: 1.6;
	}
	.cbint-confirmation__note {
		margin-top: 14px;
	}
	.cbint-confirmation__badges {
		display: flex;
		flex-wrap: wrap;
		gap: 10px;
		margin-top: 18px;
	}
	.cbint-confirmation__badge {
		display: inline-flex;
		align-items: center;
		padding: 8px 12px;
		border-radius: 999px;
		background: var(--cbint-accent-soft);
		color: var(--cbint-accent);
		font-size: 13px;
		font-weight: 700;
	}
	.cbint-confirmation__grid {
		display: grid;
		grid-template-columns: repeat(2, minmax(0, 1fr));
		gap: 20px;
	}
	.cbint-confirmation__grid--single {
		grid-template-columns: 1fr;
	}
	.cbint-confirmation__card {
		padding: 22px;
	}
	.cbint-confirmation__support {
		margin-top: 18px;
		padding-top: 18px;
		border-top: 1px solid var(--cbint-divider);
	}
	.cbint-confirmation__support p {
		margin: 0 0 12px;
		color: var(--cbint-text-muted);
		font-size: 15px;
		line-height: 1.6;
	}
	.cbint-confirmation__card h2 {
		margin: 0 0 16px;
		font-size: 20px;
		color: var(--cbint-heading);
	}
	.cbint-confirmation__list,
	.cbint-confirmation__steps,
	.cbint-confirmation__rooms {
		margin: 0;
		padding: 0;
		list-style: none;
	}
	.cbint-confirmation__list li,
	.cbint-confirmation__rooms li {
		display: flex;
		justify-content: space-between;
		gap: 16px;
		padding: 10px 0;
		border-top: 1px solid var(--cbint-divider);
	}
	.cbint-confirmation__list li:first-child,
	.cbint-confirmation__rooms li:first-child {
		border-top: 0;
		padding-top: 0;
	}
	.cbint-confirmation__label {
		font-weight: 700;
		color: var(--cbint-heading);
	}
	.cbint-confirmation__value {
		text-align: right;
		color: var(--cbint-text-muted);
	}
	.cbint-confirmation__steps li {
		position: relative;
		padding-left: 18px;
		margin-top: 12px;
		color: var(--cbint-text-muted);
		line-height: 1.6;
	}
	.cbint-confirmation__steps li:first-child {
		margin-top: 0;
	}
	.cbint-confirmation__steps li::before {
		content: "";
		position: absolute;
		top: 10px;
		left: 0;
		width: 8px;
		height: 8px;
		border-radius: 50%;
		background: var(--cbint-accent);
	}
	.cbint-confirmation__rooms {
		margin-top: 14px;
		padding-top: 14px;
		border-top: 1px solid var(--cbint-divider);
	}
	.cbint-confirmation__actions {
		display: flex;
		flex-wrap: wrap;
		gap: 12px;
		margin-top: 20px;
	}
	.cbint-confirmation__action {
		display: inline-flex;
		align-items: center;
		justify-content: center;
		min-height: 44px;
		padding: 0 18px;
		border-radius: 999px;
		text-decoration: none;
		font-weight: 700;
		transition: transform 0.18s ease, box-shadow 0.18s ease;
	}
	.cbint-confirmation__action:hover {
		transform: translateY(-1px);
		box-shadow: var(--cbint-action-hover-shadow);
	}
	.cbint-confirmation__action--primary {
		background: var(--cbint-action-primary-bg);
		color: var(--cbint-action-primary-text);
	}
	.cbint-confirmation__action--secondary {
		border: 1px solid var(--cbint-action-secondary-border);
		background: var(--cbint-action-secondary-bg);
		color: var(--cbint-action-secondary-text);
	}
	.cbint-confirmation--success {
		--cbint-accent: #1f6b50;
		--cbint-accent-soft: #ebf7f1;
		--cbint-border: rgba(31, 107, 80, 0.16);
	}
	.cbint-confirmation--warning {
		--cbint-accent: #9a6400;
		--cbint-accent-soft: #fff6dd;
		--cbint-border: rgba(154, 100, 0, 0.2);
		--cbint-heading: #4f3804;
		--cbint-text-muted: #6d5927;
	}
	.cbint-confirmation--danger {
		--cbint-accent: #aa2f2f;
		--cbint-accent-soft: #fceced;
		--cbint-border: rgba(170, 47, 47, 0.18);
		--cbint-heading: #4b1c1c;
		--cbint-text-muted: #755050;
	}
	@media (max-width: 767px) {
		.cbint-confirmation__hero,
		.cbint-confirmation__card {
			padding: 20px;
			border-radius: 16px;
		}
		.cbint-confirmation__grid {
			grid-template-columns: 1fr;
		}
		.cbint-confirmation__list li,
		.cbint-confirmation__rooms li {
			flex-direction: column;
			align-items: flex-start;
		}
		.cbint-confirmation__value {
			text-align: left;
		}
	}
	';
}

function cbint_get_confirmation_render_defaults() {
	return [
		'display_mode'           => 'full',
		'show_status_hero'       => true,
		'show_booking_summary'   => true,
		'show_guest_details'     => true,
		'show_stay_details'      => true,
		'show_rooms'             => true,
		'show_payment_reference' => true,
		'show_reservation_id'    => true,
		'show_next_steps'        => true,
		'show_action_buttons'    => true,
		'empty_state_behavior'   => 'show_placeholder',
		'support_cta_text'       => '',
		'support_cta_url'        => '',
	];
}

function cbint_normalize_confirmation_render_args( array $args = [] ) {
	$args     = wp_parse_args( $args, cbint_get_confirmation_render_defaults() );
	$booleans = [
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

	foreach ( $booleans as $key ) {
		$args[ $key ] = ! empty( $args[ $key ] );
	}

	$args['display_mode'] = sanitize_key( $args['display_mode'] );

	if ( ! in_array( $args['display_mode'], [ 'full', 'compact', 'status_only' ], true ) ) {
		$args['display_mode'] = 'full';
	}

	$args['empty_state_behavior'] = sanitize_key( $args['empty_state_behavior'] );

	if ( ! in_array( $args['empty_state_behavior'], [ 'show_placeholder', 'hide_widget', 'show_support_message' ], true ) ) {
		$args['empty_state_behavior'] = 'show_placeholder';
	}

	$args['support_cta_text'] = sanitize_text_field( (string) $args['support_cta_text'] );
	$args['support_cta_url']  = esc_url_raw( (string) $args['support_cta_url'] );

	return $args;
}

function cbint_is_confirmation_view_model_empty( array $view_model ) {
	return empty( $view_model['transaction'] ) && $view_model['reference_id'] === '';
}

function cbint_get_confirmation_actions( array $view_model, array $render_args = [] ) {
	$render_args = cbint_normalize_confirmation_render_args( $render_args );
	$actions = [];

	if ( ! $render_args['show_action_buttons'] ) {
		return [];
	}

	if ( $view_model['booking_url'] !== '' && in_array( $view_model['payment_state'], [ 'declined', 'failed', 'expired', 'reversed', 'checkout_pending', 'created', 'unknown' ], true ) ) {
		$actions[] = [
			'label' => 'Return to booking',
			'url'   => $view_model['booking_url'],
			'type'  => 'primary',
		];
	}

	if ( $view_model['booking_url'] !== '' && empty( $actions ) ) {
		$actions[] = [
			'label' => 'View booking page',
			'url'   => $view_model['booking_url'],
			'type'  => 'secondary',
		];
	}

	if ( $render_args['support_cta_text'] !== '' && $render_args['support_cta_url'] !== '' ) {
		$actions[] = [
			'label' => $render_args['support_cta_text'],
			'url'   => $render_args['support_cta_url'],
			'type'  => empty( $actions ) ? 'primary' : 'secondary',
		];
	}

	return $actions;
}

function cbint_render_confirmation_booking_details( array $view_model, array $render_args = [] ) {
	$render_args = cbint_normalize_confirmation_render_args( $render_args );
	$details = [];

	if ( $view_model['property_name'] !== '' ) {
		$details[] = [
			'label' => 'Property',
			'value' => $view_model['property_name'],
		];
	}

	if ( $render_args['show_guest_details'] && $view_model['guest_name'] !== '' ) {
		$details[] = [
			'label' => 'Guest',
			'value' => $view_model['guest_name'],
		];
	}

	if ( $render_args['show_guest_details'] && $view_model['guest_email'] !== '' ) {
		$details[] = [
			'label' => 'Email',
			'value' => $view_model['guest_email'],
		];
	}

	if ( $render_args['show_stay_details'] && $view_model['checkin_label'] !== '' ) {
		$details[] = [
			'label' => 'Check-in',
			'value' => $view_model['checkin_label'],
		];
	}

	if ( $render_args['show_stay_details'] && $view_model['checkout_label'] !== '' ) {
		$details[] = [
			'label' => 'Check-out',
			'value' => $view_model['checkout_label'],
		];
	}

	if ( $render_args['show_stay_details'] && $view_model['nights'] > 0 ) {
		$details[] = [
			'label' => 'Stay length',
			'value' => sprintf( _n( '%d night', '%d nights', $view_model['nights'], 'cbint' ), $view_model['nights'] ),
		];
	}

	if ( $render_args['show_stay_details'] && $view_model['guest_count_label'] !== '' ) {
		$details[] = [
			'label' => 'Guests',
			'value' => $view_model['guest_count_label'],
		];
	}

	if ( $view_model['total_label'] !== '' ) {
		$details[] = [
			'label' => 'Total paid',
			'value' => $view_model['total_label'],
		];
	}

	if ( $render_args['show_payment_reference'] && $view_model['reference_id'] !== '' ) {
		$details[] = [
			'label' => 'Payment reference',
			'value' => $view_model['reference_id'],
		];
	}

	if ( $render_args['show_reservation_id'] && $view_model['reservation_id'] !== '' ) {
		$details[] = [
			'label' => 'Reservation ID',
			'value' => $view_model['reservation_id'],
		];
	}

	if ( empty( $details ) ) {
		return '<p class="cbint-confirmation__note">Booking details will appear here as soon as they are available.</p>';
	}

	ob_start();
	?>
	<ul class="cbint-confirmation__list">
		<?php foreach ( $details as $detail ) : ?>
			<li>
				<span class="cbint-confirmation__label"><?php echo esc_html( $detail['label'] ); ?></span>
				<span class="cbint-confirmation__value"><?php echo esc_html( $detail['value'] ); ?></span>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php if ( $render_args['show_rooms'] && ! empty( $view_model['rooms'] ) ) : ?>
		<ul class="cbint-confirmation__rooms">
			<?php foreach ( $view_model['rooms'] as $room ) : ?>
				<li>
					<span class="cbint-confirmation__label"><?php echo esc_html( $room['name'] ); ?></span>
					<span class="cbint-confirmation__value">
						<?php
						echo esc_html(
							sprintf(
								_n( '%d room', '%d rooms', $room['quantity'], 'cbint' ),
								$room['quantity']
							)
						);
						?>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php

	return ob_get_clean();
}

function cbint_render_confirmation_support_block( array $render_args ) {
	if ( $render_args['support_cta_text'] === '' || $render_args['support_cta_url'] === '' ) {
		return '';
	}

	ob_start();
	?>
	<div class="cbint-confirmation__support">
		<p><?php echo esc_html__( 'Need help with your booking?', 'cbint' ); ?></p>
		<div class="cbint-confirmation__actions">
			<a class="cbint-confirmation__action cbint-confirmation__action--secondary" href="<?php echo esc_url( $render_args['support_cta_url'] ); ?>">
				<?php echo esc_html( $render_args['support_cta_text'] ); ?>
			</a>
		</div>
	</div>
	<?php

	return ob_get_clean();
}

function cbint_render_booking_confirmation( array $render_args = [] ) {
	$render_args = cbint_normalize_confirmation_render_args( $render_args );
	$view_model = cbint_build_confirmation_view_model();
	$descriptor = $view_model['descriptor'];
	$is_empty   = cbint_is_confirmation_view_model_empty( $view_model );

	if ( $is_empty && $render_args['empty_state_behavior'] === 'hide_widget' ) {
		return '';
	}

	$actions      = cbint_get_confirmation_actions( $view_model, $render_args );
	$wrapper_mode = str_replace( '_', '-', $render_args['display_mode'] );
	$grid_classes = [ 'cbint-confirmation__grid' ];
	$show_summary = $render_args['show_booking_summary'] && $render_args['display_mode'] !== 'status_only';
	$show_steps   = $render_args['show_next_steps'] && $render_args['display_mode'] !== 'status_only';

	if ( ( $show_summary && ! $show_steps ) || ( ! $show_summary && $show_steps ) ) {
		$grid_classes[] = 'cbint-confirmation__grid--single';
	}

	ob_start();
	?>
	<section class="cbint-confirmation cbint-confirmation--<?php echo esc_attr( $descriptor['tone'] ); ?> cbint-confirmation--<?php echo esc_attr( $wrapper_mode ); ?>">
		<div class="cbint-confirmation__shell">
			<?php if ( $render_args['show_status_hero'] ) : ?>
				<div class="cbint-confirmation__hero">
					<p class="cbint-confirmation__eyebrow"><?php echo esc_html( $descriptor['eyebrow'] ); ?></p>
					<h1 class="cbint-confirmation__title"><?php echo esc_html( $descriptor['title'] ); ?></h1>
					<p class="cbint-confirmation__message"><?php echo esc_html( $descriptor['message'] ); ?></p>
					<?php if ( ! empty( $descriptor['note'] ) ) : ?>
						<p class="cbint-confirmation__note"><?php echo esc_html( $descriptor['note'] ); ?></p>
					<?php endif; ?>

					<div class="cbint-confirmation__badges">
						<span class="cbint-confirmation__badge">
							<?php echo esc_html( ucwords( str_replace( '_', ' ', $view_model['payment_state'] ?: 'unknown' ) ) ); ?>
						</span>
						<span class="cbint-confirmation__badge">
							<?php echo esc_html( ucwords( str_replace( '_', ' ', $view_model['reservation_state'] ?: 'pending' ) ) ); ?>
						</span>
						<?php if ( $render_args['show_payment_reference'] && $view_model['reference_id'] !== '' ) : ?>
							<span class="cbint-confirmation__badge"><?php echo esc_html( $view_model['reference_id'] ); ?></span>
						<?php endif; ?>
					</div>

					<?php if ( ! empty( $actions ) ) : ?>
						<div class="cbint-confirmation__actions">
							<?php foreach ( $actions as $action ) : ?>
								<a class="cbint-confirmation__action cbint-confirmation__action--<?php echo esc_attr( $action['type'] ); ?>" href="<?php echo esc_url( $action['url'] ); ?>">
									<?php echo esc_html( $action['label'] ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<?php if ( $is_empty && $render_args['empty_state_behavior'] === 'show_support_message' ) : ?>
						<?php echo cbint_render_confirmation_support_block( $render_args ); ?>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $show_summary || $show_steps ) : ?>
				<div class="<?php echo esc_attr( implode( ' ', $grid_classes ) ); ?>">
					<?php if ( $show_summary ) : ?>
						<div class="cbint-confirmation__card">
							<h2>Booking summary</h2>
							<?php echo cbint_render_confirmation_booking_details( $view_model, $render_args ); ?>
						</div>
					<?php endif; ?>
					<?php if ( $show_steps ) : ?>
						<div class="cbint-confirmation__card">
							<h2>What happens next</h2>
							<ul class="cbint-confirmation__steps">
								<?php foreach ( $descriptor['steps'] as $step ) : ?>
									<li><?php echo esc_html( $step ); ?></li>
								<?php endforeach; ?>
							</ul>
							<?php if ( $is_empty && $render_args['empty_state_behavior'] === 'show_support_message' && ! $render_args['show_status_hero'] ) : ?>
								<?php echo cbint_render_confirmation_support_block( $render_args ); ?>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php

	return ob_get_clean();
}
