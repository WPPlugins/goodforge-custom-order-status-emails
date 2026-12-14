<?php
/**
 * Usage threshold of the review request.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Admin;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;

/**
 * Decides when the store has used the plugin enough to be asked for a review (ADR 0008).
 *
 * The threshold is a number of orders that currently sit in custom statuses. Counts come from
 * `wc_orders_count()`, which is HPOS-aware and cached by WooCommerce, so a slightly stale count
 * only delays the request. It's evaluated only on the plugin's own screen, after the cheaper checks.
 */
final class ReviewThreshold {

	/**
	 * Orders in custom statuses needed before the request appears.
	 */
	public const ORDERS = 10;

	/**
	 * Creates the threshold.
	 *
	 * @param StatusRegistry $registry Status registry.
	 */
	public function __construct( private readonly StatusRegistry $registry ) {
	}

	/**
	 * Whether enough orders use custom statuses.
	 *
	 * @return bool
	 */
	public function reached(): bool {
		if ( ! function_exists( 'wc_orders_count' ) ) {
			return false;
		}

		$total = 0;

		foreach ( $this->registry->all() as $status ) {
			if ( $status->is_deleting() ) {
				continue;
			}

			$total += (int) wc_orders_count( $status->slug );

			if ( $total >= self::ORDERS ) {
				return true;
			}
		}

		return false;
	}
}
