<?php 

use Carbon_Fields\Container;
use Carbon_Fields\Field;
use Elementor\Icons_Manager;

// Load Carbon Fields
add_action( 'after_setup_theme', function() {
	\Carbon_Fields\Carbon_Fields::boot();
});

// Register Custom Post Type
add_action( 'init', function() {
	register_post_type( 'booking', [
		'labels' => [
			'name' => __( 'Bookings' ),
			'singular_name' => __( 'Booking' ),
		],
		'public' => true,
		'has_archive' => true,
		'menu_icon' => 'dashicons-cloud',
		'supports' => [ 'title', 'thumbnail' ],
		'show_in_rest' => true,
		'rewrite' => [ 'slug' => 'booking', 'with_front' => false ],
	]);
});

function cbint_get_booking_editor_post_id() {
	if ( isset( $_GET['post'] ) ) {
		return (int) wp_unslash( $_GET['post'] );
	}

	if ( isset( $_POST['post_ID'] ) ) {
		return (int) wp_unslash( $_POST['post_ID'] );
	}

	return 0;
}

function cbint_get_booking_connection_selector_options() {
	$options = [
		'' => __( 'No connection selected', 'elementor-cloudbeds-integration' ),
	];

	$connections = get_posts(
		[
			'post_type'      => CBINT_Connection_Repository::POST_TYPE,
			'post_status'    => [ 'publish', 'private', 'draft' ],
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		]
	);

	foreach ( $connections as $connection_post ) {
		if ( ! $connection_post instanceof WP_Post ) {
			continue;
		}

		$connection = cbint_get_connection_service()->get_connection( $connection_post->ID, 'raw' );
		$label      = sanitize_text_field( (string) $connection_post->post_title );

		if ( ! empty( $connection['property_name'] ) ) {
			$label .= ' (' . sanitize_text_field( (string) $connection['property_name'] ) . ')';
		}

		$options[ (string) $connection_post->ID ] = $label;
	}

	return $options;
}

function cbint_get_booking_connection_status_label( $status ) {
	$options = cbint_get_connection_service()->get_status_options();
	$status  = sanitize_key( (string) $status );

	return isset( $options[ $status ] ) ? $options[ $status ] : $status;
}

function cbint_get_booking_connection_summary_html() {
	$post_id = cbint_get_booking_editor_post_id();

	if ( $post_id <= 0 || ! function_exists( 'cbint_get_booking_source' ) ) {
		return '<p style="margin:0;">' . esc_html__( 'Save the booking to view connection details and shortcuts.', 'elementor-cloudbeds-integration' ) . '</p>';
	}

	$source = cbint_get_booking_source( $post_id );

	if ( empty( $source['connection_id'] ) ) {
		$message = ! empty( $source['has_legacy_credentials'] )
			? __( 'This booking still has preserved legacy Cloudbeds data, but new configuration should use a reusable Cloudbeds connection.', 'elementor-cloudbeds-integration' )
			: __( 'No Cloudbeds connection is assigned yet. New configuration should use a reusable connection.', 'elementor-cloudbeds-integration' );

		return '<p style="margin:0 0 8px;">' . esc_html( $message ) . '</p>';
	}

	if ( empty( $source['connection_is_valid'] ) ) {
		return '<p style="margin:0 0 8px;color:#b32d2e;">' . esc_html__( 'The selected Cloudbeds connection is invalid or no longer available.', 'elementor-cloudbeds-integration' ) . '</p>';
	}

	$rows = [
		__( 'Connection', 'elementor-cloudbeds-integration' ) => (string) ( $source['connection_name'] ?? '' ),
		__( 'Status', 'elementor-cloudbeds-integration' )     => cbint_get_booking_connection_status_label( $source['connection_status'] ?? '' ),
		__( 'Property Name', 'elementor-cloudbeds-integration' ) => (string) ( $source['property_name'] ?? '' ),
		__( 'Property ID', 'elementor-cloudbeds-integration' )   => (string) ( $source['property_id'] ?? '' ),
		__( 'Auth Strategy', 'elementor-cloudbeds-integration' ) => (string) ( $source['connection_auth_strategy'] ?? '' ),
	];

	$html = '<table style="border-collapse:collapse;width:100%;">';

	foreach ( $rows as $label => $value ) {
		$html .= sprintf(
			'<tr><th style="text-align:left;padding:4px 8px 4px 0;vertical-align:top;">%1$s</th><td style="padding:4px 0;">%2$s</td></tr>',
			esc_html( $label ),
			esc_html( $value )
		);
	}

	$html .= '</table>';

	return $html;
}

function cbint_get_booking_migration_summary_html() {
	$post_id = cbint_get_booking_editor_post_id();

	if ( $post_id <= 0 ) {
		return '<p style="margin:0;">' . esc_html__( 'Save the booking to view migration status.', 'elementor-cloudbeds-integration' ) . '</p>';
	}

	$status_key     = (string) CBINT_Cloudbeds_Config::get_default( 'booking_migration_status_meta_key', '' );
	$version_key    = (string) CBINT_Cloudbeds_Config::get_default( 'booking_migration_version_meta_key', '' );
	$date_key       = (string) CBINT_Cloudbeds_Config::get_default( 'booking_migration_date_meta_key', '' );
	$connection_key = (string) CBINT_Cloudbeds_Config::get_default( 'booking_migration_connection_meta_key', '' );
	$error_key      = (string) CBINT_Cloudbeds_Config::get_default( 'booking_migration_error_meta_key', '' );

	$status         = $status_key !== '' ? sanitize_text_field( (string) get_post_meta( $post_id, $status_key, true ) ) : '';
	$version        = $version_key !== '' ? sanitize_text_field( (string) get_post_meta( $post_id, $version_key, true ) ) : '';
	$date           = $date_key !== '' ? sanitize_text_field( (string) get_post_meta( $post_id, $date_key, true ) ) : '';
	$connection_id  = $connection_key !== '' ? (int) get_post_meta( $post_id, $connection_key, true ) : 0;
	$error_message  = $error_key !== '' ? sanitize_text_field( (string) get_post_meta( $post_id, $error_key, true ) ) : '';

	if ( '' === $status && 0 === $connection_id ) {
		return '<p style="margin:0;">' . esc_html__( 'No booking migration record has been stored for this booking yet.', 'elementor-cloudbeds-integration' ) . '</p>';
	}

	$rows = [
		__( 'Migration Status', 'elementor-cloudbeds-integration' ) => $status !== '' ? $status : __( 'Not recorded', 'elementor-cloudbeds-integration' ),
		__( 'Migration Version', 'elementor-cloudbeds-integration' ) => $version !== '' ? $version : '—',
		__( 'Migration Date', 'elementor-cloudbeds-integration' ) => $date !== '' ? $date : '—',
		__( 'Recorded Connection ID', 'elementor-cloudbeds-integration' ) => $connection_id > 0 ? (string) $connection_id : '—',
	];

	$html = '<table style="border-collapse:collapse;width:100%;">';

	foreach ( $rows as $label => $value ) {
		$html .= sprintf(
			'<tr><th style="text-align:left;padding:4px 8px 4px 0;vertical-align:top;">%1$s</th><td style="padding:4px 0;">%2$s</td></tr>',
			esc_html( $label ),
			esc_html( $value )
		);
	}

	$html .= '</table>';

	if ( '' !== $error_message ) {
		$html .= '<p style="margin:8px 0 0;color:#b32d2e;">' . esc_html( $error_message ) . '</p>';
	}

	return $html;
}

function cbint_get_booking_connection_actions_html() {
	$post_id = cbint_get_booking_editor_post_id();

	if ( $post_id <= 0 || ! function_exists( 'cbint_get_booking_source' ) ) {
		return '<p style="margin:0;">' . esc_html__( 'Connection actions become available after the booking is saved.', 'elementor-cloudbeds-integration' ) . '</p>';
	}

	$source = cbint_get_booking_source( $post_id );

	if ( empty( $source['connection_id'] ) || empty( $source['connection_is_valid'] ) ) {
		$new_connection_url = admin_url( 'post-new.php?post_type=' . CBINT_Connection_Repository::POST_TYPE );

		return sprintf(
			'<p style="margin:0;"><a class="button button-secondary" href="%1$s">%2$s</a></p>',
			esc_url( $new_connection_url ),
			esc_html__( 'Create Cloudbeds Connection', 'elementor-cloudbeds-integration' )
		);
	}

	$connection_id = (int) $source['connection_id'];
	$links         = [];
	$edit_url      = ! empty( $source['connection_edit_url'] ) ? (string) $source['connection_edit_url'] : get_edit_post_link( $connection_id, 'raw' );
	$test_url      = CBINT_Connection_Admin::get_action_url( $connection_id, 'cbint_cloudbeds_test' );

	if ( '' !== (string) $edit_url ) {
		$links[] = sprintf(
			'<a class="button button-secondary" href="%1$s">%2$s</a>',
			esc_url( $edit_url ),
			esc_html__( 'Edit Connection', 'elementor-cloudbeds-integration' )
		);
	}

	if ( '' !== $test_url ) {
		$links[] = sprintf(
			'<a class="button button-secondary" href="%1$s">%2$s</a>',
			esc_url( $test_url ),
			esc_html__( 'Test Connection', 'elementor-cloudbeds-integration' )
		);
	}

	if ( in_array( (string) ( $source['connection_status'] ?? '' ), [ 'not_configured', 'pending', 'expired', 'revoked', 'error' ], true ) ) {
		$reconnect_url = CBINT_Connection_Admin::get_action_url( $connection_id, 'cbint_cloudbeds_reconnect' );

		if ( '' !== $reconnect_url ) {
			$links[] = sprintf(
				'<a class="button button-secondary" href="%1$s">%2$s</a>',
				esc_url( $reconnect_url ),
				esc_html__( 'Reconnect', 'elementor-cloudbeds-integration' )
			);
		}
	}

	return '<p style="display:flex;gap:8px;flex-wrap:wrap;margin:0;">' . implode( '', $links ) . '</p>';
}

function cbint_set_booking_admin_notice( $message, $type = 'warning' ) {
	update_user_meta(
		get_current_user_id(),
		'cbint_booking_admin_notice',
		[
			'type'    => sanitize_key( (string) $type ),
			'message' => sanitize_text_field( (string) $message ),
		]
	);
}

function cbint_render_booking_admin_notice() {
	$notice = get_user_meta( get_current_user_id(), 'cbint_booking_admin_notice', true );

	if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
		return;
	}

	delete_user_meta( get_current_user_id(), 'cbint_booking_admin_notice' );

	printf(
		'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
		esc_attr( sanitize_key( (string) ( $notice['type'] ?? 'warning' ) ) ),
		esc_html( (string) $notice['message'] )
	);
}

add_action( 'admin_notices', 'cbint_render_booking_admin_notice' );

// Register Carbon Fields
add_action( 'carbon_fields_register_fields', function() {
	$connection_meta_key = (string) CBINT_Cloudbeds_Config::get_default( 'legacy_booking_connection_meta_key', 'cbint_cloudbeds_connection_id' );

	\Carbon_Fields\Container::make( 'post_meta', __( 'Booking Details' ) )
	->where( 'post_type', '=', 'booking' )
	->add_fields( [
		\Carbon_Fields\Field::make( 'html', 'cbint_connection_heading', '' )
		->set_html( '<h2 style="margin:0;">' . esc_html__( 'Cloudbeds Connection', 'elementor-cloudbeds-integration' ) . '</h2><p style="margin:8px 0 0;">' . esc_html__( 'Bookings should reference one reusable Cloudbeds connection. Legacy credential fields remain below only for backward compatibility during migration.', 'elementor-cloudbeds-integration' ) . '</p>' ),

		\Carbon_Fields\Field::make( 'select', $connection_meta_key, __( 'Cloudbeds Connection', 'elementor-cloudbeds-integration' ) )
		->add_options( 'cbint_get_booking_connection_selector_options' )
		->set_help_text( __( 'Select the reusable Cloudbeds connection for this booking. When selected, runtime authentication resolves through the connection first.', 'elementor-cloudbeds-integration' ) ),

		\Carbon_Fields\Field::make( 'html', 'cbint_connection_summary', '' )
		->set_html( cbint_get_booking_connection_summary_html() ),

		\Carbon_Fields\Field::make( 'html', 'cbint_connection_actions', '' )
		->set_html( cbint_get_booking_connection_actions_html() ),

		\Carbon_Fields\Field::make( 'separator', 'cbint_migration_status_separator', __( 'Migration Status', 'elementor-cloudbeds-integration' ) ),

		\Carbon_Fields\Field::make( 'html', 'cbint_migration_summary', '' )
		->set_html( cbint_get_booking_migration_summary_html() ),

		\Carbon_Fields\Field::make( 'radio', 'cbint_redirect_type', 'Redirect Type' )
		->set_options( [
			'page' => 'Existing Page',
			'url'  => 'Custom URL',
		] )
		->set_default_value( 'page' ),

		\Carbon_Fields\Field::make( 'select', 'cbint_redirect_page', 'Redirect Page' )
		->add_options( function() {
			$pages = get_pages();
			$options = [];
			foreach ( $pages as $page ) {
				$options[ $page->ID ] = $page->post_title;
			}
			return $options;
		} )
		->set_conditional_logic( [
			[
				'field' => 'cbint_redirect_type',
				'value' => 'page',
				'compare' => '=',
			]
		] ),

		\Carbon_Fields\Field::make( 'text', 'cbint_redirect_url', 'Custom Redirect URL' )
		->set_attribute( 'placeholder', 'https://example.com/thank-you/' )
		->set_conditional_logic( [
			[
				'field' => 'cbint_redirect_type',
				'value' => 'url',
				'compare' => '=',
			]
		] ),

		\Carbon_Fields\Field::make( 'separator', 'cbint_directory_separator', __( 'Booking Directory Settings', 'elementor-cloudbeds-integration' ) ),

		\Carbon_Fields\Field::make( 'checkbox', 'cbint_directory_enabled', __( 'Searchable In Booking Directory', 'elementor-cloudbeds-integration' ) )
		->set_option_value( 'yes' )
		->set_default_value( true )
		->set_help_text( __( 'Disable this source to keep it out of Booking Directory search results while preserving the standalone booking flow.', 'elementor-cloudbeds-integration' ) ),

		\Carbon_Fields\Field::make( 'text', 'cbint_directory_label', __( 'Directory Display Label Override', 'elementor-cloudbeds-integration' ) )
		->set_help_text( __( 'Optional label shown in Booking Directory instead of the booking post title.', 'elementor-cloudbeds-integration' ) ),

		\Carbon_Fields\Field::make( 'text', 'cbint_directory_group_label', __( 'Directory Group Label', 'elementor-cloudbeds-integration' ) )
		->set_help_text( __( 'Optional editorial grouping label for future grouped directory experiences.', 'elementor-cloudbeds-integration' ) ),

		\Carbon_Fields\Field::make( 'text', 'cbint_directory_sort_order', __( 'Directory Sort Order', 'elementor-cloudbeds-integration' ) )
		->set_attribute( 'type', 'number' )
		->set_default_value( 0 )
		->set_help_text( __( 'Lower numbers appear first in Booking Directory source discovery.', 'elementor-cloudbeds-integration' ) ),
	]);
});

function cb_codes_handler( $post_id, $post, $update ) {
	_deprecated_function( __FUNCTION__, '1.10.0', 'Connection-based admin lifecycle and explicit migration tooling' );

	unset( $post_id, $post, $update );

	return;
}

add_action( 'save_post_booking', 'cbint_validate_booking_connection_assignment', 100, 3 );

function cbint_validate_booking_connection_assignment( $post_id, $post, $update ) {
	$post_id = (int) $post_id;

	if ( ! $post instanceof WP_Post || 'booking' !== $post->post_type ) {
		return;
	}

	if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
		return;
	}

	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$meta_key      = (string) CBINT_Cloudbeds_Config::get_default( 'legacy_booking_connection_meta_key', 'cbint_cloudbeds_connection_id' );
	$connection_id = 0;

	if ( function_exists( 'carbon_get_post_meta' ) ) {
		$connection_id = (int) carbon_get_post_meta( $post_id, $meta_key );
	} else {
		$connection_id = (int) get_post_meta( $post_id, $meta_key, true );
	}

	if ( $connection_id <= 0 ) {
		return;
	}

	if ( ! cbint_get_connection_service()->is_connection( $connection_id ) ) {
		delete_post_meta( $post_id, $meta_key );

		if ( function_exists( 'carbon_set_post_meta' ) ) {
			carbon_set_post_meta( $post_id, $meta_key, '' );
		}

		cbint_set_booking_admin_notice(
			__( 'The selected Cloudbeds connection is no longer available. The booking was saved without a connection assignment.', 'elementor-cloudbeds-integration' ),
			'warning'
		);
	}
}

function cb_get_token( $post_id ) {
	_deprecated_function( __FUNCTION__, '1.10.0', 'cbint_get_post_auth_provider()->get_bearer_token()' );

	$provider = cbint_get_post_auth_provider(
		$post_id,
		[
			'strategy' => 'oauth',
		]
	);

	return $provider->get_bearer_token();
}

function api_access_token ($post_id) {
	_deprecated_function( __FUNCTION__, '1.10.0', 'cbint_get_post_auth_provider()->get_bearer_token()' );

	$provider = cbint_get_post_auth_provider(
		$post_id,
		[
			'strategy' => 'oauth',
		]
	);

	return $provider->get_bearer_token();
}

// Submenu under "Bookings"


add_action('admin_menu', function() {
	add_submenu_page(
		'edit.php?post_type=booking',
		__('Budget Tool', 'elementor-cloudbeds-integration'),
		__('Budget Tool', 'elementor-cloudbeds-integration'),
		'manage_options',
		'cbint_settings',
		'cbint_render_admin_page'
	);
});

function cbint_render_admin_page() {
	?>
	<div class="wrap">
		<h1><?php _e('Cloudbeds Integration Settings', 'elementor-cloudbeds-integration'); ?></h1>
		<form method="post" action="options.php">
			<?php
			settings_fields('cbint_settings_group');
			do_settings_sections('cbint_settings');
			submit_button(__('Check Availability', 'elementor-cloudbeds-integration'));;
			?>
		</form>
	</div>
	<?php
}

add_action('admin_init', function() {

	register_setting('cbint_settings_group', 'cbint_selected_booking');
	register_setting('cbint_settings_group', 'cbint_checkin');
	register_setting('cbint_settings_group', 'cbint_checkout');

	add_settings_section(
		'cbint_main_section',
		__('Booking Selection', 'elementor-cloudbeds-integration'),
		'__return_false',
		'cbint_settings'
	);

// Booking dropdown
	add_settings_field(
		'cbint_selected_booking',
		__('Select Booking', 'elementor-cloudbeds-integration'),
		function() {
			$selected = get_option('cbint_selected_booking');
			$bookings = cbint_get_booking_sources();

			echo '<select name="cbint_selected_booking" style="min-width:250px;">';
			echo '<option value="">' . esc_html__('— Select a Booking —', 'elementor-cloudbeds-integration') . '</option>';
			foreach ($bookings as $booking_source) {
				printf(
					'<option value="%d" %s>%s</option>',
					(int) $booking_source['post_id'],
					selected($selected, $booking_source['post_id'], false),
					esc_html($booking_source['post_title'])
				);
			}
			echo '</select>';
		},
		'cbint_settings',
		'cbint_main_section'
	);

// Check-in/out fields
	add_settings_field(
		'cbint_dates',
		__('Dates', 'elementor-cloudbeds-integration'),
		function() {
			$checkin  = get_option('cbint_checkin');
			$checkout = get_option('cbint_checkout');
			?>
			<div id="rooms-date" style="display:flex;gap:15px;align-items:center;">
				<label>
					<?php _e('Check-in:', 'elementor-cloudbeds-integration'); ?>
					<input type="text" name="cbint_checkin" id="checkin" value="<?php echo esc_attr($checkin); ?>" placeholder="Select check-in" />
				</label>
				<label>
					<?php _e('Check-out:', 'elementor-cloudbeds-integration'); ?>
					<input type="text" name="cbint_checkout" id="checkout" value="<?php echo esc_attr($checkout); ?>" placeholder="Select check-out" />
				</label>
			</div>
			<?php
		},
		'cbint_settings',
		'cbint_main_section'
	);
});



/**
*      transactions
* */

add_action('admin_menu', function() {
	add_submenu_page(
		'edit.php?post_type=booking',
		'Transactions',
		'Transactions',
		'manage_options',
		'booking-transactions',
		'transactions_page_render'
	);
});

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class Transactions_Table extends WP_List_Table {

	public function get_columns() {
		return [
			'id'                     => 'Record',
			'payment_provider'       => 'Provider',
			'payment_environment'    => 'Environment',
			'reference_id'           => 'Reference',
			'gateway_transaction_id' => 'Gateway Transaction',
			'internal_status'        => 'Payment Status',
			'gateway_status'         => 'Gateway Status',
			'reservation_status'     => 'Reservation Status',
			'reservation_id'         => 'Reservation ID',
			'timestamps'             => 'Timestamps',
			'actions'                => 'Actions',
		];
	}

	public function prepare_items() {
		$data = $this->get_db_data();

		$this->_column_headers = [ $this->get_columns(), [], [] ];
		$this->items = $data;
	}

	public function column_default( $item, $column_name ) {
		return $item[ $column_name ] ?? '';
	}

	public function column_payment_provider( $item ) {
		$provider = $item['payment_provider'] ?: 'legacy_gateway';
		$labels   = [
			'legacy_gateway' => 'Legacy Gateway',
			'bold'           => 'Bold',
		];

		return esc_html( $labels[ $provider ] ?? ucwords( str_replace( '_', ' ', $provider ) ) );
	}

	public function column_payment_environment( $item ) {
		$environment = $item['payment_environment'] ?: 'legacy';

		return esc_html( ucfirst( $environment ) );
	}

	public function column_reference_id( $item ) {
		$reference = $item['reference_id'] ?: '—';
		$invoice   = $item['invoice'] ?: '';
		$html      = '<strong>' . esc_html( $reference ) . '</strong>';

		if ( $invoice !== '' && $invoice !== $reference ) {
			$html .= '<div class="cbint-meta">Legacy invoice: ' . esc_html( $invoice ) . '</div>';
		}

		return $html;
	}

	public function column_gateway_transaction_id( $item ) {
		$gateway_transaction_id = $item['gateway_transaction_id'] ?: '—';

		return esc_html( $gateway_transaction_id );
	}

	public function column_internal_status( $item ) {
		return $this->render_status_badge( $item['internal_status'] ?: 'unknown', 'payment' );
	}

	public function column_gateway_status( $item ) {
		$status = $item['gateway_status'] ?: $item['status'] ?: '—';

		return esc_html( $status );
	}

	public function column_reservation_status( $item ) {
		return $this->render_status_badge( $item['reservation_status'] ?: 'pending', 'reservation' );
	}

	public function column_reservation_id( $item ) {
		$reservation_id = $item['reservation_id'] ?: '';

		if ( $reservation_id === '' && ! empty( $item['cloudbeds'] ) && ! in_array( strtolower( (string) $item['cloudbeds'] ), [ 'not reserved', 'not_reserved', 'pending' ], true ) ) {
			$reservation_id = $item['cloudbeds'];
		}

		return esc_html( $reservation_id ?: '—' );
	}

	public function column_timestamps( $item ) {
		$rows = [];

		if ( ! empty( $item['created_at'] ) ) {
			$rows[] = '<div><strong>Created:</strong> ' . esc_html( $item['created_at'] ) . '</div>';
		}

		if ( ! empty( $item['last_status_check_at'] ) ) {
			$rows[] = '<div><strong>Last sync:</strong> ' . esc_html( $item['last_status_check_at'] ) . '</div>';
		}

		if ( ! empty( $item['reservation_last_attempt_at'] ) ) {
			$rows[] = '<div><strong>Reservation attempt:</strong> ' . esc_html( $item['reservation_last_attempt_at'] ) . '</div>';
		}

		if ( empty( $rows ) ) {
			return '—';
		}

		return implode( '', $rows );
	}

	private function get_db_data() {
		global $wpdb;
		$table = $wpdb->prefix . 'booking_transactions';
		return $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC", ARRAY_A);
	}

	public function column_actions( $item ) {
		$transaction_id = (int) $item['id'];

		return '<button type="button" class="button button-secondary trx-info-btn" data-transaction-id="' . esc_attr( $transaction_id ) . '">View details</button>';
	}

	private function render_status_badge( $value, $type ) {
		$value = sanitize_key( (string) $value );

		return sprintf(
			'<span class="cbint-status-badge cbint-status-%1$s cbint-status-type-%2$s">%3$s</span>',
			esc_attr( $value ?: 'unknown' ),
			esc_attr( $type ),
			esc_html( $value ?: 'unknown' )
		);
	}

}

function transactions_page_render() {
	$table = new Transactions_Table();
	$table->prepare_items();

	echo '<div class="wrap"><h1>Transactions</h1>';
	$table->display();
	echo '</div>';
	echo '<div id="trx-modal" class="cbint-modal" style="display:none;">';
	echo '<div class="cbint-modal__dialog">';
	echo '<div class="cbint-modal__header"><h2 id="trx-modal-title">Transaction details</h2><button type="button" class="button-link" id="trx-close">Close</button></div>';
	echo '<div id="trx-status-message" class="cbint-status-message" style="display:none;"></div>';
	echo '<div id="trx-loading" class="cbint-loading" style="display:none;">Loading transaction details...</div>';
	echo '<div id="trx-content">';
	echo '<div id="trx-summary" class="cbint-summary-grid"></div>';
	echo '<div class="cbint-detail-section"><h3>Recent events</h3><div id="trx-events"></div></div>';
	echo '<div class="cbint-detail-section"><h3>Booking payload</h3><pre id="trx-booking"></pre></div>';
	echo '<div class="cbint-detail-section"><h3>Raw payload</h3><pre id="trx-payload"></pre></div>';
	echo '<div class="cbint-detail-section"><h3>Reservation response</h3><pre id="trx-reservation-response"></pre></div>';
	echo '</div>';
	echo '<div class="cbint-modal__footer"><div id="trx-footer-actions" class="cbint-footer-actions"></div></div>';
	echo '</div>';
	echo '</div>';
	echo '<style>
		.cbint-meta { color:#50575e; font-size:12px; margin-top:4px; }
		.cbint-status-badge { display:inline-block; padding:4px 8px; border-radius:999px; font-size:12px; font-weight:600; text-transform:capitalize; }
		.cbint-status-approved, .cbint-status-confirmed { background:#d9f2e3; color:#0f5132; }
		.cbint-status-checkout_pending, .cbint-status-pending, .cbint-status-processing, .cbint-status-created { background:#fff3cd; color:#664d03; }
		.cbint-status-declined, .cbint-status-failed, .cbint-status-expired, .cbint-status-reversed, .cbint-status-not_required { background:#f8d7da; color:#842029; }
		.cbint-status-unknown { background:#e2e3e5; color:#41464b; }
		.cbint-modal { position:fixed; inset:0; background:rgba(17,24,39,.65); z-index:9999; padding:40px 20px; overflow:auto; }
		.cbint-modal__dialog { max-width:960px; margin:0 auto; background:#fff; border-radius:12px; padding:24px; box-shadow:0 20px 50px rgba(0,0,0,.2); }
		.cbint-modal__header, .cbint-modal__footer { display:flex; align-items:center; justify-content:space-between; gap:12px; }
		.cbint-modal__header { margin-bottom:16px; }
		.cbint-modal__footer { margin-top:20px; }
		.cbint-footer-actions { display:flex; gap:8px; flex-wrap:wrap; }
		.cbint-summary-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); gap:12px; margin-bottom:20px; }
		.cbint-summary-card { background:#f6f7f7; border:1px solid #dcdcde; border-radius:10px; padding:12px; }
		.cbint-summary-card__label { color:#50575e; font-size:12px; margin-bottom:6px; text-transform:uppercase; letter-spacing:.04em; }
		.cbint-summary-card__value { font-size:14px; word-break:break-word; }
		.cbint-summary-card__value small { display:block; color:#50575e; margin-top:4px; }
		.cbint-detail-section { margin-top:18px; }
		.cbint-detail-section h3 { margin-bottom:8px; }
		.cbint-detail-section pre { background:#f6f7f7; border:1px solid #dcdcde; border-radius:10px; padding:12px; max-height:220px; overflow:auto; font-size:12px; }
		.cbint-event-list { display:grid; gap:10px; }
		.cbint-event-item { border:1px solid #dcdcde; border-radius:10px; padding:12px; background:#fff; }
		.cbint-event-item__meta { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:6px; color:#50575e; font-size:12px; }
		.cbint-event-item__outcome { margin-bottom:8px; font-size:13px; }
		.cbint-event-item__payload { background:#f6f7f7; border-radius:8px; padding:10px; margin:0; max-height:160px; overflow:auto; font-size:12px; }
		.cbint-status-message { margin-bottom:12px; padding:10px 12px; border-radius:8px; }
		.cbint-status-message.is-success { background:#d1e7dd; color:#0f5132; }
		.cbint-status-message.is-error { background:#f8d7da; color:#842029; }
		.cbint-loading { color:#50575e; margin-bottom:12px; }
	</style>';
}

function cbint_admin_format_json( $value ) {
	if ( is_string( $value ) ) {
		$decoded = json_decode( $value, true );

		if ( json_last_error() === JSON_ERROR_NONE ) {
			$value = $decoded;
		} else {
			return $value;
		}
	}

	if ( is_array( $value ) || is_object( $value ) ) {
		return wp_json_encode( $value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
	}

	if ( $value === null || $value === '' ) {
		return '';
	}

	return (string) $value;
}

function cbint_admin_decode_json_value( $value ) {
	if ( is_string( $value ) ) {
		$decoded = json_decode( $value, true );

		if ( json_last_error() === JSON_ERROR_NONE ) {
			return $decoded;
		}
	}

	if ( is_array( $value ) || is_object( $value ) ) {
		return $value;
	}

	return null;
}

function cbint_admin_get_event_payload_data( array $event ) {
	$payload = cbint_admin_decode_json_value( $event['payload'] ?? '' );

	return is_array( $payload ) ? $payload : [];
}

function cbint_admin_get_completion_trace_from_payload( array $payload ) {
	if ( ! empty( $payload['completion_trace'] ) && is_array( $payload['completion_trace'] ) ) {
		return $payload['completion_trace'];
	}

	return [];
}

function cbint_admin_get_source_label( $source ) {
	$labels = [
		'return'          => 'Return URL',
		'webhook'         => 'Webhook',
		'webhook_pending' => 'Webhook pending',
		'cron'            => 'Scheduled retry',
		'admin'           => 'Admin manual sync',
		'transaction'     => 'Transaction setup',
		'server'          => 'Server',
		'system'          => 'System',
	];

	$source = sanitize_key( (string) $source );

	return $labels[ $source ] ?? ucwords( str_replace( '_', ' ', $source ) );
}

function cbint_admin_get_source_with_role_label( $source, $role = '' ) {
	$label = cbint_admin_get_source_label( $source );
	$role  = sanitize_key( (string) $role );

	if ( $role === '' || $role === 'unspecified' ) {
		return $label;
	}

	return sprintf(
		'%s (%s)',
		$label,
		ucwords( str_replace( '_', ' ', $role ) )
	);
}

function cbint_admin_is_sync_event( array $event ) {
	$event_source = sanitize_key( (string) ( $event['event_source'] ?? '' ) );
	$event_type   = sanitize_key( (string) ( $event['event_type'] ?? '' ) );

	if ( in_array( $event_source, [ 'return', 'webhook', 'webhook_pending', 'cron', 'admin' ], true ) ) {
		return true;
	}

	return (bool) preg_match( '/(sync|retry|return|transaction_not_ready)/', $event_type );
}

function cbint_admin_is_reservation_event( array $event ) {
	$event_type = sanitize_key( (string) ( $event['event_type'] ?? '' ) );

	return strpos( $event_type, 'reservation_' ) === 0;
}

function cbint_admin_get_latest_sync_event( array $events ) {
	foreach ( $events as $event ) {
		if ( cbint_admin_is_sync_event( $event ) ) {
			return $event;
		}
	}

	return null;
}

function cbint_admin_get_latest_reservation_event( array $events ) {
	foreach ( $events as $event ) {
		if ( cbint_admin_is_reservation_event( $event ) ) {
			return $event;
		}
	}

	return null;
}

function cbint_admin_get_event_message( array $payload ) {
	foreach ( [ 'message', 'error' ] as $key ) {
		if ( ! empty( $payload[ $key ] ) && is_string( $payload[ $key ] ) ) {
			return $payload[ $key ];
		}
	}

	if ( ! empty( $payload['payload'] ) && is_array( $payload['payload'] ) ) {
		foreach ( [ 'message', 'error' ] as $key ) {
			if ( ! empty( $payload['payload'][ $key ] ) && is_string( $payload['payload'][ $key ] ) ) {
				return $payload['payload'][ $key ];
			}
		}
	}

	return '';
}

function cbint_admin_get_latest_sync_outcome_text( array $transaction, $event ) {
	$provider = $transaction['payment_provider'] ?? 'legacy_gateway';

	if ( ! $event ) {
		if ( $provider !== 'bold' ) {
			return 'Legacy record';
		}

		$internal_status = $transaction['internal_status'] ?? 'unknown';
		$gateway_status  = $transaction['gateway_status'] ?? ( $transaction['status'] ?? '—' );

		return sprintf( 'No sync events yet. Payment: %s, gateway: %s', $internal_status, $gateway_status );
	}

	$payload           = cbint_admin_get_event_payload_data( $event );
	$completion_trace  = cbint_admin_get_completion_trace_from_payload( $payload );
	$source_label      = cbint_admin_get_source_with_role_label( $event['event_source'] ?? '', $completion_trace['current_source_role'] ?? '' );
	$internal_status   = $event['internal_status'] ?: ( $transaction['internal_status'] ?? 'unknown' );
	$gateway_status    = $event['gateway_status'] ?: ( $transaction['gateway_status'] ?? ( $transaction['status'] ?? '—' ) );
	$message           = cbint_admin_get_event_message( $payload );
	$created_at        = $event['created_at'] ?? '';
	$time_suffix       = $created_at ? ' at ' . $created_at : '';
	$event_type        = sanitize_key( (string) ( $event['event_type'] ?? '' ) );

	if ( $event_type === 'transaction_not_ready' ) {
		return $source_label . ' reported transaction not ready' . $time_suffix;
	}

	if ( strpos( $event_type, 'error' ) !== false || $message !== '' ) {
		return $source_label . ' sync issue' . ( $message !== '' ? ': ' . $message : '' ) . $time_suffix;
	}

	return sprintf(
		'%s set payment to %s (gateway: %s)%s',
		$source_label,
		$internal_status,
		$gateway_status,
		$time_suffix
	);
}

function cbint_admin_get_reservation_outcome_text( array $transaction, $latest_reservation_event = null ) {
	$reservation_status = $transaction['reservation_status'] ?: 'pending';
	$reservation_id     = $transaction['reservation_id'] ?: '';

	if ( $reservation_id === '' && ! empty( $transaction['cloudbeds'] ) && ! in_array( strtolower( (string) $transaction['cloudbeds'] ), [ 'not reserved', 'not_reserved', 'pending' ], true ) ) {
		$reservation_id = $transaction['cloudbeds'];
	}

	if ( ! empty( $transaction['reservation_last_error'] ) ) {
		return 'Failed: ' . $transaction['reservation_last_error'];
	}

	if ( $reservation_status === 'confirmed' && $reservation_id !== '' ) {
		return 'Confirmed: ' . $reservation_id;
	}

	if ( $reservation_status === 'processing' ) {
		return 'Attempted, awaiting confirmation';
	}

	if ( $reservation_status === 'not_required' ) {
		return 'Not required';
	}

	if ( (int) ( $transaction['reservation_attempt_count'] ?? 0 ) > 0 && $latest_reservation_event ) {
		return sprintf(
			'Attempted via %s at %s',
			cbint_admin_get_source_label( $latest_reservation_event['event_source'] ?? 'system' ),
			$latest_reservation_event['created_at'] ?? 'unknown time'
		);
	}

	return 'Not attempted';
}

function cbint_admin_get_transaction_operational_snapshot( array $transaction, array $events ) {
	$latest_sync_event        = cbint_admin_get_latest_sync_event( $events );
	$latest_reservation_event = cbint_admin_get_latest_reservation_event( $events );
	$sync_payload             = $latest_sync_event ? cbint_admin_get_event_payload_data( $latest_sync_event ) : [];
	$completion_trace         = cbint_admin_get_completion_trace_from_payload( $sync_payload );
	$last_completion_source   = $latest_sync_event
		? cbint_admin_get_source_with_role_label( $latest_sync_event['event_source'] ?? '', $completion_trace['current_source_role'] ?? '' )
		: '—';

	return [
		'last_completion_source' => $last_completion_source,
		'latest_sync_outcome'    => cbint_admin_get_latest_sync_outcome_text( $transaction, $latest_sync_event ),
		'reservation_attempted'  => ( (int) ( $transaction['reservation_attempt_count'] ?? 0 ) > 0 || ! empty( $latest_reservation_event ) ) ? 'Yes' : 'No',
		'reservation_outcome'    => cbint_admin_get_reservation_outcome_text( $transaction, $latest_reservation_event ),
	];
}

function cbint_get_transaction_events_for_admin( $transaction_id, $limit = 8 ) {
	global $wpdb;

	$transaction_id = (int) $transaction_id;
	$limit          = max( 1, (int) $limit );
	$table          = $wpdb->prefix . 'booking_payment_events';

	return $wpdb->get_results(
		$wpdb->prepare(
			"SELECT * FROM $table WHERE transaction_id = %d ORDER BY id DESC LIMIT %d",
			$transaction_id,
			$limit
		),
		ARRAY_A
	);
}

function cbint_get_transaction_detail_payload( $transaction_id ) {
	global $wpdb;

	$transaction_id = (int) $transaction_id;

	if ( $transaction_id <= 0 ) {
		return null;
	}

	$table       = $wpdb->prefix . 'booking_transactions';
	$transaction = $wpdb->get_row(
		$wpdb->prepare(
			"SELECT * FROM $table WHERE id = %d LIMIT 1",
			$transaction_id
		),
		ARRAY_A
	);

	if ( ! $transaction ) {
		return null;
	}

	$provider        = $transaction['payment_provider'] ?: 'legacy_gateway';
	$reservation_id  = $transaction['reservation_id'] ?: '';
	$legacy_cloudbed = $transaction['cloudbeds'] ?? '';
	$events          = cbint_get_transaction_events_for_admin( $transaction_id, 12 );
	$operations      = cbint_admin_get_transaction_operational_snapshot( $transaction, $events );

	if ( $reservation_id === '' && $legacy_cloudbed !== '' && ! in_array( strtolower( (string) $legacy_cloudbed ), [ 'not reserved', 'not_reserved', 'pending' ], true ) ) {
		$reservation_id = $legacy_cloudbed;
	}

	$summary = [
		[ 'label' => 'Record ID', 'value' => $transaction['id'] ],
		[ 'label' => 'Provider', 'value' => $provider ],
		[ 'label' => 'Environment', 'value' => $transaction['payment_environment'] ?: 'legacy' ],
		[ 'label' => 'Reference ID', 'value' => $transaction['reference_id'] ?: '—' ],
		[ 'label' => 'Legacy Invoice', 'value' => $transaction['invoice'] ?: '—' ],
		[ 'label' => 'Gateway Transaction ID', 'value' => $transaction['gateway_transaction_id'] ?: '—' ],
		[ 'label' => 'Internal Payment Status', 'value' => $transaction['internal_status'] ?: 'unknown' ],
		[ 'label' => 'Gateway Status', 'value' => $transaction['gateway_status'] ?: ( $transaction['status'] ?: '—' ) ],
		[ 'label' => 'Last Completion Source', 'value' => $operations['last_completion_source'] ],
		[ 'label' => 'Latest Bold Sync Outcome', 'value' => $operations['latest_sync_outcome'] ],
		[ 'label' => 'Reservation Status', 'value' => $transaction['reservation_status'] ?: 'pending' ],
		[ 'label' => 'Reservation Attempted', 'value' => $operations['reservation_attempted'] ],
		[ 'label' => 'Latest Reservation Outcome', 'value' => $operations['reservation_outcome'] ],
		[ 'label' => 'Reservation ID', 'value' => $reservation_id ?: '—' ],
		[ 'label' => 'Check-in', 'value' => $transaction['checkin'] ?: '—' ],
		[ 'label' => 'Check-out', 'value' => $transaction['checkout'] ?: '—' ],
		[ 'label' => 'Total', 'value' => $transaction['total'] ?: '0.00' ],
		[ 'label' => 'Created At', 'value' => $transaction['created_at'] ?: '—' ],
		[ 'label' => 'Last Status Check', 'value' => $transaction['last_status_check_at'] ?: '—' ],
		[ 'label' => 'Last Retry', 'value' => $transaction['last_retry_at'] ?: '—' ],
		[ 'label' => 'Retry Count', 'value' => isset( $transaction['retry_count'] ) ? (string) $transaction['retry_count'] : '0' ],
		[ 'label' => 'Reservation Attempts', 'value' => isset( $transaction['reservation_attempt_count'] ) ? (string) $transaction['reservation_attempt_count'] : '0' ],
		[ 'label' => 'Last Reservation Attempt', 'value' => $transaction['reservation_last_attempt_at'] ?: '—' ],
		[ 'label' => 'Last Reservation Error', 'value' => $transaction['reservation_last_error'] ?: '—' ],
	];

	$events = array_map(
		function( $event ) use ( $transaction ) {
			$payload          = cbint_admin_get_event_payload_data( $event );
			$completion_trace = cbint_admin_get_completion_trace_from_payload( $payload );

			return [
				'event_source'       => $event['event_source'],
				'source_label'       => cbint_admin_get_source_with_role_label( $event['event_source'], $completion_trace['current_source_role'] ?? '' ),
				'event_type'         => $event['event_type'],
				'internal_status'    => $event['internal_status'],
				'gateway_status'     => $event['gateway_status'],
				'reservation_status' => $event['reservation_status'],
				'created_at'         => $event['created_at'],
				'outcome'            => cbint_admin_is_sync_event( $event ) ? cbint_admin_get_latest_sync_outcome_text( $transaction, $event ) : '',
				'payload'            => cbint_admin_format_json( $event['payload'] ?? '' ),
			];
		},
		$events
	);

	return [
		'transaction_id'        => $transaction_id,
		'provider'              => $provider,
		'operations'            => $operations,
		'summary'               => $summary,
		'booking'               => cbint_admin_format_json( $transaction['booking'] ?? '' ),
		'payload'               => cbint_admin_format_json( $transaction['raw_payload'] ?: ( $transaction['payload'] ?? '' ) ),
		'reservation_response'  => cbint_admin_format_json( $transaction['reservation_last_response'] ?? '' ),
		'events'                => $events,
		'actions'               => [
			'manual_sync' => [
				'available' => current_user_can( 'manage_options' ) && $provider === 'bold' && ( ! empty( $transaction['reference_id'] ) || ! empty( $transaction['invoice'] ) ),
				'label'     => 'Retry payment sync',
			],
		],
	];
}

function cbint_get_transaction_details() {
	check_ajax_referer( 'cbint_nonce', 'nonce' );

	$transaction_id = isset( $_GET['transaction_id'] ) ? (int) $_GET['transaction_id'] : 0;
	$payload        = cbint_get_transaction_detail_payload( $transaction_id );

	if ( ! $payload ) {
		wp_send_json_error( [
			'message' => 'Transaction not found.',
		], 404 );
	}

	wp_send_json_success( $payload );
}

add_action( 'wp_ajax_cbint_get_transaction_details', 'cbint_get_transaction_details' );

function cbint_admin_retry_payment_sync() {
	check_ajax_referer( 'cbint_nonce', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( [
			'message' => 'You are not allowed to sync transactions.',
		], 403 );
	}

	$transaction_id = isset( $_POST['transaction_id'] ) ? (int) $_POST['transaction_id'] : 0;
	$transaction    = function_exists( 'cbint_find_transaction_by_id' ) ? cbint_find_transaction_by_id( $transaction_id ) : null;

	if ( ! $transaction ) {
		wp_send_json_error( [
			'message' => 'Transaction not found.',
		], 404 );
	}

	if ( ( $transaction->payment_provider ?: 'legacy_gateway' ) !== 'bold' ) {
		wp_send_json_error( [
			'message' => 'Manual sync is only available for Bold transactions.',
		], 400 );
	}

	$reference_id = $transaction->reference_id ?: $transaction->invoice;

	if ( $reference_id === '' ) {
		wp_send_json_error( [
			'message' => 'This transaction does not have a reference ID to sync.',
		], 400 );
	}

	$environment      = sanitize_key( $transaction->payment_environment ?: cbint_get_active_payment_environment() );
	$completion_trace = cbint_get_payment_completion_trace( 'bold', $environment, 'admin' );
	$result           = cbint_finalize_bold_transaction_by_reference( $reference_id, [
		'environment'  => $environment,
		'transaction'  => $transaction,
		'event_source' => 'admin',
		'event_type'   => 'manual_sync',
		'touchpoint'   => 'admin.manual_sync.' . $completion_trace['current_source_role'],
		'log_meta'     => [
			'completion_trace' => $completion_trace,
			'lookup_reason'    => 'manual_admin_retry',
		],
	] );

	if ( $result['status'] === 'fetch_error' ) {
		cbint_log_payment_event( $result['payment_context'], [
			'transaction_id' => $transaction_id,
			'post_id'        => $transaction->post_id,
			'event_source'   => 'admin',
			'event_type'     => 'manual_sync_error',
			'payload'        => [
				'completion_trace' => $completion_trace,
				'message'          => $result['error']->get_error_message(),
				'data'             => $result['error']->get_error_data(),
			],
		] );

		wp_send_json_error( [
			'message' => 'Payment sync failed: ' . $result['error']->get_error_message(),
			'payload' => cbint_get_transaction_detail_payload( $transaction_id ),
		], 502 );
	}

	$payload = cbint_get_transaction_detail_payload( $transaction_id );

	wp_send_json_success( [
		'message' => 'Payment sync completed.',
		'payload' => $payload,
	] );
}

add_action( 'wp_ajax_cbint_admin_retry_payment_sync', 'cbint_admin_retry_payment_sync' );









