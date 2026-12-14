<?php
/**
 * Install and upgrade runner.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Lifecycle;

use Closure;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs\JobQueue;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\Logger;
use Throwable;

/**
 * Runs the fresh-install routine and pending data migrations on `init` (ADR 0011).
 *
 * Options, all prefixed `goodforge_<short>_`:
 *
 * - `version`: code version last fully applied (autoloaded).
 * - `db_version`: version of the last completed migration (autoloaded).
 * - `first_version`: version at fresh install (not autoloaded).
 * - `lock`: expiry timestamp of the run lock, 10 minutes (not autoloaded).
 * - `migration_error`: message of the last failure, cleared after a full run (not autoloaded).
 *
 * A migration whose `run()` returns true in one call runs inline. When it returns false, the rest
 * moves to the Action Scheduler job `goodforge_<short>_run_migration`, which calls `run()` once per
 * execution and re-enqueues itself until the migration is done. Failures are logged and stored in
 * `migration_error`. They never reach the front end.
 */
final class LifecycleManager implements Hookable {

	/**
	 * Job name of the background migration runner.
	 */
	public const MIGRATION_JOB = 'run_migration';

	/**
	 * Lock lifetime in seconds.
	 */
	private const LOCK_TTL = 600;

	/**
	 * Migrations sorted by version, oldest first.
	 *
	 * @var list<Migration>
	 */
	private readonly array $migrations;

	/**
	 * Creates the manager.
	 *
	 * @param PluginContext   $context    Plugin context.
	 * @param JobQueue        $queue      Job queue.
	 * @param Logger          $logger     Logger.
	 * @param list<Migration> $migrations Migrations in any order. They're sorted by version.
	 * @param Closure|null    $on_install Fresh-install routine (schema, defaults). Called once, before the version is stored.
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly JobQueue $queue,
		private readonly Logger $logger,
		array $migrations = [],
		private readonly ?Closure $on_install = null,
	) {
		usort(
			$migrations,
			static fn ( Migration $a, Migration $b ): int => version_compare( $a->version(), $b->version() )
		);

		$this->migrations = $migrations;
	}

	/**
	 * Registers the `init` runner and the background migration job.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'init', [ $this, 'maybe_run' ], 5 );
		add_action( $this->queue->hook( self::MIGRATION_JOB ), [ $this, 'run_queued' ] );
	}

	/**
	 * Installs or upgrades when the stored version differs from the code. Runs on `init`.
	 *
	 * @return void
	 */
	public function maybe_run(): void {
		if ( $this->is_up_to_date() ) {
			return;
		}

		$fresh = false === get_option( $this->option( 'version' ) );

		if ( ! $fresh && $this->queue->is_scheduled( self::MIGRATION_JOB ) ) {
			return;
		}

		if ( ! $this->acquire_lock() ) {
			return;
		}

		try {
			if ( $fresh ) {
				$this->install();
			} else {
				$this->run_pending( false );
			}
			$this->release_lock();
		} catch ( Throwable $error ) {
			// Keep the lock: it expires after LOCK_TTL, so a failing migration is retried
			// at most every 10 minutes instead of on every request.
			$this->record_failure( $error );
		}
	}

	/**
	 * Action Scheduler callback: continues the pending migrations.
	 *
	 * Failures are logged, stored and rethrown so Action Scheduler marks the action as failed.
	 * The lock stays in place until it expires, which spaces out retries.
	 *
	 * @return void
	 *
	 * @throws Throwable When a migration fails.
	 */
	public function run_queued(): void {
		if ( false === get_option( $this->option( 'version' ) ) ) {
			return;
		}

		if ( ! $this->acquire_lock() ) {
			return;
		}

		try {
			$this->run_pending( true );
			$this->release_lock();
		} catch ( Throwable $error ) {
			// Keep the lock until it expires (retry backoff), see maybe_run().
			$this->record_failure( $error );
			throw $error;
		}
	}

	/**
	 * Whether the stored version matches the code and no migration is pending.
	 *
	 * @return bool
	 */
	public function is_up_to_date(): bool {
		return get_option( $this->option( 'version' ) ) === $this->context->version && [] === $this->pending_migrations();
	}

	/**
	 * Migrations newer than the stored `db_version`, oldest first.
	 *
	 * @return list<Migration>
	 */
	public function pending_migrations(): array {
		$db_version = get_option( $this->option( 'db_version' ), '0.0.0' );
		if ( ! is_string( $db_version ) || '' === $db_version ) {
			$db_version = '0.0.0';
		}

		return array_values(
			array_filter(
				$this->migrations,
				static fn ( Migration $migration ): bool => version_compare( $migration->version(), $db_version, '>' )
			)
		);
	}

	/**
	 * Fresh install: runs the install routine and records the versions. No migration runs.
	 *
	 * @return void
	 */
	private function install(): void {
		if ( null !== $this->on_install ) {
			( $this->on_install )();
		}

		$last       = [] === $this->migrations ? null : $this->migrations[ array_key_last( $this->migrations ) ];
		$db_version = null === $last ? $this->context->version : $last->version();

		update_option( $this->option( 'first_version' ), $this->context->version, false );
		update_option( $this->option( 'db_version' ), $db_version, true );
		update_option( $this->option( 'version' ), $this->context->version, true );
		delete_option( $this->option( 'migration_error' ) );
	}

	/**
	 * Runs pending migrations in order until one needs another call.
	 *
	 * @param bool $in_job Whether this runs inside the migration job. The job re-enqueues itself
	 *                     without uniqueness, because Action Scheduler counts the running action as a duplicate.
	 * @return void
	 */
	private function run_pending( bool $in_job ): void {
		foreach ( $this->pending_migrations() as $migration ) {
			if ( ! $migration->run() ) {
				$this->queue->enqueue( self::MIGRATION_JOB, [], ! $in_job );
				return;
			}

			update_option( $this->option( 'db_version' ), $migration->version(), true );
		}

		update_option( $this->option( 'version' ), $this->context->version, true );
		delete_option( $this->option( 'migration_error' ) );
	}

	/**
	 * Logs a failure and stores its message for an admin notice.
	 *
	 * @param Throwable $error Failure.
	 * @return void
	 */
	private function record_failure( Throwable $error ): void {
		$this->logger->error(
			sprintf( 'Install or migration failed: %s', $error->getMessage() ),
			[ 'exception' => $error ]
		);

		update_option( $this->option( 'migration_error' ), $error->getMessage(), false );
	}

	/**
	 * Takes the run lock. An expired lock is removed and taken once more.
	 *
	 * @return bool Whether the lock is now held by this request.
	 */
	private function acquire_lock(): bool {
		$name = $this->option( 'lock' );

		if ( add_option( $name, time() + self::LOCK_TTL, '', false ) ) {
			return true;
		}

		$expires = get_option( $name, 0 );
		if ( is_numeric( $expires ) && (int) $expires > time() ) {
			return false;
		}

		delete_option( $name );

		return (bool) add_option( $name, time() + self::LOCK_TTL, '', false );
	}

	/**
	 * Releases the run lock.
	 *
	 * @return void
	 */
	private function release_lock(): void {
		delete_option( $this->option( 'lock' ) );
	}

	/**
	 * Full option name.
	 *
	 * @param string $name Unprefixed name.
	 * @return string
	 */
	private function option( string $name ): string {
		return $this->context->prefixed( $name );
	}
}
