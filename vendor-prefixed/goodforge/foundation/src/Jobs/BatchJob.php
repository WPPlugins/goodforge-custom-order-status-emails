<?php
/**
 * Batch job base class.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\Logger;
use Throwable;

/**
 * A job that processes work in small batches, one Action Scheduler action per batch (ADR 0010).
 *
 * Each action receives a cursor array, processes one batch and enqueues the next action with the
 * cursor it returns, until `process_batch()` returns null. Nothing runs for long in one request.
 *
 * The next batch is enqueued with `$unique = false`: Action Scheduler treats an in-progress action
 * with the same hook, group and args as a duplicate, so a batch that returns its own cursor (for
 * example "the next 200 unprocessed rows") couldn't re-enqueue itself otherwise. Only `start()`
 * uses uniqueness, and it also refuses to start while any batch of the job is pending or running.
 */
abstract class BatchJob implements Hookable {

	/**
	 * Creates the job.
	 *
	 * @param PluginContext $context Plugin context.
	 * @param JobQueue      $queue   Job queue.
	 * @param Logger        $logger  Logger.
	 */
	public function __construct(
		protected readonly PluginContext $context,
		protected readonly JobQueue $queue,
		protected readonly Logger $logger,
	) {
	}

	/**
	 * Job name, used for the hook `goodforge_<short>_<name>`. 1-60 lowercase letters, digits or underscores.
	 *
	 * @return string
	 */
	abstract public function name(): string;

	/**
	 * Processes one batch. Must be idempotent: a retried batch must not repeat side effects.
	 *
	 * @param array<array-key, mixed> $cursor     Cursor of this batch, `[]` for the first one.
	 * @param int                     $batch_size Maximum number of items to process.
	 * @return array<array-key, mixed>|null The next cursor, or null when the job is done.
	 */
	abstract protected function process_batch( array $cursor, int $batch_size ): ?array;

	/**
	 * Maximum number of items per batch.
	 *
	 * @return int
	 */
	public function batch_size(): int {
		return 200;
	}

	/**
	 * Registers the Action Scheduler callback.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( $this->queue->hook( $this->name() ), [ $this, 'run' ], 10, 1 );
	}

	/**
	 * Enqueues the first batch, unless a batch of this job is already pending or running.
	 *
	 * @param array<array-key, mixed> $cursor Starting cursor.
	 * @return void
	 */
	public function start( array $cursor = [] ): void {
		if ( $this->queue->is_scheduled( $this->name() ) ) {
			return;
		}

		$this->queue->enqueue( $this->name(), [ $cursor ], true );
	}

	/**
	 * Action Scheduler callback: processes one batch and enqueues the next one.
	 *
	 * Errors are logged and rethrown, so Action Scheduler marks the action as failed.
	 *
	 * @param mixed $cursor Cursor stored with the action. Anything but an array counts as `[]`.
	 * @return void
	 *
	 * @throws Throwable When the batch fails.
	 */
	public function run( mixed $cursor ): void {
		$cursor = is_array( $cursor ) ? $cursor : [];

		try {
			$next = $this->process_batch( $cursor, max( 1, $this->batch_size() ) );

			if ( null === $next ) {
				return;
			}

			if ( 0 === $this->queue->enqueue( $this->name(), [ $next ], false ) ) {
				$this->logger->error( sprintf( 'Batch job "%s" could not enqueue its next batch.', $this->name() ), [ 'cursor' => $next ] );
			}
		} catch ( Throwable $error ) {
			$this->logger->error(
				sprintf( 'Batch job "%s" failed: %s', $this->name(), $error->getMessage() ),
				[
					'cursor'    => $cursor,
					'exception' => $error,
				]
			);

			throw $error;
		}
	}
}
