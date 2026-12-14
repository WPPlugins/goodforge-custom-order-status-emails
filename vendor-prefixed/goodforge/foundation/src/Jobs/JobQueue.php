<?php
/**
 * Action Scheduler wrapper.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\Logger;
use InvalidArgumentException;

/**
 * Schedules plugin jobs on Action Scheduler with fixed hook names and group (ADR 0010).
 *
 * Hooks are `goodforge_<short>_<job>` and the group is `goodforge-<short>`. When Action Scheduler
 * isn't loaded, every method logs an error and returns 0 or false instead of failing. Call the
 * scheduling methods on or after `init`, when Action Scheduler is initialized.
 *
 * Action Scheduler 4.1.0 semantics this class relies on (checked against `functions.php` and
 * `ActionScheduler_DBStore`):
 *
 * - `$unique = true` skips the insert when an action with the same hook, the same group and the
 *   same JSON-encoded args already exists with status pending **or in-progress**. The schedule date
 *   doesn't count. When the insert is skipped, the `as_*` function returns 0.
 * - Because in-progress actions count, an action can't re-enqueue itself with the same args and
 *   `$unique = true` from inside its own callback: the insert is skipped. Self-requeueing code
 *   (`BatchJob`, `LifecycleManager::run_queued()`) passes `$unique = false`.
 * - `as_unschedule_all_actions( $hook, [], $group )` with a non-empty group does NOT mean "any
 *   args": it only cancels actions whose args are exactly `[]`. "Any args" needs an empty group
 *   (`cancel_actions_by_hook()`) or a null args filter. `cancel()` handles both cases.
 * - Cancelling (by hook, args or group) only affects pending actions. In-progress actions finish.
 */
final class JobQueue {

	/**
	 * Creates the queue.
	 *
	 * @param PluginContext $context Plugin context.
	 * @param Logger        $logger  Logger.
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly Logger $logger,
	) {
	}

	/**
	 * Action Scheduler group of the plugin.
	 *
	 * @return string For example `goodforge-cose`.
	 */
	public function group(): string {
		return $this->context->job_group();
	}

	/**
	 * Full hook name of a job.
	 *
	 * @param string $job Job name: 1-60 lowercase letters, digits or underscores.
	 * @return string For example `goodforge_cose_auto_transition`.
	 *
	 * @throws InvalidArgumentException When the job name is malformed.
	 */
	public function hook( string $job ): string {
		if ( 1 !== preg_match( '/^[a-z0-9_]{1,60}$/', $job ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer error message, never rendered as HTML.
			throw new InvalidArgumentException( sprintf( 'Invalid job name "%s": use 1-60 lowercase letters, digits or underscores.', $job ) );
		}

		return $this->context->prefixed( $job );
	}

	/**
	 * Enqueues a job to run as soon as possible.
	 *
	 * @param string            $job      Job name.
	 * @param array<int, mixed> $args     Positional arguments passed to the hook callback.
	 * @param bool              $unique   Skip when the same job with the same args is pending or running.
	 * @param int               $priority Action Scheduler priority, 0-255, lower runs first.
	 * @return int Action ID, or 0 when skipped as a duplicate or when Action Scheduler is missing.
	 */
	public function enqueue( string $job, array $args = [], bool $unique = true, int $priority = 10 ): int {
		$hook = $this->hook( $job );

		if ( ! function_exists( 'as_enqueue_async_action' ) ) {
			$this->unavailable( __FUNCTION__, $hook );
			return 0;
		}

		return $this->action_id( as_enqueue_async_action( $hook, $args, $this->group(), $unique, $priority ) );
	}

	/**
	 * Schedules a job to run once at a given time.
	 *
	 * @param int               $timestamp Unix timestamp (UTC).
	 * @param string            $job       Job name.
	 * @param array<int, mixed> $args      Positional arguments passed to the hook callback.
	 * @param bool              $unique    Skip when the same job with the same args is pending or running.
	 * @return int Action ID, or 0 when skipped as a duplicate or when Action Scheduler is missing.
	 */
	public function schedule_once( int $timestamp, string $job, array $args = [], bool $unique = true ): int {
		$hook = $this->hook( $job );

		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			$this->unavailable( __FUNCTION__, $hook );
			return 0;
		}

		return $this->action_id( as_schedule_single_action( $timestamp, $hook, $args, $this->group(), $unique ) );
	}

	/**
	 * Schedules a job to repeat at a fixed interval.
	 *
	 * @param int               $timestamp Unix timestamp (UTC) of the first run.
	 * @param int               $interval  Seconds between runs.
	 * @param string            $job       Job name.
	 * @param array<int, mixed> $args      Positional arguments passed to the hook callback.
	 * @param bool              $unique    Skip when the same job with the same args is pending or running.
	 * @return int Action ID, or 0 when skipped as a duplicate or when Action Scheduler is missing.
	 */
	public function schedule_recurring( int $timestamp, int $interval, string $job, array $args = [], bool $unique = true ): int {
		$hook = $this->hook( $job );

		if ( ! function_exists( 'as_schedule_recurring_action' ) ) {
			$this->unavailable( __FUNCTION__, $hook );
			return 0;
		}

		return $this->action_id( as_schedule_recurring_action( $timestamp, $interval, $hook, $args, $this->group(), $unique ) );
	}

	/**
	 * Whether a job is pending or running.
	 *
	 * @param string                 $job  Job name.
	 * @param array<int, mixed>|null $args Exact args to match, or null for any args.
	 * @return bool
	 */
	public function is_scheduled( string $job, ?array $args = null ): bool {
		$hook = $this->hook( $job );

		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			$this->unavailable( __FUNCTION__, $hook );
			return false;
		}

		return (bool) as_has_scheduled_action( $hook, $args, $this->group() );
	}

	/**
	 * Cancels the pending actions of a job.
	 *
	 * With null args every pending action of the hook is cancelled. Action Scheduler then filters by
	 * hook only, not by group, which is equivalent because the hook name carries the plugin prefix.
	 * With an array (including `[]`), only actions with exactly those args in our group are cancelled.
	 *
	 * @param string                 $job  Job name.
	 * @param array<int, mixed>|null $args Exact args to match, or null for any args.
	 * @return void
	 */
	public function cancel( string $job, ?array $args = null ): void {
		$hook = $this->hook( $job );

		if ( ! function_exists( 'as_unschedule_all_actions' ) ) {
			$this->unavailable( __FUNCTION__, $hook );
			return;
		}

		if ( null === $args ) {
			as_unschedule_all_actions( $hook );
			return;
		}

		as_unschedule_all_actions( $hook, $args, $this->group() );
	}

	/**
	 * Cancels every pending action of the plugin's group, for example on uninstall.
	 *
	 * @return void
	 */
	public function cancel_all(): void {
		if ( ! class_exists( 'ActionScheduler' ) || ! is_callable( [ 'ActionScheduler', 'store' ] ) ) {
			$this->unavailable( __FUNCTION__, $this->group() );
			return;
		}

		$store = call_user_func( [ 'ActionScheduler', 'store' ] );
		if ( ! is_object( $store ) || ! method_exists( $store, 'cancel_actions_by_group' ) ) {
			$this->unavailable( __FUNCTION__, $this->group() );
			return;
		}

		$store->cancel_actions_by_group( $this->group() );
	}

	/**
	 * Normalizes an `as_*` return value to an action ID.
	 *
	 * @param mixed $id Value returned by Action Scheduler.
	 * @return int
	 */
	private function action_id( mixed $id ): int {
		return is_int( $id ) ? $id : 0;
	}

	/**
	 * Logs that Action Scheduler isn't available.
	 *
	 * @param string $method Calling method.
	 * @param string $target Hook or group the call was for.
	 * @return void
	 */
	private function unavailable( string $method, string $target ): void {
		$this->logger->error( sprintf( 'JobQueue::%s() skipped for "%s": Action Scheduler is not loaded.', $method, $target ) );
	}
}
