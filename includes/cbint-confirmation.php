<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once plugin_dir_path( __FILE__ ) . 'confirmation/cbint-confirmation-domain.php';
require_once plugin_dir_path( __FILE__ ) . 'confirmation/cbint-confirmation-presenter.php';
require_once plugin_dir_path( __FILE__ ) . 'confirmation/cbint-confirmation-shortcode.php';
require_once plugin_dir_path( __FILE__ ) . 'confirmation/cbint-confirmation-elementor.php';

function cbint_boot_confirmation_feature() {
	cbint_boot_confirmation_presenter();
	cbint_boot_confirmation_shortcode();
	cbint_boot_confirmation_elementor();
}

cbint_boot_confirmation_feature();
