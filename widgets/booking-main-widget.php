<?php
namespace Elementor;

class Booking_Single_Widget extends Widget_Base {


	public function get_name() {
		return 'booking_main';
	}


	public function get_title() {
		return 'Booking Single';
	}


	public function get_icon() {
		return 'eicon-cloud-check';
	}


	public function get_categories() {
		return ['cloudbeds_integration'];
	}

	public function get_keywords() {
		return [ 'booking', 'cloudbeds', 'rooms' ];
	}

	public function get_script_depends() {
		wp_register_script(
			'bold-checkout',
			'https://checkout.bold.co/library/boldPaymentButton.js',
			[],
			null,
			true
		);

		return [ 'cbint-scripts', 'bold-checkout' ];
	}

	public function get_style_depends() {
		return [ 'e-swiper' ];
	}

	protected function get_shared_surface_selectors() {
		return '{{WRAPPER}} .room-card, {{WRAPPER}} .cart-room, {{WRAPPER}} #dates-cart, {{WRAPPER}} #bill-cart, {{WRAPPER}} .cbint-booking-reservation__panel--guest, {{WRAPPER}} .cbint-booking-reservation__panel--invoice';
	}

	protected function get_shared_input_selectors() {
		return '{{WRAPPER}} input, {{WRAPPER}} select, {{WRAPPER}} button';
	}

	protected function get_shared_text_selectors() {
		return '{{WRAPPER}} .room-card p, {{WRAPPER}} .room-card span, {{WRAPPER}} .room-card li, {{WRAPPER}} .cart-room p, {{WRAPPER}} .cart-room label, {{WRAPPER}} #bill-cart span, {{WRAPPER}} #bill-cart small, {{WRAPPER}} #dates-cart p, {{WRAPPER}} #dates-cart span, {{WRAPPER}} .invoice-room p';
	}

	protected function get_shared_price_selectors() {
		return '{{WRAPPER}} .room-card .rate-price, {{WRAPPER}} .cart-room .price, {{WRAPPER}} #bill-cart .amount';
	}

	protected function get_shared_accent_selectors() {
		return '{{WRAPPER}} .room-card h3, {{WRAPPER}} .cart-room h4, {{WRAPPER}} #dates-cart h4, {{WRAPPER}} #rooms-guests > h3, {{WRAPPER}} .cbint-booking-reservation__panel--guest h3, {{WRAPPER}} .cbint-booking-reservation__panel--invoice h3, {{WRAPPER}} #bill-cart .grand-total';
	}


	protected function _register_controls() {
		$this->start_controls_section('content_section', [
			'label' => __('Layout', 'cbint'),
		]);

		$this->add_responsive_control('layout_gaps', [
			'label' => esc_html__( 'Layout Gaps', 'cbint' ),
			'type' => Controls_Manager::GAPS,
			'size_units' => [ 'px', '%', 'em', 'rem', 'vw', 'custom' ],
			'default' => [
				'unit' => 'px',
			],
			'selectors' => [
				'{{WRAPPER}} #rooms-step-1' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #rooms-date label' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #rooms-main' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #rooms-available' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #rooms-guests' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #rooms-cart' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #reservation-form' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #form-left' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #form-right' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #rooms-invoice' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
			],
			'responsive' => true,
			'conversion_map' => [
				'old_key' => 'size',
				'new_key' => 'column',
			],
			'upgrade_conversion_map' => [
				'old_key' => 'size',
				'new_keys' => [ 'column', 'row' ],
			],
			'validators' => [
				'Number' => [
					'min' => 0,
				],
			],
		]);

		$this->add_responsive_control(
			'layout_padding',
			[
				'label'      => __('Layout Padding', 'cbint'),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => ['px'],
				'default'    => [
					'top'    => '16',
					'right'  => '16',
					'bottom' => '16',
					'left'   => '16',
					'unit'   => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					'{{WRAPPER}} .room-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .cart-room' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #dates-cart' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #bill-cart' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #form-left, {{WRAPPER}} .cbint-booking-reservation__panel--guest' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #form-right, {{WRAPPER}} .cbint-booking-reservation__panel--invoice' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .room-modal-content' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .room-modal-close' => 'margin: calc({{TOP}}{{UNIT}} / -2) calc({{RIGHT}}{{UNIT}} / -2) 0{{UNIT}} calc({{RIGHT}}{{UNIT}} / 2);',
				],
			]
		);

		$this->add_responsive_control(
			'card_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'cbint' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors' => [
					'{{WRAPPER}} .room-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .cart-room' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #dates-cart' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #bill-cart' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #form-left, {{WRAPPER}} .cbint-booking-reservation__panel--guest' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #form-right, {{WRAPPER}} .cbint-booking-reservation__panel--invoice' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .room-image' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .room-gallery a' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} .room-modal-content' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control('card_spacing', [
			'label' => __('Card Spacing', 'text-domain'),
			'type' => \Elementor\Controls_Manager::SLIDER,
			'size_units' => ['px'],
			'responsive' => true,
			'range' => [
				'px' => ['min' => 0, 'max' => 50],
			],
			'default' => ['unit' => 'px', 'size' => 16],
			'selectors'  => [
				'{{WRAPPER}} .room-card' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .room-header' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .room-info' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .room-guests' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} #reservation-form label' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .room-modal-body' => 'gap: {{SIZE}}{{UNIT}};',
				'{{WRAPPER}} .room-gallery' => 'gap: calc({{SIZE}}{{UNIT}} / 4);',
			],
		]);

		$this->end_controls_section();



		$this->start_controls_section('inputs_section', [
			'label' => __('Inputs', 'cbint'),
		]);

		$this->add_responsive_control(
			'input_padding',
			[
				'label'      => __('Input Padding', 'cbint'),
				'type'       => \Elementor\Controls_Manager::DIMENSIONS,
				'size_units' => ['px'],
				'default'    => [
					'top'    => '8',
					'right'  => '16',
					'bottom' => '8',
					'left'   => '16',
					'unit'   => 'px',
					'isLinked' => true,
				],
				'selectors'  => [
					$this->get_shared_input_selectors() => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'input_border_radius',
			[
				'label' => esc_html__( 'Input Border Radius', 'cbint' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em', 'rem', 'custom' ],
				'selectors' => [
					$this->get_shared_input_selectors() => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();








		$this->start_controls_section(
			'style_section',
			[
				'label' => __( 'Card Styles', 'cbint' ),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'card_border',
				'label' => __( 'Card Border', 'cbint' ),
				'selector' => $this->get_shared_surface_selectors(),
			]
		);

		$this->start_controls_tabs( 'card_style_tabs', [] );

		$this->start_controls_tab(
			'card_normal',
			[
				'label' => esc_html__( 'Normal', 'cbint' ),
			]
		);

		$this->add_control(
			'card_color',
			[
				'label' => esc_html__( 'Card Color', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					$this->get_shared_surface_selectors() => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_background',
			[
				'label' => esc_html__( 'Card Backgound', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					$this->get_shared_surface_selectors() => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'modal_background',
			[
				'label' => esc_html__( 'Details Backgound', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					'{{WRAPPER}} .room-modal-content' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'card_hover',
			[
				'label' => esc_html__( 'Hover', 'cbint' ),
			]
		);

		$this->add_control(
			'card_color_hover',
			[
				'label' => esc_html__( 'Card Color Hover', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .room-card:hover,{{WRAPPER}} .room-card:focus' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} .cart-room:hover,{{WRAPPER}} .cart-room:focus' => 'fill: {{VALUE}}; color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_background_hover',
			[
				'label' => esc_html__( 'Card Backgound Hover', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .room-card:hover, {{WRAPPER}} .room-card:focus' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .cart-room:hover, {{WRAPPER}} .cart-room:focus' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_border_hover',
			[
				'label' => __( 'Card Border Hover', 'cbint' ),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .room-card:hover,{{WRAPPER}} .room-card:focus' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} .cart-room:hover,{{WRAPPER}} .cart-room:focus' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();



		$this->start_controls_section(
			'typography_section',
			[
				'label' => __( 'Card Typography', 'cbint' ),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'card_text_color',
			[
				'label' => esc_html__( 'Card Text', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					$this->get_shared_text_selectors() => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_accent_color',
			[
				'label' => esc_html__( 'Card Accents', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					$this->get_shared_accent_selectors() => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'card_text_typography',
				'label' => __( 'Text Typography', 'cbint' ),
				'selector' => $this->get_shared_text_selectors(),
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'card_price_typography',
				'label' => __( 'Pricing Typography', 'cbint' ),
				'selector' => $this->get_shared_price_selectors(),
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'card_accent_typography',
				'label' => __( 'Accents Typography', 'cbint' ),
				'selector' => $this->get_shared_accent_selectors(),
			]
		);

		$this->end_controls_section();




		$this->start_controls_section(
			'input_style',
			[
				'label' => __( 'Input Style', 'cbint' ),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'input_typography',
				'label' => __( 'Input Typography', 'cbint' ),
				'selector' => $this->get_shared_input_selectors(),
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'input_border',
				'label' => __( 'Input Border', 'cbint' ),
				'selector' => $this->get_shared_input_selectors(),
			]
		);

		$this->start_controls_tabs( 'input_style_tabs', [] );

		$this->start_controls_tab(
			'input_normal',
			[
				'label' => esc_html__( 'Normal', 'cbint' ),
			]
		);

		$this->add_control(
			'input_color',
			[
				'label' => esc_html__( 'Input Color', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					$this->get_shared_input_selectors() => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'input_background',
			[
				'label' => esc_html__( 'Input Backgound', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					$this->get_shared_input_selectors() => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'input_hover',
			[
				'label' => esc_html__( 'Hover', 'cbint' ),
			]
		);

		$this->add_control(
			'input_color_hover',
			[
				'label' => esc_html__( 'Input Color Hover', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} input:hover, {{WRAPPER}} input:focus' => 'color: {{VALUE}};',
					'{{WRAPPER}} input:hover svg, {{WRAPPER}} input:focus svg' => 'fill: {{VALUE}};',
					'{{WRAPPER}} select:hover, {{WRAPPER}} select:focus' => 'color: {{VALUE}};',
					'{{WRAPPER}} select:hover svg, {{WRAPPER}} select:focus svg' => 'fill: {{VALUE}};',
					'{{WRAPPER}} button:hover, {{WRAPPER}} button:focus' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'input_background_hover',
			[
				'label' => esc_html__( 'Input Backgound Hover', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} input:hover, {{WRAPPER}} input:focus' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} select:hover, {{WRAPPER}} select:focus' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} button:hover, {{WRAPPER}} button:focus' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'input_border_hover',
			[
				'label' => __( 'Input Border Hover', 'cbint' ),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} input:hover, {{WRAPPER}} input:focus' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} select:hover, {{WRAPPER}} select:focus' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} button:hover, {{WRAPPER}} button:focus' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();













		$this->start_controls_section(
			'action_style',
			[
				'label' => __( 'Action Style', 'cbint' ),
				'tab' => \Elementor\Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'action_typography',
				'label' => __( 'Action Typography', 'cbint' ),
				'selector' => '{{WRAPPER}} button',
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'action_border',
				'label' => __( 'Action Border', 'cbint' ),
				'selector' => '{{WRAPPER}} button',
			]
		);

		$this->start_controls_tabs( 'action_style_tabs', [] );

		$this->start_controls_tab(
			'action_normal',
			[
				'label' => esc_html__( 'Normal', 'cbint' ),
			]
		);

		$this->add_control(
			'action_color',
			[
				'label' => esc_html__( 'Action Color', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					'{{WRAPPER}} button' => 'fill: {{VALUE}}; color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'action_background',
			[
				'label' => esc_html__( 'Action Backgound', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'default' => '',
				'selectors' => [
					'{{WRAPPER}} button' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'action_hover',
			[
				'label' => esc_html__( 'Hover', 'cbint' ),
			]
		);

		$this->add_control(
			'action_color_hover',
			[
				'label' => esc_html__( 'Action Color Hover', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} button:hover, {{WRAPPER}} button:focus' => 'color: {{VALUE}};',
					'{{WRAPPER}} button:hover svg, {{WRAPPER}} button:focus svg' => 'fill: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'action_background_hover',
			[
				'label' => esc_html__( 'Action Backgound Hover', 'cbint' ),
				'type' => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} button:hover, {{WRAPPER}} button:focus' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'action_border_hover',
			[
				'label' => __( 'Action Border Hover', 'cbint' ),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} button:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->end_controls_tabs();

		$this->end_controls_section();


	}

	protected function render() {
		$post_id       = get_the_ID() ? (int) get_the_ID() : (int) get_queried_object_id();
		$source        = cbint_get_booking_source_for_runtime( $post_id, wp_unslash( $_GET ) );
		$source_scope  = cbint_resolve_booking_widget_source_scope(
			[
				'widget_id'        => $this->get_id(),
				'source_mode'      => 'single',
				'selected_sources' => ! empty( $source['post_id'] ) ? [ (int) $source['post_id'] ] : [],
			],
			[
				'default_source_id' => ! empty( $source['post_id'] ) ? (int) $source['post_id'] : $post_id,
				'include_unsearchable' => true,
				'include_broken'       => true,
			]
		);
		$widget_config = cbint_get_booking_script_context_from_source( $source, $post_id );
		$widget_config['widget_id']        = $source_scope['widget_id'];
		$widget_config['post_id']          = $post_id;
		$widget_config['source_mode']      = $source_scope['source_mode'];
		$widget_config['source_ids']       = $source_scope['source_ids'];
		$widget_config['active_source_id'] = (int) $source_scope['active_source_id'];
		$svg_path = CBINT_PLUGIN_PATH . 'images/brand-svg/Casacol_Icons_regular_Guests-14.svg';
		$svg      = file_get_contents( $svg_path );
		?>



		<section
			id="rooms-layout"
			class="cbint-booking-single cbint-booking-ui"
			data-cbint-booking-single="yes"
			data-config="<?php echo esc_attr( wp_json_encode( $widget_config ) ); ?>">
			<div id="rooms-step-1" class="cbint-booking-ui__step cbint-booking-ui__step--availability" data-role="step-1">
				<?php
				echo cbint_render_booking_date_search_panel();
				?>
				<div id="rooms-main" class="cbint-booking-ui__main visually-hidden" data-role="rooms-main">
					<div id="rooms-available" class="cbint-booking-ui__results" data-role="rooms-available">
						<div class="room-card">
							<div class="room-header">
								<div class="room-image">
									<div style="background:#f6f6f6;height: 100%;width: 100%;"></div>
								</div>
								<div class="room-info">
									<h3><?php echo esc_html__( 'Loading Rooms...', 'cbint' ); ?></h3>
									<p class="room-g"><strong><?php echo esc_html__( 'Max guests:', 'cbint' ); ?></strong> <?php echo $svg; ?> X</p>
									<button class="room-description-btn" data-room="120522">
										<?php echo esc_html__( 'Room Details', 'cbint' ); ?>
									</button>
								</div>

							</div>
							<div class="room-body">
								<div class="rate-options price">
									<div class="rate-option best-rate">
										<span class="rate-name"><?php echo esc_html__( 'Default', 'cbint' ); ?></span>
										<span class="rate-price"><small><?php echo esc_html__( '$ USD', 'cbint' ); ?></small>&nbsp;100</span>
										<button class="select-rate" data-rateid="217376" data-rate="122">
											<?php echo esc_html__( 'Select', 'cbint' ); ?>
										</button>
									</div>
								</div>
							</div>
						</div>
					</div>
					<?php
					echo cbint_render_booking_summary_panel(
						[
							'summary_id'     => 'rooms-guests',
							'step_button_id' => 'rooms-go-step-2',
						]
					);
					?>
				</div>
				<div id="room-modal" class="cbint-booking-ui__modal" data-role="room-modal" style="display:none;">
					<div class="room-modal-content cbint-booking-ui__modal-content">
						<p class="room-modal-close cbint-booking-ui__modal-close"><?php echo esc_html__( 'Close&nbsp;&times;', 'cbint' ); ?></p>
						<div class="room-modal-body cbint-booking-ui__modal-body" data-role="room-modal-body"></div>
					</div>
				</div>
			</div>
			<div id="rooms-step-2" class="cbint-booking-ui__step cbint-booking-ui__step--reservation" data-role="step-2">
				<?php
				echo cbint_render_booking_reservation_form( cbint_get_booking_reservation_form_defaults() );
				?>
			</div>

		</section>

		<?php


	}
}

class Booking_Main_Widget extends Booking_Single_Widget {
}
