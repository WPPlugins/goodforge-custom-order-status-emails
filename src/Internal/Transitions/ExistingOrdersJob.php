<?php
/**
 * Applies a new or changed rule to the orders already in the status.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Transitions;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs\BatchJob;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs\JobQueue;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\Logger;
use WC_Order;

/**
 * Schedules the transition of every order in a status whose rule was added or changed, 50 per
 * batch, on the hook `goodforge_cose_schedule_existing` with the cursor `{slug, after_id, offset}`.
 *
 * Orders without an entry time start their clock now: the rule doesn't reach back to orders
 * that were in the status before it existed. Orders with one keep it. A pending transition is
 * replaced, because it may use the previous rule's time.
 *
 * Order queries can't filter by "id greater than" on both order stores, so orders are read by
 * position (oldest first) and `after_id`, the last order scheduled, says where to continue. Each
 * query starts LOOKBACK positions early: orders that leave the status between two batches shift
 * the rest towards the start, and the overlap keeps them from being skipped.
 */
final class ExistingOrdersJob extends BatchJob {

	/**
	 * Orders scheduled per batch.
	 */
	private const BATCH_SIZE = 50;

	/**
	 * Positions each query starts before the previous batch's end.
	 */
	private const LOOKBACK = 50;

	/**
	 * Creates the job.
	 *
	 * @param PluginContext   $context  Plugin context.
	 * @param JobQueue        $queue    Job queue.
	 * @param Logger          $logger   Logger.
	 * @param StatusRegistry  $registry Custom statuses.
	 * @param TransitionClock $clock    Order clock.
	 */
	public function __construct(
		PluginContext $context,
		JobQueue $queue,
		Logger $logger,
		private readonly StatusRegistry $registry,
		private readonly TransitionClock $clock,
	) {
		parent::__construct( $context, $queue, $logger );
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'schedule_existing';
	}

	/**
	 * {@inheritDoc}
	 */
	public function batch_size(): int {
		return self::BATCH_SIZE;
	}

	/**
	 * Starts scheduling the orders of one status.
	 *
	 * Doesn't use BatchJob::start(): it refuses while any batch of the job is pending or running,
	 * so a rule saved for a second status meanwhile would never reach its orders.
	 *
	 * @param string $slug Unprefixed slug.
	 * @return void
	 */
	public function start_for( string $slug ): void {
		$this->queue->enqueue(
			$this->name(),
			[
				[
					'slug'     => $slug,
					'after_id' => 0,
					'offset'   => 0,
				],
			],
			true
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param array<array-key, mixed> $cursor     `{slug, after_id, offset}`.
	 * @param int                     $batch_size Maximum number of orders to schedule.
	 * @return array<array-key, mixed>|null
	 */
	protected function process_batch( array $cursor, int $batch_size ): ?array {
		$slug     = isset( $cursor['slug'] ) && is_string( $cursor['slug'] ) ? $cursor['slug'] : '';
		$after_id = isset( $cursor['after_id'] ) && is_numeric( $cursor['after_id'] ) ? (int) $cursor['after_id'] : 0;
		$offset   = isset( $cursor['offset'] ) && is_numeric( $cursor['offset'] ) ? max( 0, (int) $cursor['offset'] ) : 0;

		$status = $this->registry->get( $slug );
		if ( null === $status || ! $status->has_rule() ) {
			return null;
		}

		$start = max( 0, $offset - self::LOOKBACK );
		$limit = $batch_size + ( $offset - $start );

		$orders = wc_get_orders(
			[
				'status'  => [ $slug ],
				'type'    => wc_get_order_types( 'view-orders' ),
				'limit'   => $limit,
				'offset'  => $start,
				'orderby' => 'ID',
				'order'   => 'ASC',
				'return'  => 'objects',
			]
		);
		$orders = is_array( $orders ) ? array_values( array_filter( $orders, static fn ( mixed $order ): bool => $order instanceof WC_Order ) ) : [];
		$ids    = array_map( static fn ( WC_Order $order ): int => $order->get_id(), $orders );

		$next = array_values( array_filter( $orders, static fn ( WC_Order $order ): bool => $order->get_id() > $after_id ) );

		if ( [] === $next ) {
			// A full window of orders scheduled before: orders entered the status at earlier positions.
			if ( count( $ids ) === $limit ) {
				return [
					'slug'     => $slug,
					'after_id' => $after_id,
					'offset'   => $start + $limit,
				];
			}

			return null;
		}

		$next = array_slice( $next, 0, $batch_size );
		foreach ( $next as $order ) {
			$this->clock->start( $order, $status, null, true );
		}

		$last = $next[ count( $next ) - 1 ]->get_id();

		return [
			'slug'     => $slug,
			'after_id' => $last,
			'offset'   => $start + (int) array_search( $last, $ids, true ) + 1,
		];
	}
}
