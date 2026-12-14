<?php
/**
 * Moves the orders of a status that is being deleted.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

use GoodForge\CustomOrderStatusEmails\Internal\Timeline\ChangeSource;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs\BatchJob;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs\JobQueue;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\Logger;
use WC_Email;
use WC_Order;
use WP_Error;

/**
 * Safe deletion (F5): moves every order of a status to the chosen status, 50 per batch, then
 * removes the status. Runs on the hook `goodforge_cose_reassign_orders` with the cursor
 * `{slug, to}`. Moved orders leave the query, so every batch reads the first orders again.
 *
 * No email goes out for the moved orders: the store owner moves them, the customers didn't
 * ask for anything. Each change runs inside ChangeSource::Reassigned, so the timeline can say why.
 */
final class ReassignOrdersJob extends BatchJob {

	/**
	 * Orders moved per batch.
	 */
	private const BATCH_SIZE = 50;

	/**
	 * Creates the job.
	 *
	 * @param PluginContext  $context  Plugin context.
	 * @param JobQueue       $queue    Job queue.
	 * @param Logger         $logger   Logger.
	 * @param StatusRegistry $registry Custom statuses.
	 * @param StatusStore    $store    Status store.
	 * @param StatusRemover  $remover  Removes the status at the end.
	 */
	public function __construct(
		PluginContext $context,
		JobQueue $queue,
		Logger $logger,
		private readonly StatusRegistry $registry,
		private readonly StatusStore $store,
		private readonly StatusRemover $remover,
	) {
		parent::__construct( $context, $queue, $logger );
	}

	/**
	 * {@inheritDoc}
	 */
	public function name(): string {
		return 'reassign_orders';
	}

	/**
	 * {@inheritDoc}
	 */
	public function batch_size(): int {
		return self::BATCH_SIZE;
	}

	/**
	 * Starts moving the orders of one status.
	 *
	 * Doesn't use BatchJob::start(): it refuses while any batch of the job is pending or running,
	 * so a second status deleted meanwhile would never be processed. Uniqueness by args is enough.
	 *
	 * @param string $slug Unprefixed slug of the status being deleted.
	 * @param string $to   Unprefixed slug the orders move to.
	 * @return void
	 */
	public function start_for( string $slug, string $to ): void {
		$this->queue->enqueue(
			$this->name(),
			[
				[
					'slug' => $slug,
					'to'   => $to,
				],
			],
			true
		);
	}

	/**
	 * Returns false. Used as the email filters while orders move.
	 *
	 * @return bool
	 */
	public function disable(): bool {
		return false;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param array<array-key, mixed> $cursor     `{slug, to}`.
	 * @param int                     $batch_size Maximum number of orders to move.
	 * @return array<array-key, mixed>|null
	 */
	protected function process_batch( array $cursor, int $batch_size ): ?array {
		$slug = isset( $cursor['slug'] ) && is_string( $cursor['slug'] ) ? $cursor['slug'] : '';
		$to   = isset( $cursor['to'] ) && is_string( $cursor['to'] ) ? $cursor['to'] : '';

		$status = $this->registry->get( $slug );
		if ( null === $status ) {
			$this->logger->warning( sprintf( 'Reassigning orders stopped: the status "%s" no longer exists.', $slug ) );
			return null;
		}

		if ( $status->deleting_to !== $to ) {
			$this->logger->warning( sprintf( 'Reassigning orders stopped: the status "%s" is no longer being deleted to "%s".', $slug, $to ) );
			return null;
		}

		if ( '' === $to || $to === $slug || ! OrderStatuses::exists( $to ) ) {
			$this->logger->error( sprintf( 'Reassigning orders of "%s" stopped: the target status "%s" no longer exists.', $slug, $to ) );
			$this->stop_deleting( $status );
			return null;
		}

		$orders = wc_get_orders(
			[
				'status'  => [ $slug ],
				'type'    => wc_get_order_types( 'view-orders' ),
				'limit'   => $batch_size,
				'orderby' => 'ID',
				'order'   => 'ASC',
				'return'  => 'objects',
			]
		);
		$orders = is_array( $orders ) ? array_filter( $orders, static fn ( mixed $order ): bool => $order instanceof WC_Order ) : [];

		if ( [] === $orders ) {
			$removed = $this->remover->remove( $slug );
			if ( $removed instanceof WP_Error ) {
				$this->logger->error( sprintf( 'The status "%s" could not be removed after its orders moved: %s', $slug, $removed->get_error_message() ) );
			}

			return null;
		}

		$moved = $this->move( $orders, $status, $to );

		// An order that can't move would be read again by every batch: stop instead of looping.
		if ( 0 === $moved ) {
			$this->logger->error( sprintf( 'Reassigning orders of "%s" stopped: no order of the batch could be moved to "%s".', $slug, $to ) );
			$this->stop_deleting( $status );
			return null;
		}

		return [
			'slug' => $slug,
			'to'   => $to,
		];
	}

	/**
	 * Moves orders with every WooCommerce email disabled.
	 *
	 * Transactional emails are sent at once instead of deferred: deferred emails go out at the
	 * end of the request, after the filters are removed again.
	 *
	 * @param array<int|string, WC_Order> $orders Orders.
	 * @param Status                      $status Status being deleted.
	 * @param string                      $to     Target slug.
	 * @return int Number of orders that now have the target status.
	 */
	private function move( array $orders, Status $status, string $to ): int {
		$hooks = [ 'woocommerce_defer_transactional_emails' ];
		foreach ( WC()->mailer()->get_emails() as $email ) {
			if ( $email instanceof WC_Email && is_string( $email->id ) && '' !== $email->id ) {
				$hooks[] = 'woocommerce_email_enabled_' . $email->id;
			}
		}

		foreach ( $hooks as $hook ) {
			add_filter( $hook, [ $this, 'disable' ], PHP_INT_MAX );
		}

		$note = sprintf(
			/* translators: 1: label of the deleted status, 2: label of the status the order moved to. */
			__( 'Status "%1$s" was deleted, so the order moved to "%2$s".', 'goodforge-custom-order-status-emails' ),
			$status->label,
			OrderStatuses::label( $to )
		);

		$moved = 0;

		try {
			foreach ( $orders as $order ) {
				ChangeSource::Reassigned->run( static fn (): bool => $order->update_status( $to, $note, true ) );

				if ( $order->get_status() === $to ) {
					++$moved;
				}
			}
		} finally {
			foreach ( $hooks as $hook ) {
				remove_filter( $hook, [ $this, 'disable' ], PHP_INT_MAX );
			}
		}

		return $moved;
	}

	/**
	 * Clears `deleting_to`, so the status can be edited or deleted again.
	 *
	 * @param Status $status Status.
	 * @return void
	 */
	private function stop_deleting( Status $status ): void {
		$items = array_map(
			static function ( Status $item ) use ( $status ): array {
				$data = $item->to_array();
				if ( $item->slug === $status->slug ) {
					$data['deleting_to'] = null;
				}

				return $data;
			},
			$this->registry->all()
		);

		$saved = $this->store->update( [ 'statuses' => $items ] );
		if ( $saved instanceof WP_Error ) {
			$this->logger->error( sprintf( 'Could not clear the deletion of "%s": %s', $status->slug, $saved->get_error_message() ) );
		}
	}
}
