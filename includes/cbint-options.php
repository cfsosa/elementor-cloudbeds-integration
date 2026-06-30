<?php 

use Carbon_Fields\Container;
use Carbon_Fields\Field;

add_action( 'carbon_fields_register_fields', function() {
    Container::make( 'theme_options', __('Payment Config') )
        ->set_page_parent( 'edit.php?post_type=booking' ) // attach under booking menu
        ->add_fields([
            Field::make( 'select', 'payment_active_provider', 'Active Provider' )
                ->add_options( [
                    'bold' => 'Bold',
                ] )
                ->set_default_value( 'bold' )
                ->set_help_text( 'The payment subsystem now uses a provider-neutral configuration model. Bold is the active provider for v1.3.0.' ),
            Field::make( 'select', 'payment_active_environment', 'Active Environment' )
                ->add_options( [
                    'test'       => 'Test',
                    'production' => 'Production',
                ] )
                ->set_default_value( 'test' ),
            Field::make( 'html', 'payment_bold_heading', '' )
                ->set_html( '<h2 style="margin:0;">Bold Credentials</h2><p style="margin:8px 0 0;">Store both test and production keys here. Secrets remain server-side and are never localized into front-end scripts.</p>' ),
            Field::make( 'text', 'payment_bold_test_api_key', 'Bold Test API Key' ),
            Field::make( 'text', 'payment_bold_test_secret_key', 'Bold Test Secret Key' )
                ->set_attribute( 'type', 'password' ),
            Field::make( 'text', 'payment_bold_production_api_key', 'Bold Production API Key' ),
            Field::make( 'text', 'payment_bold_production_secret_key', 'Bold Production Secret Key' )
                ->set_attribute( 'type', 'password' )
        ]);
});







