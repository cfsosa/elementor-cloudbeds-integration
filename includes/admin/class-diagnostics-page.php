<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin diagnostics screen for Cloudbeds integration state.
 */
class CBINT_Diagnostics_Page {

	/**
	 * Page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'cbint-cloudbeds-diagnostics';

	/**
	 * Register the diagnostics page.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_menu', [ __CLASS__, 'register_menu' ] );
	}

	/**
	 * Register the submenu entry.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_submenu_page(
			'edit.php?post_type=booking',
			__( 'Cloudbeds Diagnostics', 'elementor-cloudbeds-integration' ),
			__( 'Cloudbeds Diagnostics', 'elementor-cloudbeds-integration' ),
			'manage_options',
			self::PAGE_SLUG,
			[ __CLASS__, 'render_page' ]
		);
	}

	/**
	 * Render diagnostics.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$environment = CBINT_Plugin_Version::get_environment_snapshot();
		$connections = get_posts(
			[
				'post_type'      => CBINT_Connection_Repository::POST_TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'orderby'        => 'title',
				'order'          => 'ASC',
			]
		);
		$status_counts = [];
		$connected_properties = [];
		$recent_failures = [];

		foreach ( $connections as $connection_id ) {
			$connection = cbint_get_connection_service()->get_connection( (int) $connection_id, 'admin' );
			$status     = sanitize_key( (string) ( $connection['connection_status'] ?? 'not_configured' ) );
			$status_counts[ $status ] = isset( $status_counts[ $status ] ) ? $status_counts[ $status ] + 1 : 1;

			if ( 'connected' === $status && ! empty( $connection['property_id'] ) ) {
				$connected_properties[ (string) $connection['property_id'] ] = true;
			}

			if ( ! empty( $connection['recent_errors'] ) && is_array( $connection['recent_errors'] ) ) {
				foreach ( $connection['recent_errors'] as $error ) {
					$recent_failures[] = [
						'source'       => $connection['name'],
						'connection_id'=> (int) $connection_id,
						'timestamp'    => sanitize_text_field( (string) ( $error['timestamp'] ?? '' ) ),
						'code'         => sanitize_key( (string) ( $error['code'] ?? '' ) ),
						'message'      => sanitize_text_field( (string) ( $error['message'] ?? '' ) ),
						'context'      => sanitize_text_field( (string) ( $error['context'] ?? '' ) ),
					];
				}
			}
		}

		usort(
			$recent_failures,
			static function ( $left, $right ) {
				return strcmp( (string) ( $right['timestamp'] ?? '' ), (string) ( $left['timestamp'] ?? '' ) );
			}
		);

		$logs = cbint_get_logger() instanceof CBINT_WordPress_Logger
			? cbint_get_logger()->get_recent_entries( 15, [ 'error', 'warning' ] )
			: [];
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Cloudbeds Diagnostics', 'elementor-cloudbeds-integration' ); ?></h1>

			<table class="widefat striped" style="max-width:960px;margin-top:16px;">
				<tbody>
					<tr><th><?php echo esc_html__( 'Plugin Version', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( (string) $environment['plugin_version'] ); ?></td></tr>
					<tr><th><?php echo esc_html__( 'WordPress Version', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( (string) $environment['wp_version'] ); ?></td></tr>
					<tr><th><?php echo esc_html__( 'PHP Version', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( (string) $environment['php_version'] ); ?></td></tr>
					<tr><th><?php echo esc_html__( 'Cloudbeds Base URL', 'elementor-cloudbeds-integration' ); ?></th><td><code><?php echo esc_html( CBINT_Cloudbeds_Config::get_api_base_url() ); ?></code></td></tr>
					<tr><th><?php echo esc_html__( 'Default Authentication Method', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( CBINT_Cloudbeds_Config::get_default_auth_strategy() ); ?></td></tr>
					<tr><th><?php echo esc_html__( 'Connected Property Count', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( (string) count( $connected_properties ) ); ?></td></tr>
					<tr><th><?php echo esc_html__( 'Debug Logging', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( CBINT_Cloudbeds_Config::is_debug_logging_enabled() ? __( 'Enabled', 'elementor-cloudbeds-integration' ) : __( 'Disabled', 'elementor-cloudbeds-integration' ) ); ?></td></tr>
				</tbody>
			</table>

			<h2 style="margin-top:24px;"><?php echo esc_html__( 'Connection Statuses', 'elementor-cloudbeds-integration' ); ?></h2>
			<table class="widefat striped" style="max-width:640px;">
				<thead><tr><th><?php echo esc_html__( 'Status', 'elementor-cloudbeds-integration' ); ?></th><th><?php echo esc_html__( 'Count', 'elementor-cloudbeds-integration' ); ?></th></tr></thead>
				<tbody>
					<?php if ( empty( $status_counts ) ) : ?>
						<tr><td colspan="2"><?php echo esc_html__( 'No Cloudbeds connections found.', 'elementor-cloudbeds-integration' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $status_counts as $status => $count ) : ?>
							<tr><td><?php echo esc_html( $status ); ?></td><td><?php echo esc_html( (string) $count ); ?></td></tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<h2 style="margin-top:24px;"><?php echo esc_html__( 'Recent Sanitized Failures', 'elementor-cloudbeds-integration' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'Timestamp', 'elementor-cloudbeds-integration' ); ?></th>
						<th><?php echo esc_html__( 'Source', 'elementor-cloudbeds-integration' ); ?></th>
						<th><?php echo esc_html__( 'Code', 'elementor-cloudbeds-integration' ); ?></th>
						<th><?php echo esc_html__( 'Context', 'elementor-cloudbeds-integration' ); ?></th>
						<th><?php echo esc_html__( 'Message', 'elementor-cloudbeds-integration' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $recent_failures ) ) : ?>
						<tr><td colspan="5"><?php echo esc_html__( 'No sanitized connection failures recorded.', 'elementor-cloudbeds-integration' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( array_slice( $recent_failures, 0, 15 ) as $failure ) : ?>
							<tr>
								<td><?php echo esc_html( $failure['timestamp'] ); ?></td>
								<td><?php echo esc_html( $failure['source'] . ' (#' . $failure['connection_id'] . ')' ); ?></td>
								<td><?php echo esc_html( $failure['code'] ); ?></td>
								<td><?php echo esc_html( $failure['context'] ); ?></td>
								<td><?php echo esc_html( $failure['message'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>

			<h2 style="margin-top:24px;"><?php echo esc_html__( 'Recent Logger Failures', 'elementor-cloudbeds-integration' ); ?></h2>
			<table class="widefat striped">
				<thead>
					<tr>
						<th><?php echo esc_html__( 'Timestamp', 'elementor-cloudbeds-integration' ); ?></th>
						<th><?php echo esc_html__( 'Level', 'elementor-cloudbeds-integration' ); ?></th>
						<th><?php echo esc_html__( 'Message', 'elementor-cloudbeds-integration' ); ?></th>
						<th><?php echo esc_html__( 'Context', 'elementor-cloudbeds-integration' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $logs ) ) : ?>
						<tr><td colspan="4"><?php echo esc_html__( 'No sanitized logger failures recorded.', 'elementor-cloudbeds-integration' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $logs as $log ) : ?>
							<tr>
								<td><?php echo esc_html( (string) ( $log['timestamp'] ?? '' ) ); ?></td>
								<td><?php echo esc_html( (string) ( $log['level'] ?? '' ) ); ?></td>
								<td><?php echo esc_html( (string) ( $log['message'] ?? '' ) ); ?></td>
								<td><code><?php echo esc_html( wp_json_encode( $log['context'] ?? [] ) ); ?></code></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php
	}
}
