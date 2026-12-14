<?php
/**
 * Moves orders when their time in a status is up.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Transitions;

use GoodForge\CustomOrderStatusEmails\Api\Hooks;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\OrderStatuses;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;
use GoodForge\CustomOrderStatusEmails\Internal\Timeline\ChangeSource;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs\JobQueue;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\Logger;
use WC_Order;

/**
 * Handles `goodforge_cose_transition_order` (order id, status slug).
 *
 * Everything is checked again when the action runs, because the order or the rule may have
 * changed since it was scheduled: the order must still be in the status, the status must still
 * have a rule, and the time must be up. An early action schedules itself again for the due time.
 * The status change sends WooCommerce's emails as usual.
 */
final class TransitionRunner implements Hookable {

	/**
	 * Creates the runner.
	 *
	 * @param JobQueue        $queue    Job queue, for the hook name.
	 * @param StatusRegistry  $registry Custom statuses.
	 * @param TransitionClock $clock    Order clock.
	 * @param Logger          $logger   Logger.
	 */
	public function __construct(
		private readonly JobQueue $queue,
		private readonly StatusRegistry $registry,
		private readonly TransitionClock $clock,
		private readonly Logger $logger,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( $this->queue->hook( TransitionClock::JOB ), [ $this, 'run' ], 10, 2 );
	}

	/**
	 * Moves the order when it is still due.
	 *
	 * @param mixed $order_id Order id.
	 * @param mixed $slug     Unprefixed slug of the status the action was scheduled for.
	 * @return void
	 */
	public function run( mixed $order_id, mixed $slug ): void {
		if ( ! is_numeric( $order_id ) || ! is_string( $slug ) ) {
			return;
		}

		$order = wc_get_order( (int) $order_id );
		if ( ! $order instanceof WC_Order || $order->get_status() !== $slug ) {
			return;
		}

		$status = $this->registry->get( $slug );
		if ( null === $status || ! $status->has_rule() ) {
			// The rule was removed. Drop the entry time: when a rule is added again, the clock starts then.
			$this->clock->clear( $order );
			return;
		}

		$to   = $status->transition_to;
		$days = (int) $status->transition_after_days;

		if ( ! OrderStatuses::exists( $to ) ) {
			$this->logger->warning( sprintf( 'Order %d stays in "%s": the target status "%s" no longer exists.', $order->get_id(), $slug, $to ) );
			return;
		}

		$entered_at = $this->clock->entered_at( $order );
		if ( null === $entered_at ) {
			// The meta went missing: the clock starts now.
			$this->clock->start( $order, $status, time() );
			return;
		}

		$due = $this->clock->due( $entered_at, $status );
		if ( time() < $due ) {
			$this->clock->reschedule( $order, $slug, $due );
			return;
		}

		/**
		 * Filters whether an order moves automatically now. Return false to keep it in its status:
		 * it is not checked again until it enters a status with a rule again, or the rule changes.
		 *
		 * @param bool     $apply Whether to move the order. Default true.
		 * @param WC_Order $order The order.
		 * @param string   $from  Current status, unprefixed.
		 * @param string   $to    Status the order would move to, unprefixed.
		 */
		$apply = apply_filters( Hooks::AUTO_TRANSITION, true, $order, $slug, $to ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed constant from Api\Hooks.
		if ( ! (bool) $apply ) {
			return;
		}

		$note = sprintf(
			/* translators: 1: number of days, 2: label of the previous status. */
			_n(
				'Status changed automatically after %1$d day in "%2$s".',
				'Status changed automatically after %1$d days in "%2$s".',
				$days,
				'goodforge-custom-order-status-emails'
			),
			$days,
			$status->label
		);

		ChangeSource::Automatic->run( static fn (): bool => $order->update_status( $to, $note, false ) );
	}
}
