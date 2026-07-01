<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI and handlers for reversible legacy migrations.
 */
class CBINT_Migration_Page {

	/**
	 * Page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'cbint-cloudbeds-migration';

	/**
	 * Notice/report user-meta key.
	 *
	 * @var string
	 */
	const REPORT_META_KEY = 'cbint_cloudbeds_migration_report';

	/**
	 * Action nonce.
	 *
	 * @var string
	 */
	const NONCE_ACTION = 'cbint_cloudbeds_migration_run';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_menu', [ __CLASS__, 'register_menu' ] );
		add_action( 'admin_post_cbint_cloudbeds_migration_run', [ __CLASS__, 'handle_run' ] );
	}

	/**
	 * Register the submenu.
	 *
	 * @return void
	 */
	public static function register_menu() {
		add_submenu_page(
			'edit.php?post_type=booking',
			__( 'Cloudbeds Migration', 'elementor-cloudbeds-integration' ),
			__( 'Cloudbeds Migration', 'elementor-cloudbeds-integration' ),
			'manage_options',
			self::PAGE_SLUG,
			[ __CLASS__, 'render_page' ]
		);
	}

	/**
	 * Execute a migration action.
	 *
	 * @return void
	 */
	public static function handle_run() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to run Cloudbeds migrations.', 'elementor-cloudbeds-integration' ) );
		}

		check_admin_referer( self::NONCE_ACTION );

		$mode = sanitize_key( (string) ( $_POST['migration_mode'] ?? '' ) );

		if ( ! in_array( $mode, [ 'dry_run', 'migrate', 'verify', 'retry', 'rollback' ], true ) ) {
			$mode = 'dry_run';
		}

		$report = cbint_get_legacy_migrator()->run( $mode );

		update_user_meta( get_current_user_id(), self::REPORT_META_KEY, $report );

		wp_safe_redirect( admin_url( 'edit.php?post_type=booking&page=' . self::PAGE_SLUG ) );
		exit;
	}

	/**
	 * Render the migration UI.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$report = get_user_meta( get_current_user_id(), self::REPORT_META_KEY, true );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Cloudbeds Legacy Migration', 'elementor-cloudbeds-integration' ); ?></h1>
			<p><?php echo esc_html__( 'This tool creates or reuses private Cloudbeds connection records, assigns them back to bookings, preserves legacy fields, and records reversible migration metadata.', 'elementor-cloudbeds-integration' ); ?></p>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:16px;">
				<?php wp_nonce_field( self::NONCE_ACTION ); ?>
				<input type="hidden" name="action" value="cbint_cloudbeds_migration_run">
				<p>
					<button type="submit" class="button" name="migration_mode" value="dry_run"><?php echo esc_html__( 'Dry Run', 'elementor-cloudbeds-integration' ); ?></button>
					<button type="submit" class="button button-primary" name="migration_mode" value="migrate"><?php echo esc_html__( 'Migrate', 'elementor-cloudbeds-integration' ); ?></button>
					<button type="submit" class="button" name="migration_mode" value="verify"><?php echo esc_html__( 'Verify', 'elementor-cloudbeds-integration' ); ?></button>
					<button type="submit" class="button" name="migration_mode" value="retry"><?php echo esc_html__( 'Retry', 'elementor-cloudbeds-integration' ); ?></button>
					<button type="submit" class="button" name="migration_mode" value="rollback"><?php echo esc_html__( 'Rollback', 'elementor-cloudbeds-integration' ); ?></button>
				</p>
			</form>

			<?php if ( is_array( $report ) ) : ?>
				<h2 style="margin-top:24px;"><?php echo esc_html__( 'Last Migration Report', 'elementor-cloudbeds-integration' ); ?></h2>
				<table class="widefat striped" style="max-width:960px;">
					<tbody>
						<tr><th><?php echo esc_html__( 'Mode', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( (string) ( $report['mode'] ?? '' ) ); ?></td></tr>
						<tr><th><?php echo esc_html__( 'Dry Run', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( ! empty( $report['dry_run'] ) ? __( 'Yes', 'elementor-cloudbeds-integration' ) : __( 'No', 'elementor-cloudbeds-integration' ) ); ?></td></tr>
						<tr><th><?php echo esc_html__( 'Executed At', 'elementor-cloudbeds-integration' ); ?></th><td><?php echo esc_html( (string) ( $report['created_at'] ?? '' ) ); ?></td></tr>
					</tbody>
				</table>

				<?php $summary = isset( $report['summary'] ) && is_array( $report['summary'] ) ? $report['summary'] : []; ?>
				<h3 style="margin-top:20px;"><?php echo esc_html__( 'Summary', 'elementor-cloudbeds-integration' ); ?></h3>
				<table class="widefat striped" style="max-width:960px;">
					<thead><tr><th><?php echo esc_html__( 'Metric', 'elementor-cloudbeds-integration' ); ?></th><th><?php echo esc_html__( 'Value', 'elementor-cloudbeds-integration' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $summary as $metric => $value ) : ?>
							<tr><td><?php echo esc_html( ucwords( str_replace( '_', ' ', (string) $metric ) ) ); ?></td><td><?php echo esc_html( (string) $value ); ?></td></tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<?php $items = isset( $report['items'] ) && is_array( $report['items'] ) ? $report['items'] : []; ?>
				<h3 style="margin-top:20px;"><?php echo esc_html__( 'Detailed Report', 'elementor-cloudbeds-integration' ); ?></h3>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php echo esc_html__( 'Booking', 'elementor-cloudbeds-integration' ); ?></th>
							<th><?php echo esc_html__( 'Status', 'elementor-cloudbeds-integration' ); ?></th>
							<th><?php echo esc_html__( 'Strategy', 'elementor-cloudbeds-integration' ); ?></th>
							<th><?php echo esc_html__( 'Connection ID', 'elementor-cloudbeds-integration' ); ?></th>
							<th><?php echo esc_html__( 'Message', 'elementor-cloudbeds-integration' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $items ) ) : ?>
							<tr><td colspan="5"><?php echo esc_html__( 'No migration rows were recorded yet.', 'elementor-cloudbeds-integration' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $items as $item ) : ?>
								<tr>
									<td><?php echo esc_html( (string) ( $item['booking_title'] ?? '' ) . ' (#' . (int) ( $item['booking_id'] ?? 0 ) . ')' ); ?></td>
									<td><?php echo esc_html( (string) ( $item['status'] ?? '' ) ); ?></td>
									<td><?php echo esc_html( (string) ( $item['strategy'] ?? '' ) ); ?></td>
									<td><?php echo esc_html( (string) ( $item['connection_id'] ?? 0 ) ); ?></td>
									<td><?php echo esc_html( (string) ( $item['message'] ?? '' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}
}
