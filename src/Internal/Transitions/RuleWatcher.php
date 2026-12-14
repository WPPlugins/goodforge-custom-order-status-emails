<?php
/**
 * Notices new and changed transition rules.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Transitions;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\Status;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusStore;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;

/**
 * Compares the stored statuses before and after each save. For every status whose rule was
 * added, or whose target or days changed, starts ExistingOrdersJob for the orders already in it.
 * Removed rules need nothing: TransitionRunner checks the rule when an action runs.
 */
final class RuleWatcher implements Hookable {

	/**
	 * Creates the watcher.
	 *
	 * @param StatusStore       $store Status store, for its option name.
	 * @param ExistingOrdersJob $job   Schedules the orders already in a status.
	 */
	public function __construct(
		private readonly StatusStore $store,
		private readonly ExistingOrdersJob $job,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		$option = $this->store->name();
		add_action( 'add_option_' . $option, [ $this, 'on_added' ], 10, 2 );
		add_action( 'update_option_' . $option, [ $this, 'on_updated' ], 10, 2 );
	}

	/**
	 * Handles the first save of the statuses.
	 *
	 * @param string $option Option name.
	 * @param mixed  $value  Saved value.
	 * @return void
	 */
	public function on_added( string $option, mixed $value ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed -- Signature of add_option_{$option}.
		$this->compare( [], $value );
	}

	/**
	 * Handles later saves.
	 *
	 * @param mixed $old_value Previous value.
	 * @param mixed $value     Saved value.
	 * @return void
	 */
	public function on_updated( mixed $old_value, mixed $value ): void {
		$this->compare( $old_value, $value );
	}

	/**
	 * Starts the job for every new or changed rule.
	 *
	 * @param mixed $old_value Previous option value.
	 * @param mixed $value     New option value.
	 * @return void
	 */
	private function compare( mixed $old_value, mixed $value ): void {
		$before = self::signatures( $old_value );

		foreach ( self::signatures( $value ) as $slug => $signature ) {
			if ( null !== $signature && ( $before[ $slug ] ?? null ) !== $signature ) {
				$this->job->start_for( $slug );
			}
		}
	}

	/**
	 * Rule signatures by slug, from a stored option value.
	 *
	 * @param mixed $value Option value.
	 * @return array<string, string|null>
	 */
	private static function signatures( mixed $value ): array {
		$items = is_array( $value ) && isset( $value['statuses'] ) && is_array( $value['statuses'] ) ? $value['statuses'] : [];

		$signatures = [];
		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$status = Status::from_array( $item );
			if ( '' !== $status->slug ) {
				$signatures[ $status->slug ] = $status->rule_signature();
			}
		}

		return $signatures;
	}
}
