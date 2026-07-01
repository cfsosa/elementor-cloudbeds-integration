<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Structured report container for migration runs.
 */
class CBINT_Migration_Report {

	/**
	 * Migration mode.
	 *
	 * @var string
	 */
	protected $mode = '';

	/**
	 * Whether the run was a dry run.
	 *
	 * @var bool
	 */
	protected $dry_run = false;

	/**
	 * Collected row results.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	protected $items = [];

	/**
	 * Summary counters.
	 *
	 * @var array<string, int>
	 */
	protected $summary = [
		'total'       => 0,
		'migrated'    => 0,
		'verified'    => 0,
		'rolled_back' => 0,
		'failed'      => 0,
		'skipped'     => 0,
		'created'     => 0,
		'reused'      => 0,
	];

	/**
	 * Constructor.
	 *
	 * @param string $mode Migration mode.
	 * @param bool   $dry_run Whether the run should persist changes.
	 */
	public function __construct( $mode, $dry_run = false ) {
		$this->mode    = sanitize_key( (string) $mode );
		$this->dry_run = (bool) $dry_run;
	}

	/**
	 * Add one booking result row.
	 *
	 * @param array<string, mixed> $item Result item.
	 * @return void
	 */
	public function add_item( array $item ) {
		$item = wp_parse_args(
			$item,
			[
				'booking_id'     => 0,
				'booking_title'  => '',
				'status'         => 'skipped',
				'message'        => '',
				'connection_id'  => 0,
				'strategy'       => '',
				'used_existing'  => false,
				'created_new'    => false,
			]
		);

		$item['booking_id']    = (int) $item['booking_id'];
		$item['booking_title'] = sanitize_text_field( (string) $item['booking_title'] );
		$item['status']        = sanitize_key( (string) $item['status'] );
		$item['message']       = sanitize_text_field( (string) $item['message'] );
		$item['connection_id'] = (int) $item['connection_id'];
		$item['strategy']      = sanitize_key( (string) $item['strategy'] );
		$item['used_existing'] = ! empty( $item['used_existing'] );
		$item['created_new']   = ! empty( $item['created_new'] );

		$this->items[] = $item;
		$this->summary['total']++;

		if ( isset( $this->summary[ $item['status'] ] ) ) {
			$this->summary[ $item['status'] ]++;
		}

		if ( ! empty( $item['used_existing'] ) ) {
			$this->summary['reused']++;
		}

		if ( ! empty( $item['created_new'] ) ) {
			$this->summary['created']++;
		}
	}

	/**
	 * Return the serializable report payload.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array() {
		return [
			'mode'       => $this->mode,
			'dry_run'    => $this->dry_run,
			'created_at' => current_time( 'mysql' ),
			'summary'    => $this->summary,
			'items'      => $this->items,
		];
	}
}
