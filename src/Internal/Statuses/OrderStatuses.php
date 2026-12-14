<?php
/**
 * Every registered order status.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

/**
 * Reads WooCommerce's order status list (core, custom and other plugins' statuses) without
 * the `wc-` prefix. Used to check reassignment and transition targets.
 */
final class OrderStatuses {

	/**
	 * Labels of every registered order status, keyed by unprefixed slug. Empty before WooCommerce loads.
	 *
	 * @return array<string, string>
	 */
	public static function labels(): array {
		if ( ! function_exists( 'wc_get_order_statuses' ) ) {
			return [];
		}

		$labels = [];
		foreach ( wc_get_order_statuses() as $key => $label ) {
			$key = (string) $key;

			$labels[ str_starts_with( $key, 'wc-' ) ? substr( $key, 3 ) : $key ] = (string) $label;
		}

		return $labels;
	}

	/**
	 * Unprefixed slugs of every registered order status.
	 *
	 * @return list<string>
	 */
	public static function slugs(): array {
		return array_map( 'strval', array_keys( self::labels() ) );
	}

	/**
	 * Whether an unprefixed slug is a registered order status.
	 *
	 * @param string $slug Unprefixed slug.
	 * @return bool
	 */
	public static function exists( string $slug ): bool {
		return array_key_exists( $slug, self::labels() );
	}

	/**
	 * Label of a status, or the slug when it isn't registered.
	 *
	 * @param string $slug Unprefixed slug.
	 * @return string
	 */
	public static function label( string $slug ): string {
		return self::labels()[ $slug ] ?? $slug;
	}
}
