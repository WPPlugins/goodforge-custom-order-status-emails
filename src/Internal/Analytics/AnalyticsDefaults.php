<?php
/**
 * WooCommerce Analytics defaults for custom statuses.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Analytics;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusStore;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;

/**
 * Adds a created status to WooCommerce Analytics' "Actionable order statuses" and, when it
 * isn't a paid status, to "Excluded report order statuses". A deleted status is removed from
 * both. Updates of existing statuses never change the settings, so the merchant's choices in
 * WooCommerce > Settings > Analytics are kept.
 *
 * Both options hold unprefixed slugs. Until a merchant saves them they don't exist and
 * WooCommerce uses a filtered default; the first change here starts from that same default.
 */
final class AnalyticsDefaults implements Hookable {

	/**
	 * WooCommerce option: statuses that need action from the store.
	 */
	public const ACTIONABLE_OPTION = 'woocommerce_actionable_order_statuses';

	/**
	 * WooCommerce option: statuses left out of report totals.
	 */
	public const EXCLUDED_OPTION = 'woocommerce_excluded_report_order_statuses';

	/**
	 * Creates the service.
	 *
	 * @param StatusStore $store Custom statuses.
	 */
	public function __construct( private readonly StatusStore $store ) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		$option = $this->store->name();

		add_action( 'add_option_' . $option, [ $this, 'added' ], 10, 2 );
		add_action( 'update_option_' . $option, [ $this, 'updated' ], 10, 2 );
	}

	/**
	 * Handles the first save of the statuses option.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Saved value.
	 * @return void
	 */
	public function added( string $option, mixed $value ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Hook signature.
		$this->sync( [], $this->statuses( $value ) );
	}

	/**
	 * Handles a change of the statuses option.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $value     Saved value.
	 * @return void
	 */
	public function updated( mixed $old_value, mixed $value ): void {
		$this->sync( $this->statuses( $old_value ), $this->statuses( $value ) );
	}

	/**
	 * Applies created and deleted statuses to both options.
	 *
	 * @param array<string, bool> $old_statuses Previous paid flags by slug.
	 * @param array<string, bool> $new_statuses Saved paid flags by slug.
	 * @return void
	 */
	private function sync( array $old_statuses, array $new_statuses ): void {
		$created = array_diff_key( $new_statuses, $old_statuses );
		$deleted = array_map( 'strval', array_keys( array_diff_key( $old_statuses, $new_statuses ) ) );

		if ( [] === $created && [] === $deleted ) {
			return;
		}

		$actionable = $this->current( self::ACTIONABLE_OPTION );
		$excluded   = $this->current( self::EXCLUDED_OPTION );

		$new_actionable = array_values( array_diff( $actionable, $deleted ) );
		$new_excluded   = array_values( array_diff( $excluded, $deleted ) );

		foreach ( $created as $slug => $is_paid ) {
			$slug = (string) $slug;

			if ( ! in_array( $slug, $new_actionable, true ) ) {
				$new_actionable[] = $slug;
			}

			if ( ! $is_paid && ! in_array( $slug, $new_excluded, true ) ) {
				$new_excluded[] = $slug;
			}
		}

		$this->save( self::ACTIONABLE_OPTION, $actionable, $new_actionable );
		$this->save( self::EXCLUDED_OPTION, $excluded, $new_excluded );
	}

	/**
	 * Saves an option only when its value changed, so an untouched default stays unsaved.
	 *
	 * @param string       $option  Option name.
	 * @param list<string> $current Current value.
	 * @param list<string> $value   New value.
	 * @return void
	 */
	private function save( string $option, array $current, array $value ): void {
		if ( $current !== $value ) {
			update_option( $option, $value );
		}
	}

	/**
	 * Current value of an option, or WooCommerce's default when it isn't saved or isn't valid.
	 *
	 * @param string $option Option name.
	 * @return list<string>
	 */
	private function current( string $option ): array {
		return $this->valid_or_default( get_option( $option, null ), $this->default( $option ) );
	}

	/**
	 * WooCommerce's default for an option, including its filter. Mirrors
	 * `Settings::get_default_actionable_order_statuses()` and
	 * `Settings::get_default_excluded_order_statuses()`, which are internal to WooCommerce.
	 *
	 * @param string $option Option name.
	 * @return list<string>
	 */
	private function default( string $option ): array {
		if ( self::ACTIONABLE_OPTION === $option ) {
			$builtin = [ 'processing', 'on-hold' ];

			/** This filter is documented in woocommerce/src/Internal/Admin/Settings.php */
			$filtered = apply_filters( 'woocommerce_analytics_settings_default_actionable_order_statuses', $builtin ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's filter.
		} else {
			$builtin = [ 'pending', 'cancelled', 'failed' ];

			/** This filter is documented in woocommerce/src/Internal/Admin/Settings.php */
			$filtered = apply_filters( 'woocommerce_analytics_settings_default_excluded_order_statuses', $builtin ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's filter.
		}

		return $this->valid_or_default( $filtered, $builtin );
	}

	/**
	 * Mirrors WooCommerce's `Settings::get_valid_order_statuses_or_default()`: a non-array is
	 * invalid, an empty array is a deliberate empty selection, and non-string or blank entries
	 * are dropped (all of them dropped means invalid).
	 *
	 * @param mixed        $value    Value to check.
	 * @param list<string> $fallback Value used when it isn't valid.
	 * @return list<string>
	 */
	private function valid_or_default( mixed $value, array $fallback ): array {
		if ( ! is_array( $value ) ) {
			return $fallback;
		}

		if ( [] === $value ) {
			return [];
		}

		$statuses = [];
		foreach ( $value as $status ) {
			if ( is_string( $status ) && '' !== trim( $status ) ) {
				$statuses[] = trim( $status );
			}
		}

		return [] === $statuses ? $fallback : $statuses;
	}

	/**
	 * Paid flags by slug from a raw statuses option value. Rows without a slug are skipped.
	 *
	 * @param mixed $value Option value.
	 * @return array<string, bool>
	 */
	private function statuses( mixed $value ): array {
		if ( ! is_array( $value ) || ! isset( $value['statuses'] ) || ! is_array( $value['statuses'] ) ) {
			return [];
		}

		$statuses = [];
		foreach ( $value['statuses'] as $item ) {
			if ( is_array( $item ) && isset( $item['slug'] ) && is_string( $item['slug'] ) && '' !== $item['slug'] ) {
				$statuses[ $item['slug'] ] = (bool) ( $item['is_paid'] ?? false );
			}
		}

		return $statuses;
	}
}
