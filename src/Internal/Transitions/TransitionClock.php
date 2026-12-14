<?php
/**
 * When an order entered its status, and when it moves on.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Transitions;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\Status;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs\JobQueue;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use WC_Order;

/**
 * Order meta and scheduling shared by the automatic transitions (F3).
 *
 * The order meta `_goodforge_cose_entered_at` holds the Unix time the order entered its current
 * status, or when the status's rule was saved if that was later. It is only kept while the
 * status has a rule.
 *
 * Each order gets one Action Scheduler action `goodforge_cose_transition_order` with the args
 * `[order id, status slug]`, handled by TransitionRunner. (Not `goodforge_cose_auto_transition`:
 * that is the public filter, and an action with the same name would run the filter's callbacks.)
 */
final class TransitionClock {

	/**
	 * Job name of the transition action.
	 */
	public const JOB = 'transition_order';

	/**
	 * Creates the clock.
	 *
	 * @param PluginContext $context Plugin context.
	 * @param JobQueue      $queue   Job queue.
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly JobQueue $queue,
	) {
	}

	/**
	 * Meta key of the time the order entered its status.
	 *
	 * @return string `_goodforge_cose_entered_at`.
	 */
	public function entered_at_key(): string {
		return '_' . $this->context->prefixed( 'entered_at' );
	}

	/**
	 * Time the order entered its status, or null when it isn't stored.
	 *
	 * @param WC_Order $order Order.
	 * @return int|null
	 */
	public function entered_at( WC_Order $order ): ?int {
		$value = $order->get_meta( $this->entered_at_key() );

		return is_numeric( $value ) && (int) $value > 0 ? (int) $value : null;
	}

	/**
	 * When the order moves on under the status's rule.
	 *
	 * @param int    $entered_at Time the order entered the status.
	 * @param Status $status     Status with a rule.
	 * @return int
	 */
	public function due( int $entered_at, Status $status ): int {
		return $entered_at + (int) $status->transition_after_days * DAY_IN_SECONDS;
	}

	/**
	 * Stores the entry time on the order (when given or missing), then schedules the transition.
	 *
	 * @param WC_Order $order      Order, in the status.
	 * @param Status   $status     Status with a rule.
	 * @param int|null $entered_at Entry time to store, or null to keep the stored one (now when there is none).
	 * @param bool     $replace    Cancel a pending transition first, for example after the rule changed.
	 * @return void
	 */
	public function start( WC_Order $order, Status $status, ?int $entered_at, bool $replace = false ): void {
		$entered_at ??= $this->entered_at( $order ) ?? time();

		$order->update_meta_data( $this->entered_at_key(), (string) $entered_at );
		$order->save_meta_data();

		$args = [ $order->get_id(), $status->slug ];
		if ( $replace ) {
			$this->queue->cancel( self::JOB, $args );
		}

		$this->queue->schedule_once( $this->due( $entered_at, $status ), self::JOB, $args, true );
	}

	/**
	 * Schedules the transition again, from inside the running transition action.
	 *
	 * Not unique: Action Scheduler counts the running action as a duplicate, so a unique insert
	 * with the same args would be skipped (see JobQueue).
	 *
	 * @param WC_Order $order     Order.
	 * @param string   $slug      Unprefixed slug of its status.
	 * @param int      $timestamp When to run.
	 * @return void
	 */
	public function reschedule( WC_Order $order, string $slug, int $timestamp ): void {
		$this->queue->schedule_once( $timestamp, self::JOB, [ $order->get_id(), $slug ], false );
	}

	/**
	 * Removes the clock from an order whose status has no rule.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function clear( WC_Order $order ): void {
		if ( $order->meta_exists( $this->entered_at_key() ) ) {
			$order->delete_meta_data( $this->entered_at_key() );
			$order->save_meta_data();
		}
	}
}
