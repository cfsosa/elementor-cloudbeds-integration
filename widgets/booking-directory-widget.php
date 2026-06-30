<?php

namespace Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Booking_Directory_Widget extends Widget_Base {

	public function get_name() {
		return 'booking_directory';
	}

	public function get_title() {
		return 'Booking Directory';
	}

	public function get_icon() {
		return 'eicon-post-list';
	}

	public function get_categories() {
		return [ 'cloudbeds_integration' ];
	}

	public function get_keywords() {
		return [ 'booking', 'directory', 'cloudbeds', 'availability', 'search' ];
	}

	public function get_script_depends() {
		return [ 'cbint-scripts' ];
	}

	protected function _register_controls() {
		$source_options = cbint_get_booking_widget_source_options();

		$this->start_controls_section(
			'content_section',
			[
				'label' => __( 'Booking Directory', 'cbint' ),
			]
		);

		$this->add_control(
			'widget_note',
			[
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html__( 'Searches availability across multiple booking posts using the shared booking registry and multi-source availability service.', 'cbint' ),
				'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
			]
		);

		$this->add_control(
			'source_mode',
			[
				'label'   => __( 'Source Mode', 'cbint' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'all',
				'options' => [
					'all'    => __( 'All Sources', 'cbint' ),
					'manual' => __( 'Manual Selection', 'cbint' ),
				],
			]
		);

		$this->add_control(
			'selected_source_ids',
			[
				'label'       => __( 'Selected Booking Posts', 'cbint' ),
				'type'        => Controls_Manager::SELECT2,
				'multiple'    => true,
				'options'     => $source_options,
				'label_block' => true,
				'condition'   => [
					'source_mode' => 'manual',
				],
			]
		);

		if ( empty( $source_options ) ) {
			$this->add_control(
				'no_sources_notice',
				[
					'type'            => Controls_Manager::RAW_HTML,
					'raw'             => esc_html__( 'No published booking posts are currently available for this widget.', 'cbint' ),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-warning',
				]
			);
		}

		$this->add_control(
			'result_mode',
			[
				'label'   => __( 'Result Mode', 'cbint' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'grouped',
				'options' => [
					'grouped' => __( 'Grouped by Source', 'cbint' ),
					'flat'    => __( 'Flat Listing', 'cbint' ),
				],
			]
		);

		$this->add_control(
			'empty_state_text',
			[
				'label'       => __( 'Empty State Text', 'cbint' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'No available units were found for the selected dates.', 'cbint' ),
				'placeholder' => __( 'No available units were found for the selected dates.', 'cbint' ),
			]
		);

		$this->add_control(
			'show_source_title',
			[
				'label'        => __( 'Show Source Title', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_property_name',
			[
				'label'        => __( 'Show Property Name', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_property_id',
			[
				'label'        => __( 'Show Property ID', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => '',
			]
		);

		$this->add_control(
			'show_date_summary',
			[
				'label'        => __( 'Show Date Summary', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->add_control(
			'show_rate_summary',
			[
				'label'        => __( 'Show Rate Summary', 'cbint' ),
				'type'         => Controls_Manager::SWITCHER,
				'label_on'     => __( 'Show', 'cbint' ),
				'label_off'    => __( 'Hide', 'cbint' ),
				'return_value' => 'yes',
				'default'      => 'yes',
			]
		);

		$this->end_controls_section();

		$this->register_style_controls();
	}

	protected function register_style_controls() {
		$this->register_search_style_controls();
		$this->register_group_header_style_controls();
		$this->register_card_style_controls();
		$this->register_pricing_style_controls();
		$this->register_metadata_style_controls();
		$this->register_button_style_controls();
		$this->register_empty_state_style_controls();
	}

	protected function register_search_style_controls() {
		$this->start_controls_section(
			'search_style_section',
			[
				'label' => __( 'Search Form', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'search_form_gap',
			[
				'label'      => __( 'Form Gap', 'cbint' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 48,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__search' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'search_form_padding',
			[
				'label'      => __( 'Form Padding', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__search' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'search_form_background',
			[
				'label'     => __( 'Form Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__search' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'search_form_border',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__search',
			]
		);

		$this->add_responsive_control(
			'search_form_radius',
			[
				'label'      => __( 'Form Border Radius', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__search' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'search_label_typography',
				'label'    => __( 'Field Label Typography', 'cbint' ),
				'selector' => '{{WRAPPER}} .cbint-booking-directory__field span',
			]
		);

		$this->add_control(
			'search_label_color',
			[
				'label'     => __( 'Field Label Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__field span' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'search_input_typography',
				'label'    => __( 'Input Typography', 'cbint' ),
				'selector' => '{{WRAPPER}} .cbint-booking-directory__field input',
			]
		);

		$this->add_control(
			'search_input_text_color',
			[
				'label'     => __( 'Input Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__field input' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'search_input_background',
			[
				'label'     => __( 'Input Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__field input' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'search_input_border',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__field input',
			]
		);

		$this->add_responsive_control(
			'search_input_radius',
			[
				'label'      => __( 'Input Border Radius', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__field input' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function register_group_header_style_controls() {
		$this->start_controls_section(
			'group_header_style_section',
			[
				'label' => __( 'Group Headers', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'group_spacing',
			[
				'label'      => __( 'Group Spacing', 'cbint' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 64,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__results--grouped' => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .cbint-booking-directory__group'            => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'group_title_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__group-title',
			]
		);

		$this->add_control(
			'group_title_color',
			[
				'label'     => __( 'Title Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__group-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'group_subtitle_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__group-subtitle',
			]
		);

		$this->add_control(
			'group_subtitle_color',
			[
				'label'     => __( 'Subtitle Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__group-subtitle' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function register_card_style_controls() {
		$this->start_controls_section(
			'card_style_section',
			[
				'label' => __( 'Result Cards', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'result_grid_gap',
			[
				'label'      => __( 'Result Gap', 'cbint' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 48,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__results'     => 'gap: {{SIZE}}{{UNIT}};',
					'{{WRAPPER}} .cbint-booking-directory__group-rooms' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'card_padding',
			[
				'label'      => __( 'Card Padding', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'card_border',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__card',
			]
		);

		$this->add_responsive_control(
			'card_radius',
			[
				'label'      => __( 'Card Border Radius', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'card_visual_tabs' );

		$this->start_controls_tab(
			'card_visual_normal_tab',
			[
				'label' => __( 'Normal', 'cbint' ),
			]
		);

		$this->add_control(
			'card_background',
			[
				'label'     => __( 'Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__card' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_text_color',
			[
				'label'     => __( 'Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__card' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'card_visual_hover_tab',
			[
				'label' => __( 'Hover', 'cbint' ),
			]
		);

		$this->add_control(
			'card_hover_background',
			[
				'label'     => __( 'Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__card:hover' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_hover_text_color',
			[
				'label'     => __( 'Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__card:hover' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'card_hover_border_color',
			[
				'label'     => __( 'Border Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__card:hover' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'room_title_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__room-title',
			]
		);

		$this->add_control(
			'room_title_color',
			[
				'label'     => __( 'Room Title Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__room-title' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function register_pricing_style_controls() {
		$this->start_controls_section(
			'pricing_style_section',
			[
				'label' => __( 'Pricing Rows', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'pricing_row_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__meta-item--price, {{WRAPPER}} .cbint-booking-directory__meta-item--rates',
			]
		);

		$this->add_control(
			'pricing_row_color',
			[
				'label'     => __( 'Pricing Row Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__meta-item--price, {{WRAPPER}} .cbint-booking-directory__meta-item--rates' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'price_value_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__price-value',
			]
		);

		$this->add_control(
			'price_value_color',
			[
				'label'     => __( 'Price Value Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__price-value' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function register_metadata_style_controls() {
		$this->start_controls_section(
			'metadata_style_section',
			[
				'label' => __( 'Metadata', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'metadata_gap',
			[
				'label'      => __( 'Metadata Gap', 'cbint' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => [ 'px' ],
				'range'      => [
					'px' => [
						'min' => 0,
						'max' => 24,
					],
				],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__meta' => 'gap: {{SIZE}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'metadata_label_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__meta-label',
			]
		);

		$this->add_control(
			'metadata_label_color',
			[
				'label'     => __( 'Label Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__meta-label' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'metadata_value_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__meta-value',
			]
		);

		$this->add_control(
			'metadata_value_color',
			[
				'label'     => __( 'Value Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__meta-value' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function register_button_style_controls() {
		$this->start_controls_section(
			'button_style_section',
			[
				'label' => __( 'Buttons', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'button_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__submit, {{WRAPPER}} .cbint-booking-directory__handoff',
			]
		);

		$this->add_responsive_control(
			'button_padding',
			[
				'label'      => __( 'Button Padding', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__submit, {{WRAPPER}} .cbint-booking-directory__handoff' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'button_border',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__submit, {{WRAPPER}} .cbint-booking-directory__handoff',
			]
		);

		$this->add_responsive_control(
			'button_radius',
			[
				'label'      => __( 'Button Border Radius', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__submit, {{WRAPPER}} .cbint-booking-directory__handoff' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->start_controls_tabs( 'button_visual_tabs' );

		$this->start_controls_tab(
			'button_visual_normal_tab',
			[
				'label' => __( 'Normal', 'cbint' ),
			]
		);

		$this->add_control(
			'button_text_color',
			[
				'label'     => __( 'Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__submit, {{WRAPPER}} .cbint-booking-directory__handoff' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_background_color',
			[
				'label'     => __( 'Background Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__submit, {{WRAPPER}} .cbint-booking-directory__handoff' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();

		$this->start_controls_tab(
			'button_visual_hover_tab',
			[
				'label' => __( 'Hover', 'cbint' ),
			]
		);

		$this->add_control(
			'button_hover_text_color',
			[
				'label'     => __( 'Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__submit:hover, {{WRAPPER}} .cbint-booking-directory__submit:focus, {{WRAPPER}} .cbint-booking-directory__handoff:hover, {{WRAPPER}} .cbint-booking-directory__handoff:focus' => 'color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_background_color',
			[
				'label'     => __( 'Background Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__submit:hover, {{WRAPPER}} .cbint-booking-directory__submit:focus, {{WRAPPER}} .cbint-booking-directory__handoff:hover, {{WRAPPER}} .cbint-booking-directory__handoff:focus' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_control(
			'button_hover_border_color',
			[
				'label'     => __( 'Border Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__submit:hover, {{WRAPPER}} .cbint-booking-directory__submit:focus, {{WRAPPER}} .cbint-booking-directory__handoff:hover, {{WRAPPER}} .cbint-booking-directory__handoff:focus' => 'border-color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->end_controls_section();
	}

	protected function register_empty_state_style_controls() {
		$this->start_controls_section(
			'empty_state_style_section',
			[
				'label' => __( 'Empty State', 'cbint' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			]
		);

		$this->add_responsive_control(
			'empty_state_padding',
			[
				'label'      => __( 'State Padding', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__intro, {{WRAPPER}} .cbint-booking-directory__empty, {{WRAPPER}} .cbint-booking-directory__notice, {{WRAPPER}} .cbint-booking-directory__loading' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_control(
			'empty_state_background',
			[
				'label'     => __( 'State Background', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__intro, {{WRAPPER}} .cbint-booking-directory__empty, {{WRAPPER}} .cbint-booking-directory__notice, {{WRAPPER}} .cbint-booking-directory__loading' => 'background-color: {{VALUE}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Border::get_type(),
			[
				'name'     => 'empty_state_border',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__intro, {{WRAPPER}} .cbint-booking-directory__empty, {{WRAPPER}} .cbint-booking-directory__notice, {{WRAPPER}} .cbint-booking-directory__loading',
			]
		);

		$this->add_responsive_control(
			'empty_state_radius',
			[
				'label'      => __( 'State Border Radius', 'cbint' ),
				'type'       => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%' ],
				'selectors'  => [
					'{{WRAPPER}} .cbint-booking-directory__intro, {{WRAPPER}} .cbint-booking-directory__empty, {{WRAPPER}} .cbint-booking-directory__notice, {{WRAPPER}} .cbint-booking-directory__loading' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_group_control(
			Group_Control_Typography::get_type(),
			[
				'name'     => 'empty_state_typography',
				'selector' => '{{WRAPPER}} .cbint-booking-directory__intro, {{WRAPPER}} .cbint-booking-directory__empty, {{WRAPPER}} .cbint-booking-directory__notice, {{WRAPPER}} .cbint-booking-directory__loading',
			]
		);

		$this->add_control(
			'empty_state_text_color',
			[
				'label'     => __( 'State Text Color', 'cbint' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => [
					'{{WRAPPER}} .cbint-booking-directory__intro, {{WRAPPER}} .cbint-booking-directory__empty, {{WRAPPER}} .cbint-booking-directory__notice, {{WRAPPER}} .cbint-booking-directory__loading' => 'color: {{VALUE}};',
				],
			]
		);

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		echo cbint_render_booking_directory_widget( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			cbint_get_booking_directory_render_args_from_elementor_settings( $settings, $this->get_id() )
		);
	}
}
