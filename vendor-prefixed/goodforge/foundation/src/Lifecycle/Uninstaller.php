<?php
/**
 * Uninstall routine.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Lifecycle;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use InvalidArgumentException;

/**
 * Removes everything the plugin stored, called from the plugin's `uninstall.php` (ADR 0011).
 *
 * Deletes options named `goodforge_<short>_*`, transients `goodforge_<short>_*` with their
 * timeouts, the given `{$wpdb->prefix}goodforge_<short>_*` tables, the given `goodforge_<short>_*`
 * user meta keys of every user (for example `ReviewRequest::meta_keys()`) and the pending actions
 * of the `goodforge-<short>` Action Scheduler group.
 *
 * Single site only: on multisite it cleans the current site's tables. Network-wide cleanup
 * (looping over sites, site options) isn't handled.
 */
final class Uninstaller {

	/**
	 * Creates the uninstaller.
	 *
	 * @param PluginContext $context Plugin context.
	 */
	public function __construct( private readonly PluginContext $context ) {
	}

	/**
	 * Removes the plugin's data, unless the site chose to keep it.
	 *
	 * @param bool         $keep_data Value of the "keep data on uninstall" setting.
	 * @param list<string> $tables    Unprefixed table suffixes, for example `log` for `wp_goodforge_cose_log`.
	 * @param list<string> $user_meta Full user meta keys to delete for all users. Each must start with the plugin prefix.
	 * @return void
	 *
	 * @throws InvalidArgumentException When a table suffix isn't lowercase letters, digits or underscores,
	 *                                  or a user meta key doesn't start with the plugin prefix.
	 */
	public function uninstall( bool $keep_data, array $tables = [], array $user_meta = [] ): void {
		if ( $keep_data ) {
			return;
		}

		foreach ( $tables as $suffix ) {
			if ( 1 !== preg_match( '/^[a-z0-9_]+$/', $suffix ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer error message, never rendered as HTML.
				throw new InvalidArgumentException( sprintf( 'Invalid table suffix "%s".', $suffix ) );
			}
		}

		foreach ( $user_meta as $key ) {
			if ( ! str_starts_with( $key, $this->context->prefix ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer error message, never rendered as HTML.
				throw new InvalidArgumentException( sprintf( 'User meta key "%s" lacks the plugin prefix.', $key ) );
			}
		}

		$this->delete_transients();
		$this->delete_options();
		$this->delete_user_meta( $user_meta );
		$this->drop_tables( $tables );
		$this->cancel_jobs();
	}

	/**
	 * Deletes transients with the plugin prefix and their timeouts.
	 *
	 * @return void
	 */
	private function delete_transients(): void {
		$value_prefix   = '_transient_' . $this->context->prefix;
		$timeout_prefix = '_transient_timeout_' . $this->context->prefix;
		$names          = $this->option_names_like( [ $value_prefix, $timeout_prefix ] );

		foreach ( $names as $name ) {
			if ( str_starts_with( $name, $timeout_prefix ) ) {
				// delete_transient() keeps an orphaned timeout when the value is already gone.
				delete_option( $name );
				continue;
			}

			delete_transient( substr( $name, strlen( '_transient_' ) ) );
		}
	}

	/**
	 * Deletes options with the plugin prefix.
	 *
	 * @return void
	 */
	private function delete_options(): void {
		foreach ( $this->option_names_like( [ $this->context->prefix ] ) as $name ) {
			delete_option( $name );
		}
	}

	/**
	 * Deletes user meta keys for all users.
	 *
	 * @param list<string> $keys Validated, prefixed meta keys.
	 * @return void
	 */
	private function delete_user_meta( array $keys ): void {
		foreach ( $keys as $key ) {
			delete_metadata( 'user', 0, $key, '', true );
		}
	}

	/**
	 * Drops the plugin's tables.
	 *
	 * @param list<string> $tables Validated table suffixes.
	 * @return void
	 */
	private function drop_tables( array $tables ): void {
		global $wpdb;

		foreach ( $tables as $suffix ) {
			$table = esc_sql( $wpdb->prefix . $this->context->prefixed( $suffix ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Uninstall drops our own table. Identifiers can't be prepared: the suffix is validated and the name escaped.
			$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" );
		}
	}

	/**
	 * Cancels the pending actions of the plugin's Action Scheduler group, when Action Scheduler is loaded.
	 *
	 * @return void
	 */
	private function cancel_jobs(): void {
		if ( ! class_exists( 'ActionScheduler' ) || ! is_callable( [ 'ActionScheduler', 'store' ] ) ) {
			return;
		}

		$store = call_user_func( [ 'ActionScheduler', 'store' ] );
		if ( is_object( $store ) && method_exists( $store, 'cancel_actions_by_group' ) ) {
			$store->cancel_actions_by_group( $this->context->job_group() );
		}
	}

	/**
	 * Names of options that start with any of the given prefixes, in one prepared query.
	 *
	 * @param list<string> $prefixes Literal prefixes. LIKE wildcards in them are escaped.
	 * @return list<string> Option names, or none when the query fails.
	 */
	private function option_names_like( array $prefixes ): array {
		global $wpdb;

		if ( [] === $prefixes ) {
			return [];
		}

		$where    = implode( ' OR ', array_fill( 0, count( $prefixes ), 'option_name LIKE %s' ) );
		$patterns = array_map( static fn ( string $prefix ): string => $wpdb->esc_like( $prefix ) . '%', $prefixes );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- One-off uninstall lookup by name prefix, which the options API can't do. $where only holds placeholders.
		$names = $wpdb->get_col(
			$wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE {$where}", $patterns )
		);
		// phpcs:enable

		if ( '' !== $wpdb->last_error ) {
			return [];
		}

		return array_values( array_filter( array_map( 'strval', $names ), static fn ( string $name ): bool => '' !== $name ) );
	}
}
