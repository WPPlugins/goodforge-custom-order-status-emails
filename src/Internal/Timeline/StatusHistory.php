<?php
/**
 * Order status history.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Timeline;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use WC_Order;

/**
 * Records every order status change in the order meta `_goodforge_cose_status_history`.
 *
 * Only changes are recorded: WooCommerce doesn't fire `woocommerce_order_status_changed` when an
 * order is created, so the initial status isn't an entry. Changes made before the plugin was
 * active aren't recorded either. The newest MAX_ENTRIES entries are kept.
 */
final class StatusHistory implements Hookable {

	/**
	 * Order meta key. The leading underscore hides it from the custom fields box.
	 */
	public const META_KEY = '_goodforge_cose_status_history';

	/**
	 * Most entries kept per order.
	 */
	public const MAX_ENTRIES = 100;

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		// After the plugin's own status change action (priority 10).
		add_action( 'woocommerce_order_status_changed', [ $this, 'record' ], 20, 4 );
	}

	/**
	 * Appends the change to the order's history and saves only the meta data, so the order's
	 * save hooks don't run again.
	 *
	 * @param int|string $order_id Order id.
	 * @param string     $from     Previous status, unprefixed.
	 * @param string     $to       New status, unprefixed.
	 * @param mixed      $order    The order (WooCommerce passes a WC_Order).
	 * @return void
	 */
	public function record( int|string $order_id, string $from, string $to, mixed $order = null ): void {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}

		if ( ! $order instanceof WC_Order || '' === $from || '' === $to ) {
			return;
		}

		$entries   = $this->entries( $order );
		$entries[] = [
			'from'    => $from,
			'to'      => $to,
			'time'    => time(),
			'user_id' => get_current_user_id(),
			'source'  => ChangeSource::current()?->value,
		];

		$order->update_meta_data( self::META_KEY, array_slice( $entries, -self::MAX_ENTRIES ) );
		$order->save_meta_data();
	}

	/**
	 * Recorded changes, oldest first. Malformed stored rows are skipped.
	 *
	 * @param WC_Order $order The order.
	 * @return list<array{from: string, to: string, time: int, user_id: int, source: string|null}>
	 */
	public function entries( WC_Order $order ): array {
		$stored = $order->get_meta( self::META_KEY, true );
		if ( ! is_array( $stored ) ) {
			return [];
		}

		$entries = [];
		foreach ( $stored as $row ) {
			$entry = $this->normalize( $row );
			if ( null !== $entry ) {
				$entries[] = $entry;
			}
		}

		return $entries;
	}

	/**
	 * Validates one stored row.
	 *
	 * @param mixed $row Stored row.
	 * @return array{from: string, to: string, time: int, user_id: int, source: string|null}|null Null when malformed.
	 */
	private function normalize( mixed $row ): ?array {
		if ( ! is_array( $row ) ) {
			return null;
		}

		$from = $row['from'] ?? null;
		$to   = $row['to'] ?? null;
		$time = $row['time'] ?? null;

		if ( ! is_string( $from ) || '' === $from || ! is_string( $to ) || '' === $to ) {
			return null;
		}

		if ( ! is_int( $time ) && ! ( is_string( $time ) && ctype_digit( $time ) ) ) {
			return null;
		}

		$user_id = $row['user_id'] ?? 0;
		$source  = $row['source'] ?? null;

		return [
			'from'    => $from,
			'to'      => $to,
			'time'    => (int) $time,
			'user_id' => is_int( $user_id ) || ( is_string( $user_id ) && ctype_digit( $user_id ) ) ? max( 0, (int) $user_id ) : 0,
			'source'  => is_string( $source ) ? ChangeSource::tryFrom( $source )?->value : null,
		];
	}
}
