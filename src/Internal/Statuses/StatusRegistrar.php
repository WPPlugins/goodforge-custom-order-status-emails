<?php
/**
 * Registers custom order statuses with WooCommerce.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

use Automattic\WooCommerce\Caches\OrderCountCache;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;

/**
 * Adds the custom statuses to WooCommerce's post statuses, its status list and, when
 * marked as paid, its paid statuses. Both registration filters are needed for HPOS.
 *
 * When the statuses change after `init`, new post statuses are registered at once: WooCommerce
 * only stores an order status with its `wc-` prefix while the post status is registered.
 */
final class StatusRegistrar implements Hookable {

	/**
	 * Hook priority. Statuses are appended after the ones WooCommerce adds.
	 */
	private const PRIORITY = 10;

	/**
	 * Creates the registrar.
	 *
	 * @param StatusRegistry $registry Custom statuses.
	 * @param StatusStore    $store    Status store, for its option name.
	 */
	public function __construct(
		private readonly StatusRegistry $registry,
		private readonly StatusStore $store,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_filter( 'woocommerce_register_shop_order_post_statuses', [ $this, 'register_post_statuses' ], self::PRIORITY );
		add_filter( 'wc_order_statuses', [ $this, 'add_order_statuses' ], self::PRIORITY );
		add_filter( 'woocommerce_order_is_paid_statuses', [ $this, 'add_paid_statuses' ], self::PRIORITY );

		$option = $this->store->name();
		add_action( 'add_option_' . $option, [ $this, 'on_statuses_changed' ], self::PRIORITY, 0 );
		add_action( 'update_option_' . $option, [ $this, 'on_statuses_changed' ], self::PRIORITY, 0 );
		add_action( 'delete_option_' . $option, [ $this, 'on_statuses_changed' ], self::PRIORITY, 0 );
	}

	/**
	 * Registers post statuses added after `init` and flushes WooCommerce's order counts.
	 *
	 * The count cache keeps the status list it was built with, so a new status would get no
	 * count (and no link above the order list) until the cache expired.
	 *
	 * @return void
	 */
	public function on_statuses_changed(): void {
		if ( did_action( 'init' ) ) {
			$post_statuses = $this->register_post_statuses( [] );

			foreach ( $this->registry->all() as $status ) {
				$key = $status->wc_key();

				// Always (re)register: a renamed status must show its new label in this request too.
				if ( isset( $post_statuses[ $key ] ) ) {
					register_post_status( $key, $post_statuses[ $key ] );
				}
			}
		}

		if ( class_exists( OrderCountCache::class ) && function_exists( 'wc_get_order_types' ) ) {
			$cache = new OrderCountCache();
			foreach ( wc_get_order_types( 'order-count' ) as $order_type ) {
				$cache->flush( (string) $order_type );
			}
		}
	}

	/**
	 * Adds a post status per custom status, keyed `wc-<slug>`.
	 *
	 * @param array<string, array<string, mixed>> $statuses Post status arguments by status key.
	 * @return array<string, array<string, mixed>>
	 */
	public function register_post_statuses( array $statuses ): array {
		foreach ( $this->registry->all() as $status ) {
			// The label is a format string here: escape it for HTML and for sprintf().
			$counted = str_replace( '%', '%%', esc_html( $status->label ) ) . ' <span class="count">(%s)</span>';

			$statuses[ $status->wc_key() ] = [
				'label'                     => $status->label,
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				// Same shape as _n_noop() returns. The label is user content, so it isn't translated.
				'label_count'               => [
					0          => $counted,
					1          => $counted,
					'singular' => $counted,
					'plural'   => $counted,
					'context'  => null,
					'domain'   => null,
				],
			];
		}

		return $statuses;
	}

	/**
	 * Appends the custom statuses to WooCommerce's status list, in stored order.
	 *
	 * @param array<string, string> $statuses Status labels by status key.
	 * @return array<string, string>
	 */
	public function add_order_statuses( array $statuses ): array {
		foreach ( $this->registry->all() as $status ) {
			$statuses[ $status->wc_key() ] = $status->label;
		}

		return $statuses;
	}

	/**
	 * Adds the custom statuses marked as paid to WooCommerce's paid statuses.
	 *
	 * @param array<int, string> $statuses Unprefixed paid status slugs.
	 * @return array<int, string>
	 */
	public function add_paid_statuses( array $statuses ): array {
		return array_values( array_unique( [ ...$statuses, ...$this->registry->paid_slugs() ] ) );
	}
}
