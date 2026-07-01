<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin-only connection lifecycle actions and notices.
 */
class CBINT_Connection_Admin {

	/**
	 * User meta key for one-time admin notices.
	 *
	 * @var string
	 */
	const NOTICE_META_KEY = 'cbint_cloudbeds_admin_notice';

	/**
	 * Nonce action prefix for connection lifecycle operations.
	 *
	 * @var string
	 */
	const ACTION_NONCE = 'cbint_cloudbeds_connection_action';

	/**
	 * Register admin lifecycle hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_post_cbint_cloudbeds_connect', [ __CLASS__, 'handle_connect' ] );
		add_action( 'admin_post_cbint_cloudbeds_reconnect', [ __CLASS__, 'handle_reconnect' ] );
		add_action( 'admin_post_cbint_cloudbeds_test', [ __CLASS__, 'handle_test' ] );
		add_action( 'admin_post_cbint_cloudbeds_disconnect', [ __CLASS__, 'handle_disconnect' ] );
		add_action( 'admin_post_cbint_cloudbeds_sync', [ __CLASS__, 'handle_sync' ] );
		add_action(
			'admin_post_' . (string) CBINT_Cloudbeds_Config::get_default( 'redirect_action', 'cbint_cloudbeds_callback' ),
			[ __CLASS__, 'handle_callback' ]
		);
		add_action( 'admin_notices', [ __CLASS__, 'render_notices' ] );
	}

	/**
	 * Render connection action buttons.
	 *
	 * @param array<string, mixed> $connection Connection data.
	 * @return void
	 */
	public static function render_actions_meta_box( array $connection ) {
		if ( empty( $connection['id'] ) ) {
			echo '<p>' . esc_html__( 'Save this connection before starting the Cloudbeds lifecycle actions.', 'elementor-cloudbeds-integration' ) . '</p>';
			return;
		}

		echo '<div class="cbint-connection-actions">';
		self::render_action_form( 'cbint_cloudbeds_connect', $connection['id'], __( 'Connect with Cloudbeds', 'elementor-cloudbeds-integration' ), 'primary' );
		self::render_action_form( 'cbint_cloudbeds_test', $connection['id'], __( 'Test Connection', 'elementor-cloudbeds-integration' ) );
		self::render_action_form( 'cbint_cloudbeds_reconnect', $connection['id'], __( 'Reconnect', 'elementor-cloudbeds-integration' ) );
		self::render_action_form( 'cbint_cloudbeds_sync', $connection['id'], __( 'Synchronize Property Details', 'elementor-cloudbeds-integration' ) );
		self::render_action_form( 'cbint_cloudbeds_disconnect', $connection['id'], __( 'Disconnect', 'elementor-cloudbeds-integration' ), 'delete' );
		echo '</div>';
	}

	/**
	 * Render a status summary for the connection.
	 *
	 * @param array<string, mixed> $connection Connection data.
	 * @return void
	 */
	public static function render_status_meta_box( array $connection ) {
		$status_options = cbint_get_connection_service()->get_status_options();
		$status_key     = sanitize_key( (string) ( $connection['connection_status'] ?? 'not_configured' ) );
		$status_label   = $status_options[ $status_key ] ?? $status_key;

		echo '<p><strong>' . esc_html__( 'Status:', 'elementor-cloudbeds-integration' ) . '</strong> ' . esc_html( $status_label ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Authentication:', 'elementor-cloudbeds-integration' ) . '</strong> ' . esc_html( (string) ( $connection['auth_strategy'] ?? '' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Property ID:', 'elementor-cloudbeds-integration' ) . '</strong> ' . esc_html( (string) ( $connection['property_id'] ?? '' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Property Name:', 'elementor-cloudbeds-integration' ) . '</strong> ' . esc_html( (string) ( $connection['property_name'] ?? '' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Last Verified:', 'elementor-cloudbeds-integration' ) . '</strong> ' . esc_html( (string) ( $connection['last_verified_at'] ?? '' ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'Last Failure:', 'elementor-cloudbeds-integration' ) . '</strong> ' . esc_html( (string) ( $connection['last_failed_at'] ?? '' ) ) . '</p>';

		if ( ! empty( $connection['last_error_message'] ) ) {
			echo '<p><strong>' . esc_html__( 'Last Error:', 'elementor-cloudbeds-integration' ) . '</strong> ' . esc_html( (string) $connection['last_error_message'] ) . '</p>';
		}
	}

	/**
	 * Render the recent sanitized errors list.
	 *
	 * @param array<string, mixed> $connection Connection data.
	 * @return void
	 */
	public static function render_errors_meta_box( array $connection ) {
		$errors = isset( $connection['recent_errors'] ) && is_array( $connection['recent_errors'] ) ? $connection['recent_errors'] : [];

		if ( empty( $errors ) ) {
			echo '<p>' . esc_html__( 'No recent sanitized errors recorded.', 'elementor-cloudbeds-integration' ) . '</p>';
			return;
		}

		echo '<ul>';

		foreach ( $errors as $error ) {
			$timestamp = isset( $error['timestamp'] ) ? (string) $error['timestamp'] : '';
			$code      = isset( $error['code'] ) ? (string) $error['code'] : '';
			$message   = isset( $error['message'] ) ? (string) $error['message'] : '';
			$context   = isset( $error['context'] ) ? (string) $error['context'] : '';
			$parts     = array_filter( [ $timestamp, $code, $context ] );

			echo '<li><strong>' . esc_html( implode( ' | ', $parts ) ) . '</strong><br>' . esc_html( $message ) . '</li>';
		}

		echo '</ul>';
	}

	/**
	 * Start the new connection flow.
	 *
	 * @return void
	 */
	public static function handle_connect() {
		self::handle_authorization_redirect( 'cbint_cloudbeds_connect' );
	}

	/**
	 * Start the reconnect flow.
	 *
	 * @return void
	 */
	public static function handle_reconnect() {
		self::handle_authorization_redirect( 'cbint_cloudbeds_reconnect' );
	}

	/**
	 * Test the selected connection.
	 *
	 * @return void
	 */
	public static function handle_test() {
		self::handle_redirect_action(
			'cbint_cloudbeds_test',
			static function ( $connection_id ) {
				$result = cbint_get_connection_service()->test_connection( $connection_id, true );

				if ( is_wp_error( $result ) ) {
					self::set_notice( 'error', $result->get_error_message() );
				} else {
					self::set_notice( 'success', __( 'Cloudbeds connection tested successfully.', 'elementor-cloudbeds-integration' ) );
				}

				wp_safe_redirect( self::get_connection_edit_url( $connection_id ) );
				exit;
			}
		);
	}

	/**
	 * Disconnect the selected connection.
	 *
	 * @return void
	 */
	public static function handle_disconnect() {
		self::handle_redirect_action(
			'cbint_cloudbeds_disconnect',
			static function ( $connection_id ) {
				$result = cbint_get_connection_service()->disconnect_connection( $connection_id );

				if ( is_wp_error( $result ) ) {
					self::set_notice( 'error', $result->get_error_message() );
				} else {
					self::set_notice( 'success', __( 'Cloudbeds connection disconnected.', 'elementor-cloudbeds-integration' ) );
				}

				wp_safe_redirect( self::get_connection_edit_url( $connection_id ) );
				exit;
			}
		);
	}

	/**
	 * Synchronize the selected connection's property details.
	 *
	 * @return void
	 */
	public static function handle_sync() {
		self::handle_redirect_action(
			'cbint_cloudbeds_sync',
			static function ( $connection_id ) {
				$result = cbint_get_connection_service()->synchronize_property_details( $connection_id );

				if ( is_wp_error( $result ) ) {
					self::set_notice( 'error', $result->get_error_message() );
				} else {
					self::set_notice( 'success', __( 'Cloudbeds property details synchronized successfully.', 'elementor-cloudbeds-integration' ) );
				}

				wp_safe_redirect( self::get_connection_edit_url( $connection_id ) );
				exit;
			}
		);
	}

	/**
	 * Complete the Cloudbeds OAuth callback.
	 *
	 * @return void
	 */
	public static function handle_callback() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage Cloudbeds connections.', 'elementor-cloudbeds-integration' ) );
		}

		$error = isset( $_GET['error'] ) ? sanitize_text_field( wp_unslash( $_GET['error'] ) ) : '';
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';

		$state_payload = cbint_get_oauth_callback_handler()->validate_state( $state, get_current_user_id() );

		if ( is_wp_error( $state_payload ) ) {
			self::set_notice( 'error', $state_payload->get_error_message() );
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . CBINT_Connection_Repository::POST_TYPE ) );
			exit;
		}

		$connection_id = (int) $state_payload['connection_id'];

		if ( '' !== $error ) {
			$description = isset( $_GET['error_description'] ) ? sanitize_text_field( wp_unslash( $_GET['error_description'] ) ) : '';
			$message     = '' !== $description ? $description : __( 'Cloudbeds returned an authorization error.', 'elementor-cloudbeds-integration' );

			cbint_get_connection_service()->record_error( $connection_id, $error, $message, 'authorization_callback' );
			self::set_notice( 'error', $message );
			wp_safe_redirect( self::get_connection_edit_url( $connection_id ) );
			exit;
		}

		$authorization_code = '';

		if ( isset( $_GET['code'] ) ) {
			$authorization_code = sanitize_text_field( wp_unslash( $_GET['code'] ) );
		} elseif ( isset( $_GET['authorization_code'] ) ) {
			$authorization_code = sanitize_text_field( wp_unslash( $_GET['authorization_code'] ) );
		}

		$result = cbint_get_connection_service()->complete_authorization( $connection_id, $authorization_code );

		if ( is_wp_error( $result ) ) {
			self::set_notice( 'error', $result->get_error_message() );
		} else {
			self::set_notice( 'success', __( 'Cloudbeds connection completed successfully.', 'elementor-cloudbeds-integration' ) );
		}

		wp_safe_redirect( self::get_connection_edit_url( $connection_id ) );
		exit;
	}

	/**
	 * Render and clear the current user's pending admin notice.
	 *
	 * @return void
	 */
	public static function render_notices() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$notice = get_user_meta( get_current_user_id(), self::NOTICE_META_KEY, true );

		if ( ! is_array( $notice ) || empty( $notice['message'] ) ) {
			return;
		}

		delete_user_meta( get_current_user_id(), self::NOTICE_META_KEY );

		$type = isset( $notice['type'] ) ? sanitize_key( (string) $notice['type'] ) : 'info';
		$type = in_array( $type, [ 'success', 'warning', 'error', 'info' ], true ) ? $type : 'info';

		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $type ),
			esc_html( (string) $notice['message'] )
		);
	}

	/**
	 * Build a nonce-protected admin action URL for a connection lifecycle step.
	 *
	 * @param int    $connection_id Connection post ID.
	 * @param string $action Action slug.
	 * @return string
	 */
	public static function get_action_url( $connection_id, $action ) {
		$connection_id = (int) $connection_id;
		$action        = sanitize_key( (string) $action );

		if ( $connection_id <= 0 || '' === $action ) {
			return '';
		}

		return wp_nonce_url(
			add_query_arg(
				[
					'action'        => $action,
					'connection_id' => $connection_id,
				],
				admin_url( 'admin-post.php' )
			),
			self::ACTION_NONCE . '_' . $action
		);
	}

	/**
	 * Store an admin notice for the current user.
	 *
	 * @param string $type Notice type.
	 * @param string $message Notice text.
	 * @return void
	 */
	protected static function set_notice( $type, $message ) {
		update_user_meta(
			get_current_user_id(),
			self::NOTICE_META_KEY,
			[
				'type'    => sanitize_key( (string) $type ),
				'message' => sanitize_text_field( (string) $message ),
			]
		);
	}

	/**
	 * Validate an admin-post lifecycle action and run it.
	 *
	 * @param string   $action Action slug.
	 * @param callable $callback Action callback.
	 * @return void
	 */
	protected static function handle_redirect_action( $action, callable $callback ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to manage Cloudbeds connections.', 'elementor-cloudbeds-integration' ) );
		}

		check_admin_referer( self::ACTION_NONCE . '_' . $action );

		$connection_id = isset( $_REQUEST['connection_id'] ) ? (int) wp_unslash( $_REQUEST['connection_id'] ) : 0;

		if ( $connection_id <= 0 || ! cbint_get_connection_service()->is_connection( $connection_id ) ) {
			self::set_notice( 'error', __( 'A valid Cloudbeds connection is required for this action.', 'elementor-cloudbeds-integration' ) );
			wp_safe_redirect( admin_url( 'edit.php?post_type=' . CBINT_Connection_Repository::POST_TYPE ) );
			exit;
		}

		call_user_func( $callback, $connection_id );
	}

	/**
	 * Validate a connection action and redirect to Cloudbeds authorization.
	 *
	 * @param string $action Action slug.
	 * @return void
	 */
	protected static function handle_authorization_redirect( $action ) {
		self::handle_redirect_action(
			$action,
			static function ( $connection_id ) {
				$url = cbint_get_connection_service()->get_authorization_url( $connection_id );

				if ( is_wp_error( $url ) ) {
					self::set_notice( 'error', $url->get_error_message() );
					wp_safe_redirect( self::get_connection_edit_url( $connection_id ) );
					exit;
				}

				wp_safe_redirect( $url );
				exit;
			}
		);
	}

	/**
	 * Render a single action form.
	 *
	 * @param string $action Action slug.
	 * @param int    $connection_id Connection post ID.
	 * @param string $label Button label.
	 * @param string $button_class Button style class.
	 * @return void
	 */
	protected static function render_action_form( $action, $connection_id, $label, $button_class = 'secondary' ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-bottom:8px;">
			<input type="hidden" name="action" value="<?php echo esc_attr( $action ); ?>">
			<input type="hidden" name="connection_id" value="<?php echo esc_attr( (string) $connection_id ); ?>">
			<?php wp_nonce_field( self::ACTION_NONCE . '_' . $action ); ?>
			<?php submit_button( $label, $button_class, '', false ); ?>
		</form>
		<?php
	}

	/**
	 * Build the admin edit URL for a connection.
	 *
	 * @param int $connection_id Connection post ID.
	 * @return string
	 */
	protected static function get_connection_edit_url( $connection_id ) {
		$connection_id = (int) $connection_id;
		$url           = get_edit_post_link( $connection_id, 'raw' );

		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}

		return admin_url( 'edit.php?post_type=' . CBINT_Connection_Repository::POST_TYPE );
	}
}
