<?php
/**
 * Bulk actions for custom statuses on the order lists.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\OrderList;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Conditional;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce\OrderScreens;

/**
 * Adds a `mark_<slug>` bulk action per custom status to the HPOS and legacy order lists.
 *
 * WooCommerce's own bulk handlers process any `mark_<slug>` whose status is registered,
 * including the result notice, so only the menu entries are added here.
 */
final class BulkActions implements Hookable, Conditional {

	/**
	 * Creates the service.
	 *
	 * @param StatusRegistry $registry Custom statuses.
	 * @param OrderScreens   $screens  Order screen ids.
	 */
	public function __construct(
		private readonly StatusRegistry $registry,
		private readonly OrderScreens $screens,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public static function is_needed(): bool {
		return is_admin();
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		foreach ( $this->screens->bulk_actions_hooks() as $hook ) {
			add_filter( $hook, [ $this, 'add_actions' ] );
		}
	}

	/**
	 * Adds one "Change status to" action per custom status.
	 *
	 * @param array<string, mixed> $actions Bulk actions by key.
	 * @return array<string, mixed>
	 */
	public function add_actions( array $actions ): array {
		foreach ( $this->registry->all() as $status ) {
			// Core prints bulk action titles unescaped.
			$actions[ 'mark_' . $status->slug ] = esc_html(
				sprintf(
					/* translators: %s: order status label. */
					__( 'Change status to %s', 'goodforge-custom-order-status-emails' ),
					$status->label
				)
			);
		}

		return $actions;
	}
}
