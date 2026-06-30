<?php

namespace Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Booking_Confirmation_Widget extends Widget_Base {

	public function get_name() {
		return 'booking_confirmation';
	}

	public function get_title() {
		return 'Booking Confirmation';
	}

	public function get_icon() {
		return 'eicon-check-circle-o';
	}

	public function get_categories() {
		return [ 'cloudbeds_integration' ];
	}

	public function get_keywords() {
		return [ 'booking', 'confirmation', 'cloudbeds', 'thank you' ];
	}

	protected function _register_controls() {
		$this->start_controls_section(
			'content_section',
			[
				'label' => __( 'Confirmation', 'cbint' ),
			]
		);

		$this->add_control(
			'widget_note',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Displays the current booking confirmation using the payment reference present in the URL.', 'cbint' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			]
		);

		$this->add_control(
			'display_mode',
			[
				'label'   => __( 'Display Mode', 'cbint' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'full',
				'options' => [
					'full'        => __( 'Full', 'cbint' ),
					'compact'     => __( 'Compact', 'cbint' ),
					'status_only' => __( 'Status Only', 'cbint' ),
				],
			]
		);

		$this->add_control(
			'show_status_hero',
			[
				'label'        => __( 'Show Status Hero', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_booking_summary',
			[
				'label'        => __( 'Show Booking Summary', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_guest_details',
			[
				'label'        => __( 'Show Guest Details', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [
					'show_booking_summary' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_stay_details',
			[
				'label'        => __( 'Show Stay Details', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [
					'show_booking_summary' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_rooms',
			[
				'label'        => __( 'Show Rooms', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [
					'show_booking_summary' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_payment_reference',
			[
				'label'        => __( 'Show Payment Reference', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_reservation_id',
			[
				'label'        => __( 'Show Reservation ID', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
				'condition'    => [
					'show_booking_summary' => 'yes',
				],
			]
		);

		$this->add_control(
			'show_next_steps',
			[
				'label'        => __( 'Show Next Steps', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_action_buttons',
			[
				'label'        => __( 'Show Action Buttons', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'empty_state_behavior',
			[
				'label'   => __( 'Empty State Behavior', 'cbint' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'show_placeholder',
				'options' => [
					'show_placeholder'   => __( 'Show Placeholder', 'cbint' ),
					'hide_widget'        => __( 'Hide Widget', 'cbint' ),
					'show_support_message' => __( 'Show Support Message', 'cbint' ),
				],
			]
		);

		$this->add_control(
			'support_cta_text',
			[
				'label'     => __( 'Support CTA Text', 'cbint' ),
				'type'      => Controls_Manager::TEXT,
				'default'   => '',
				'condition' => [
					'empty_state_behavior' => 'show_support_message',
				],
			]
		);

		$this->add_control(
			'support_cta_url',
			[
				'label'       => __( 'Support CTA URL', 'cbint' ),
				'type'        => Controls_Manager::URL,
				'placeholder' => 'https://example.com/support',
				'default'     => [
					'url' => '',
				],
				'condition'   => [
					'empty_state_behavior' => 'show_support_message',
				],
			]
		);

		$this->end_controls_section();

		$this->register_style_controls();
	}

	protected function register_style_controls() {
		$this->register_surface_style_controls();
		$this->register_typography_style_controls();
		$this->register_badge_style_controls();
		$this->register_action_style_controls();
	}

	protected function register_surface_style_controls() {
		$this->start_controls_section(
			'surface_style_section',
			[
				'label' => __( 'Panels', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'panel_spacing',
			[
				'label'      => __( 'Panel Spacing', 'cbint' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 48,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .cbint-confirmation__shell' => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .cbint-confirmation__grid'  => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'panel_padding',
			[
				'label'      => __( 'Panel Padding', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-confirmation__hero, {{WRAPPER}} .cbint-confirmation__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'panel_border_radius',
			[
				'label'      => __( 'Panel Border Radius', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-confirmation__hero, {{WRAPPER}} .cbint-confirmation__card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'accent_color',
			[
				'label'     => __( 'Accent Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-accent: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'accent_soft_color',
			[
				'label'     => __( 'Accent Soft Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-accent-soft: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'heading_color',
			[
				'label'     => __( 'Heading Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-heading: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'body_text_color',
			[
				'label'     => __( 'Body Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-text-muted: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'panel_border_color',
			[
				'label'     => __( 'Border Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-border: {{VALUE}}; --cbint-action-secondary-border: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'panel_divider_color',
			[
				'label'     => __( 'Divider Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-divider: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'panel_background_color',
			[
				'label'     => __( 'Panel Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-surface: {{VALUE}}; --cbint-action-secondary-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'hero_gradient_color',
			[
				'label'     => __( 'Hero Gradient End', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-surface-alt: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'hero_glow_color',
			[
				'label'     => __( 'Hero Glow', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-hero-glow: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'panel_border',
				'selector' => '{{WRAPPER}} .cbint-confirmation__hero, {{WRAPPER}} .cbint-confirmation__card',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'panel_shadow',
				'selector' => '{{WRAPPER}} .cbint-confirmation__hero, {{WRAPPER}} .cbint-confirmation__card',
			]
		);

		$this->end_controls_section();
	}

	protected function register_typography_style_controls() {
		$this->start_controls_section(
			'typography_style_section',
			[
				'label' => __( 'Typography', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_control(
			'eyebrow_color',
			[
				'label'     => __( 'Eyebrow Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation__eyebrow' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'eyebrow_typography',
				'selector' => '{{WRAPPER}} .cbint-confirmation__eyebrow',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'title_typography',
				'selector' => '{{WRAPPER}} .cbint-confirmation__title',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'card_heading_typography',
				'selector' => '{{WRAPPER}} .cbint-confirmation__card h2',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'body_typography',
				'selector' => '{{WRAPPER}} .cbint-confirmation__message, {{WRAPPER}} .cbint-confirmation__note, {{WRAPPER}} .cbint-confirmation__value, {{WRAPPER}} .cbint-confirmation__steps li, {{WRAPPER}} .cbint-confirmation__support p',
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'label_typography',
				'selector' => '{{WRAPPER}} .cbint-confirmation__label',
			]
		);

		$this->end_controls_section();
	}

	protected function register_badge_style_controls() {
		$this->start_controls_section(
			'badge_style_section',
			[
				'label' => __( 'Badges', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'badge_border_radius',
			[
				'label'      => __( 'Border Radius', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-confirmation__badge' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'badge_text_color',
			[
				'label'     => __( 'Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation__badge' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'badge_background_color',
			[
				'label'     => __( 'Background Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation__badge' => 'background: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'badge_typography',
				'selector' => '{{WRAPPER}} .cbint-confirmation__badge',
			]
		);

		$this->end_controls_section();
	}

	protected function register_action_style_controls() {
		$this->start_controls_section(
			'action_style_section',
			[
				'label' => __( 'Actions', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'action_padding',
			[
				'label'      => __( 'Button Padding', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-confirmation__action' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'action_border_radius',
			[
				'label'      => __( 'Button Border Radius', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-confirmation__action' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'action_typography',
				'selector' => '{{WRAPPER}} .cbint-confirmation__action',
			]
		);

		$this->add_control(
			'action_primary_text_color',
			[
				'label'     => __( 'Primary Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-action-primary-text: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'action_primary_background_color',
			[
				'label'     => __( 'Primary Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-action-primary-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'action_secondary_text_color',
			[
				'label'     => __( 'Secondary Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-action-secondary-text: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'action_secondary_background_color',
			[
				'label'     => __( 'Secondary Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-action-secondary-bg: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'action_secondary_border_color',
			[
				'label'     => __( 'Secondary Border Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-confirmation' => '--cbint-action-secondary-border: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'action_border',
				'selector' => '{{WRAPPER}} .cbint-confirmation__action',
			]
		);

		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name'     => 'action_shadow',
				'selector' => '{{WRAPPER}} .cbint-confirmation__action',
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		echo \cbint_render_booking_confirmation(
			\cbint_get_confirmation_render_args_from_elementor_settings( $settings )
		); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
