<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Private admin-facing Cloudbeds connection entity.
 */
class CBINT_Connection_Post_Type {

	/**
	 * Meta box nonce action.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'cbint_save_cloudbeds_connection';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'init', [ __CLASS__, 'register_post_type' ] );
		add_action( 'add_meta_boxes', [ __CLASS__, 'register_meta_boxes' ] );
		add_action( 'save_post_' . CBINT_Connection_Repository::POST_TYPE, [ __CLASS__, 'save_meta_boxes' ], 10, 2 );
	}

	/**
	 * Register the connection post type.
	 *
	 * @return void
	 */
	public static function register_post_type() {
		register_post_type(
			CBINT_Connection_Repository::POST_TYPE,
			[
				'labels' => [
					'name'          => __( 'Cloudbeds Connections', 'elementor-cloudbeds-integration' ),
					'singular_name' => __( 'Cloudbeds Connection', 'elementor-cloudbeds-integration' ),
					'add_new_item'  => __( 'Add New Connection', 'elementor-cloudbeds-integration' ),
					'edit_item'     => __( 'Edit Cloudbeds Connection', 'elementor-cloudbeds-integration' ),
				],
				'public'              => false,
				'show_ui'             => true,
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'publicly_queryable'  => false,
				'map_meta_cap'        => false,
				'capabilities'        => [
					'edit_post'          => 'manage_options',
					'read_post'          => 'manage_options',
					'delete_post'        => 'manage_options',
					'edit_posts'         => 'manage_options',
					'edit_others_posts'  => 'manage_options',
					'publish_posts'      => 'manage_options',
					'read_private_posts' => 'manage_options',
					'delete_posts'       => 'manage_options',
					'delete_private_posts'=> 'manage_options',
					'delete_published_posts' => 'manage_options',
					'delete_others_posts'=> 'manage_options',
					'edit_private_posts' => 'manage_options',
					'edit_published_posts'=> 'manage_options',
					'create_posts'       => 'manage_options',
				],
				'supports'            => [ 'title' ],
				'menu_position'       => 21,
				'menu_icon'           => 'dashicons-cloud',
				'show_in_menu'        => 'edit.php?post_type=booking',
			]
		);
	}

	/**
	 * Register connection meta boxes.
	 *
	 * @return void
	 */
	public static function register_meta_boxes() {
		add_meta_box(
			'cbint-cloudbeds-connection-details',
			__( 'Connection Details', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_details_meta_box' ],
			CBINT_Connection_Repository::POST_TYPE,
			'normal',
			'high'
		);

		add_meta_box(
			'cbint-cloudbeds-connection-actions',
			__( 'Connection Actions', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_actions_meta_box' ],
			CBINT_Connection_Repository::POST_TYPE,
			'side',
			'high'
		);

		add_meta_box(
			'cbint-cloudbeds-connection-status',
			__( 'Connection Status', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_status_meta_box' ],
			CBINT_Connection_Repository::POST_TYPE,
			'side',
			'default'
		);

		add_meta_box(
			'cbint-cloudbeds-connection-errors',
			__( 'Recent Sanitized Errors', 'elementor-cloudbeds-integration' ),
			[ __CLASS__, 'render_errors_meta_box' ],
			CBINT_Connection_Repository::POST_TYPE,
			'side',
			'default'
		);
	}

	/**
	 * Render connection details meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_details_meta_box( $post ) {
		$service    = cbint_get_connection_service();
		$connection = $service->get_connection( $post->ID, 'admin' );
		?>
		<?php wp_nonce_field( self::NONCE_ACTION, 'cbint_cloudbeds_connection_nonce' ); ?>
		<table class="form-table" role="presentation">
			<tbody>
				<tr>
					<th scope="row"><label for="cbint_connection_property_id"><?php echo esc_html__( 'Cloudbeds Property ID', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><input type="text" class="regular-text" id="cbint_connection_property_id" name="cbint_connection[property_id]" value="<?php echo esc_attr( (string) $connection['property_id'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_property_name"><?php echo esc_html__( 'Cloudbeds Property Name', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><input type="text" class="regular-text" id="cbint_connection_property_name" name="cbint_connection[property_name]" value="<?php echo esc_attr( (string) $connection['property_name'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_auth_strategy"><?php echo esc_html__( 'Authentication Strategy', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td>
						<select id="cbint_connection_auth_strategy" name="cbint_connection[auth_strategy]">
							<?php foreach ( $service->get_auth_strategy_options() as $option_value => $option_label ) : ?>
								<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $connection['auth_strategy'], $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_partner_api_key"><?php echo esc_html__( 'Partner API Key', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td>
						<input type="password" class="regular-text" id="cbint_connection_partner_api_key" name="cbint_connection[partner_api_key]" value="" autocomplete="new-password">
						<?php self::render_masked_description( $connection['secrets']['partner_api_key_masked'] ?? '', __( 'Leave blank to keep the existing Partner API Key.', 'elementor-cloudbeds-integration' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_oauth_access_token"><?php echo esc_html__( 'OAuth Access Token', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td>
						<input type="password" class="regular-text" id="cbint_connection_oauth_access_token" name="cbint_connection[oauth_access_token]" value="" autocomplete="new-password">
						<?php self::render_masked_description( $connection['secrets']['oauth_access_token_masked'] ?? '', __( 'Leave blank to keep the existing access token.', 'elementor-cloudbeds-integration' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_oauth_refresh_token"><?php echo esc_html__( 'OAuth Refresh Token', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td>
						<input type="password" class="regular-text" id="cbint_connection_oauth_refresh_token" name="cbint_connection[oauth_refresh_token]" value="" autocomplete="new-password">
						<?php self::render_masked_description( $connection['secrets']['oauth_refresh_token_masked'] ?? '', __( 'Leave blank to keep the existing refresh token.', 'elementor-cloudbeds-integration' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_oauth_token_expires"><?php echo esc_html__( 'OAuth Token Expiration', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><input type="text" class="regular-text code" id="cbint_connection_oauth_token_expires" name="cbint_connection[oauth_token_expires]" value="<?php echo esc_attr( (string) $connection['oauth_token_expires'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_legacy_x_api_key"><?php echo esc_html__( 'Legacy X-API-KEY', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td>
						<input type="password" class="regular-text" id="cbint_connection_legacy_x_api_key" name="cbint_connection[legacy_x_api_key]" value="" autocomplete="new-password">
						<?php self::render_masked_description( $connection['secrets']['legacy_x_api_key_masked'] ?? '', __( 'Leave blank to keep the existing legacy API key.', 'elementor-cloudbeds-integration' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_status"><?php echo esc_html__( 'Connection Status', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td>
						<select id="cbint_connection_status" name="cbint_connection[connection_status]">
							<?php foreach ( $service->get_status_options() as $option_value => $option_label ) : ?>
								<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $connection['connection_status'], $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_last_verified_at"><?php echo esc_html__( 'Last Successful Verification', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><input type="text" class="regular-text code" id="cbint_connection_last_verified_at" name="cbint_connection[last_verified_at]" value="<?php echo esc_attr( (string) $connection['last_verified_at'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_last_failed_at"><?php echo esc_html__( 'Last Failed Verification', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><input type="text" class="regular-text code" id="cbint_connection_last_failed_at" name="cbint_connection[last_failed_at]" value="<?php echo esc_attr( (string) $connection['last_failed_at'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_last_error_code"><?php echo esc_html__( 'Last Error Code', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><input type="text" class="regular-text code" id="cbint_connection_last_error_code" name="cbint_connection[last_error_code]" value="<?php echo esc_attr( (string) $connection['last_error_code'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_last_error_message"><?php echo esc_html__( 'Last Sanitized Error', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><textarea class="large-text" rows="3" id="cbint_connection_last_error_message" name="cbint_connection[last_error_message]"><?php echo esc_textarea( (string) $connection['last_error_message'] ); ?></textarea></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_migration_status"><?php echo esc_html__( 'Migration Status', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><input type="text" class="regular-text" id="cbint_connection_migration_status" name="cbint_connection[migration_status]" value="<?php echo esc_attr( (string) $connection['migration_status'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="cbint_connection_migration_version"><?php echo esc_html__( 'Migration Version', 'elementor-cloudbeds-integration' ); ?></label></th>
					<td><input type="text" class="regular-text" id="cbint_connection_migration_version" name="cbint_connection[migration_version]" value="<?php echo esc_attr( (string) $connection['migration_version'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Connection Created', 'elementor-cloudbeds-integration' ); ?></th>
					<td><input type="text" class="regular-text code" readonly value="<?php echo esc_attr( (string) $connection['connection_created_at'] ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><?php echo esc_html__( 'Connection Updated', 'elementor-cloudbeds-integration' ); ?></th>
					<td><input type="text" class="regular-text code" readonly value="<?php echo esc_attr( (string) $connection['connection_updated_at'] ); ?>"></td>
				</tr>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Render the connection actions meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_actions_meta_box( $post ) {
		$connection = cbint_get_connection_service()->get_connection( $post->ID, 'admin' );
		CBINT_Connection_Admin::render_actions_meta_box( $connection );
	}

	/**
	 * Render the connection status meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_status_meta_box( $post ) {
		$connection = cbint_get_connection_service()->get_connection( $post->ID, 'admin' );
		CBINT_Connection_Admin::render_status_meta_box( $connection );
	}

	/**
	 * Render the recent sanitized errors meta box.
	 *
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function render_errors_meta_box( $post ) {
		$connection = cbint_get_connection_service()->get_connection( $post->ID, 'admin' );
		CBINT_Connection_Admin::render_errors_meta_box( $connection );
	}

	/**
	 * Save connection meta box data.
	 *
	 * @param int     $post_id Connection post ID.
	 * @param WP_Post $post Current post.
	 * @return void
	 */
	public static function save_meta_boxes( $post_id, $post ) {
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		if ( ! isset( $_POST['cbint_cloudbeds_connection_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cbint_cloudbeds_connection_nonce'] ) ), self::NONCE_ACTION ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( CBINT_Connection_Repository::POST_TYPE !== $post->post_type ) {
			return;
		}

		$data = isset( $_POST['cbint_connection'] ) && is_array( $_POST['cbint_connection'] ) ? wp_unslash( $_POST['cbint_connection'] ) : [];

		if ( empty( $data ) ) {
			return;
		}

		$data['name'] = get_the_title( $post_id );

		cbint_get_connection_service()->save_connection( $post_id, $data );
	}

	/**
	 * Render a masked secret description block.
	 *
	 * @param string $masked_value Masked value.
	 * @param string $description Description text.
	 * @return void
	 */
	protected static function render_masked_description( $masked_value, $description ) {
		echo '<p class="description">' . esc_html( $description ) . '</p>';

		if ( '' !== $masked_value ) {
			echo '<p class="description">' . esc_html( sprintf( __( 'Current value: %s', 'elementor-cloudbeds-integration' ), $masked_value ) ) . '</p>';
		}
	}
}
