<?php
/**
 * Removes a custom status and the data that belongs to it.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

use GoodForge\CustomOrderStatusEmails\Internal\Emails\EmailType;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use WP_Error;

/**
 * Deletes a status from the store, clears the automatic transitions of other statuses that
 * moved orders to it, and deletes the settings of its two emails. Doesn't check whether orders
 * still use the status: the REST controller and ReassignOrdersJob do that first.
 */
final class StatusRemover {

	/**
	 * Creates the remover.
	 *
	 * @param StatusStore    $store    Status store.
	 * @param StatusRegistry $registry Custom statuses.
	 * @param PluginContext  $context  Plugin context.
	 */
	public function __construct(
		private readonly StatusStore $store,
		private readonly StatusRegistry $registry,
		private readonly PluginContext $context,
	) {
	}

	/**
	 * Removes a status.
	 *
	 * @param string $slug Unprefixed slug.
	 * @return true|WP_Error True when removed (or already gone), or the store's validation error.
	 */
	public function remove( string $slug ): bool|WP_Error {
		$items = [];
		foreach ( $this->registry->all() as $status ) {
			if ( $status->slug === $slug ) {
				continue;
			}

			$item = $status->to_array();
			if ( $status->transition_to === $slug ) {
				$item['transition_to']         = null;
				$item['transition_after_days'] = null;
			}

			$items[] = $item;
		}

		$saved = $this->store->update( [ 'statuses' => $items ] );
		if ( $saved instanceof WP_Error ) {
			return $saved;
		}

		// WooCommerce keeps each email's settings in its own option; a new status with the same
		// slug should start from the defaults.
		foreach ( EmailType::cases() as $type ) {
			delete_option( 'woocommerce_' . $type->email_id( $this->context, $slug ) . '_settings' );
		}

		return true;
	}
}
