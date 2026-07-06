<?php

namespace Elementor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Booking_Directory_Widget extends Booking_Single_Widget {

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
		return parent::get_script_depends();
	}

	protected function _register_controls() {
		$this->register_directory_source_controls();
		parent::_register_controls();
	}

	protected function register_directory_source_controls() {
		$source_options = cbint_get_booking_widget_source_options();

		$this->start_controls_section(
			'directory_content_section',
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

		$this->end_controls_section();
	}

	protected function render() {
		$settings = $this->get_settings_for_display();

		echo cbint_render_booking_directory_widget( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			cbint_get_booking_directory_render_args_from_elementor_settings( $settings, $this->get_id() )
		);
	}
}
