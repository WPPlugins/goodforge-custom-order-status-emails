<?php
/**
 * HPOS-aware order screen ids.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce;

use Automattic\WooCommerce\Utilities\OrderUtil;

/**
 * Order list and edit screen ids, and order-list hook names, for both HPOS and legacy storage (ADR 0014).
 *
 * - HPOS: list, edit and new share the screen `woocommerce_page_wc-orders`
 *   (`admin_page_wc-orders` when the user can't see the WooCommerce menu).
 * - Legacy: the list is `edit-shop_order` and the edit screen is `shop_order`.
 */
final class OrderScreens {

	/**
	 * HPOS order screen id for users who can see the WooCommerce menu.
	 */
	public const HPOS_SCREEN = 'woocommerce_page_wc-orders';

	/**
	 * Legacy (posts) order list screen id.
	 */
	public const LEGACY_LIST_SCREEN = 'edit-shop_order';

	/**
	 * Legacy (posts) order edit screen id.
	 */
	public const LEGACY_EDIT_SCREEN = 'shop_order';

	/**
	 * Whether WooCommerce stores orders in the custom order tables (HPOS).
	 *
	 * @return bool
	 */
	public function is_hpos(): bool {
		if ( ! class_exists( OrderUtil::class ) ) {
			return false;
		}

		return OrderUtil::custom_orders_table_usage_is_enabled();
	}

	/**
	 * Screen id of the order list in the current storage mode.
	 *
	 * @return string
	 */
	public function list_screen_id(): string {
		return $this->is_hpos() ? $this->hpos_screen_id() : self::LEGACY_LIST_SCREEN;
	}

	/**
	 * Screen id of the order edit (and new order) screen in the current storage mode.
	 *
	 * @return string
	 */
	public function edit_screen_id(): string {
		return $this->is_hpos() ? $this->hpos_screen_id() : self::LEGACY_EDIT_SCREEN;
	}

	/**
	 * Every order screen id in the current storage mode, without duplicates.
	 *
	 * @return list<string>
	 */
	public function screen_ids(): array {
		return array_values( array_unique( [ $this->list_screen_id(), $this->edit_screen_id() ] ) );
	}

	/**
	 * Whether a screen id is an order list or edit screen in the current storage mode.
	 *
	 * @param string $screen_id Screen id, for example `get_current_screen()->id`.
	 * @return bool
	 */
	public function is_order_screen( string $screen_id ): bool {
		return '' !== $screen_id && in_array( $screen_id, $this->screen_ids(), true );
	}

	/**
	 * Bulk action filter names of both order lists.
	 *
	 * Both are returned regardless of the storage mode: a filter on the inactive list
	 * never runs, and the pair keeps working when the store switches modes.
	 *
	 * @return list<string>
	 */
	public function bulk_actions_hooks(): array {
		return [
			'bulk_actions-' . self::LEGACY_LIST_SCREEN,
			'bulk_actions-' . self::HPOS_SCREEN,
			'bulk_actions-admin_page_wc-orders',
		];
	}

	/**
	 * HPOS screen id, from WooCommerce when its admin functions are loaded.
	 *
	 * @return string
	 */
	private function hpos_screen_id(): string {
		if ( function_exists( 'wc_get_page_screen_id' ) ) {
			$screen_id = wc_get_page_screen_id( 'shop-order' );

			if ( is_string( $screen_id ) && '' !== $screen_id ) {
				return $screen_id;
			}
		}

		return self::HPOS_SCREEN;
	}
}
