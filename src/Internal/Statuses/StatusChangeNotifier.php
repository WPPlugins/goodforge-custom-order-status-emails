<?php
/**
 * Public status change action.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

use GoodForge\CustomOrderStatusEmails\Api\Hooks;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use WC_Order;

/**
 * Fires `goodforge_cose_status_changed` for every order status transition (ADR 0012).
 */
final class StatusChangeNotifier implements Hookable {

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'woocommerce_order_status_changed', [ $this, 'notify' ], 10, 4 );
	}

	/**
	 * Relays WooCommerce's status change to the plugin's public action.
	 *
	 * @param int|string $order_id Order id.
	 * @param string     $from     Previous status, unprefixed.
	 * @param string     $to       New status, unprefixed.
	 * @param mixed      $order    The order (WooCommerce passes a WC_Order).
	 * @return void
	 */
	public function notify( int|string $order_id, string $from, string $to, mixed $order = null ): void {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order instanceof WC_Order ) {
			return;
		}

		/**
		 * Fires after an order's status changed and the order was saved.
		 *
		 * @param WC_Order $order The order.
		 * @param string   $from  Previous status, unprefixed.
		 * @param string   $to    New status, unprefixed.
		 */
		do_action( Hooks::STATUS_CHANGED, $order, $from, $to ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed constant from Api\Hooks.
	}
}
