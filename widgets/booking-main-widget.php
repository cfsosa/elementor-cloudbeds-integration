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
				'{{WRAPPER}} section' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #reservation-form' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #form-left' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #form-right' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
				'{{WRAPPER}} #form-actions' => 'gap: {{ROW}}{{UNIT}} {{COLUMN}}{{UNIT}};row-gap: {{ROW}}{{UNIT}};column-gap: {{COLUMN}}{{UNIT}};',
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
					'{{WRAPPER}} #form-left' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #form-right' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
					'{{WRAPPER}} #form-left' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
					'{{WRAPPER}} #form-right' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
					'{{WRAPPER}} input, {{WRAPPER}} select, {{WRAPPER}} button' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
					'{{WRAPPER}} input, {{WRAPPER}} select, {{WRAPPER}} button' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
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
				'selector' => '{{WRAPPER}} .room-card, {{WRAPPER}} .cart-room, {{WRAPPER}} #dates-cart, {{WRAPPER}} #bill-cart, {{WRAPPER}} #form-left, {{WRAPPER}} #form-right',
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
					'{{WRAPPER}} .room-card' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} .cart-room' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} #dates-cart' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} #bill-cart' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} #form-left' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} #form-right' => 'fill: {{VALUE}}; color: {{VALUE}};',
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
					'{{WRAPPER}} .room-card' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} .cart-room' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} #dates-cart' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} #bill-cart' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} #form-left' => 'background-color: {{VALUE}};',
					'{{WRAPPER}} #form-right' => 'background-color: {{VALUE}};',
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
					'{{WRAPPER}} .room-card p, {{WRAPPER}} .room-card span' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} .cart-room p, {{WRAPPER}} .cart-room label' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} #bill-cart p, {{WRAPPER}} #bill-cart label' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} #dates-cart p, {{WRAPPER}} #dates-cart h4' => 'fill: {{VALUE}}; color: {{VALUE}};',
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
					'{{WRAPPER}} .room-card h3' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} .cart-room h4' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} .grand-total' => 'fill: {{VALUE}}; color: {{VALUE}};',
					'{{WRAPPER}} #finalamount' => 'fill: {{VALUE}}; color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'card_text_typography',
				'label' => __( 'Text Typography', 'cbint' ),
				'selector' => '{{WRAPPER}} .room-card p, {{WRAPPER}} .cart-room label #text, {{WRAPPER}} #bill-cart label #text, {{WRAPPER}} #dates-cart p',
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'card_price_typography',
				'label' => __( 'Pricing Typography', 'cbint' ),
				'selector' => '{{WRAPPER}} .room-card .price, {{WRAPPER}} .cart-room .price, {{WRAPPER}} #bill-cart .price',
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			[
				'name' => 'card_accent_typography',
				'label' => __( 'Accents Typography', 'cbint' ),
				'selector' => '{{WRAPPER}} .room-card h3, {{WRAPPER}} .cart-room h4, {{WRAPPER}} #dates-cart h4, {{WRAPPER}} .grand-total',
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
				'selector' => '{{WRAPPER}} input, {{WRAPPER}} select',
			]
		);

		$this->add_group_control(
			\Elementor\Group_Control_Border::get_type(),
			[
				'name' => 'input_border',
				'label' => __( 'Input Border', 'cbint' ),
				'selector' => '{{WRAPPER}} input, {{WRAPPER}} select',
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
					'{{WRAPPER}} input, {{WRAPPER}} select' => 'fill: {{VALUE}}; color: {{VALUE}};',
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
					'{{WRAPPER}} input, {{WRAPPER}} select' => 'background-color: {{VALUE}};',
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
				],
			]
		);

		$this->add_control(
			'input_border_hover',
			[
				'label' => __( 'Input Border Hover', 'cbint' ),
				'type' => \Elementor\Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} input:hover' => 'border-color: {{VALUE}};',
					'{{WRAPPER}} select hover:hover' => 'border-color: {{VALUE}};',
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
		$widget_config = cbint_get_booking_script_context_from_source( $source, $post_id );
		$widget_config['widget_id'] = $this->get_id();
		$widget_config['post_id']   = $post_id;
		$widget_config['active_source_id'] = (int) ( $source['post_id'] ?? 0 );
		$svg_path = CBINT_PLUGIN_PATH . 'images/brand-svg/Casacol_Icons_regular_Guests-14.svg';
		$svg      = file_get_contents( $svg_path );
		?>



		<section
			id="rooms-layout"
			class="cbint-booking-single"
			data-cbint-booking-single="yes"
			data-config="<?php echo esc_attr( wp_json_encode( $widget_config ) ); ?>">
			<div id="rooms-step-1" data-role="step-1">
				<div id="rooms-date" data-role="date-panel">
					<label><h3><?php echo esc_html__( 'Select your Dates', 'cbint' ); ?></h3>
						<input type="text" id="daterange" data-role="daterange" class="flatpickr flatpickr-input" placeholder="<?php echo esc_html__( 'Check-in — Check-out', 'cbint' ); ?>" data-id="range" readonly="readonly">
					</label>
				</div>
				<div id="rooms-main" data-role="rooms-main" class="visually-hidden">
					<div id="rooms-available" data-role="rooms-available" class="">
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
					<div id="rooms-guests" data-role="rooms-guests">
						<h3><?php echo esc_html__( 'Reservation Summary', 'cbint' ); ?></h3>
						<div id="dates-cart" data-role="dates-cart"></div>
						<div id="rooms-cart" data-role="rooms-cart"></div>
						<div id="bill-cart" data-role="bill-cart">

							<div class="bill-item subtotal">
							    <span>Subtotal</span>
							    <small><?php echo esc_html__( '$ USD', 'cbint' ); ?></small>
							    <span class="amount" id="bill-subtotal">0</span>
							</div>

							<div class="bill-fees-list" id="bill-fees"></div>

							<div class="bill-item total-fees">
							    <span>Total Fees</span>
							    <small><?php echo esc_html__( '$ USD', 'cbint' ); ?></small>
							    <span class="amount" id="bill-total-fees">0</span>
							</div>

							<div class="bill-item grand-total">
							    <span>Grand Total</span>
							    <small><?php echo esc_html__( '$ USD', 'cbint' ); ?></small>
							    <span class="amount" id="bill-grand-total">0</span>
							</div>




						</div>
						<button id="rooms-go-step-2" data-role="go-step-2" disabled="true" class="disabled"><?php echo esc_html__( 'Book Now', 'cbint' ); ?></button>
					</div>
				</div>
				<div id="room-modal" data-role="room-modal" style="display:none;">
					<div class="room-modal-content">
						<p class="room-modal-close"><?php echo esc_html__( 'Close&nbsp;&times;', 'cbint' ); ?></p>
						<div class="room-modal-body" data-role="room-modal-body"></div>
					</div>
				</div>
			</div>
			<div id="rooms-step-2" data-role="step-2">
				<form id="reservation-form" data-role="reservation-form">
					<div id="form-left" data-role="form-left">
						<div class="double" style="display: flex; justify-content: space-between;">
							<h3><?php echo esc_html__( 'Guest Information', 'cbint' ); ?></h3>
							<button id="rooms-back-step-1" data-role="back-step-1"><?php echo esc_html__( 'Back to Rooms', 'cbint' ); ?></button>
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
						<label class="single"><span>Gender</span>
							<select name="guestGender" required>
								<option value="M"><?php echo esc_html__( 'Male', 'cbint' ); ?></option>
								<option value="F"><?php echo esc_html__( 'Female', 'cbint' ); ?></option>
								<option value="O"><?php echo esc_html__( 'Other', 'cbint' ); ?></option>
							</select>
						</label>
						<label class="single"><span><?php echo esc_html__( 'Country', 'cbint' ); ?></span>
							<select name="guestCountry" id="guestCountry" data-role="guest-country" required></select>
						</label>

						<label class="single"><span><?php echo esc_html__( 'Zip', 'cbint' ); ?></span>
							<input type="text" name="guestZip" required>
						</label>
						<label class="single"><span><?php echo esc_html__( 'Phone', 'cbint' ); ?></span>
							<input type="tel" name="guestPhone" id="guestPhone" data-role="guest-phone" required>
						</label>
						<input type="hidden" name="paymentMethod" value="credit"> 
						<input type="hidden" name="sendEmailConfirmation" value="true"> 
					</div>

					<div id="form-right" data-role="form-right">
						<h3><?php echo esc_html__( 'Reservation Invoice', 'cbint' ); ?></h3>
						<div id="rooms-invoice" data-role="rooms-invoice"></div>
						<label class="labelTerms">
							<input type="checkbox" id="accept-terms" required>
							<span><?php echo esc_html__( 'I have read and accept the', 'cbint' ); ?>&nbsp;<a href="#terms-container" id="show-terms"><?php echo esc_html__( 'Terms & Conditions', 'cbint' ); ?></a>.</span>
						</label>

						<input type="hidden" name="startDate" value="">
						<input type="hidden" name="endDate" value="">
						<input type="hidden" name="propertyID" value="">
						<button type="submit"><?php echo esc_html__( 'Confirm Reservation', 'cbint' ); ?></button>
					</div>

				</form>
			</div>

		</section>

		<?php


	}
}

class Booking_Main_Widget extends Booking_Single_Widget {
}
