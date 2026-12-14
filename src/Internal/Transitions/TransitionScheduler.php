<?php
/**
 * Starts the clock when an order enters a status with a rule.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Transitions;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use WC_Order;

/**
 * On every status change: when the new status has an automatic transition, stores the entry
 * time on the order and schedules the transition; otherwise removes a stale clock.
 */
final class TransitionScheduler implements Hookable {

	/**
	 * Runs after WooCommerce's own handlers and the public status change action.
	 */
	private const PRIORITY = 30;

	/**
	 * Creates the scheduler.
	 *
	 * @param StatusRegistry  $registry Custom statuses.
	 * @param TransitionClock $clock    Order clock.
	 */
	public function __construct(
		private readonly StatusRegistry $registry,
		private readonly TransitionClock $clock,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'woocommerce_order_status_changed', [ $this, 'on_status_changed' ], self::PRIORITY, 4 );
	}

	/**
	 * Starts or clears the order's clock.
	 *
	 * @param int|string $order_id Order id.
	 * @param string     $from     Previous status, unprefixed.
	 * @param string     $to       New status, unprefixed.
	 * @param mixed      $order    The order (WooCommerce passes a WC_Order).
	 * @return void
	 */
	public function on_status_changed( int|string $order_id, string $from, string $to, mixed $order = null ): void {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$status = $this->registry->get( $to );

		if ( null === $status || ! $status->has_rule() ) {
			$this->clock->clear( $order );
			return;
		}

		$this->clock->start( $order, $status, time() );
	}
}
