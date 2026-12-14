<?php
/**
 * Migration contract.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Lifecycle;

/**
 * One data migration, run by `LifecycleManager` when upgrading past its version (ADR 0011).
 */
interface Migration {

	/**
	 * Plugin release that introduced the migration, as a semantic version, for example `1.2.0`.
	 *
	 * @return string
	 */
	public function version(): string;

	/**
	 * Runs one step of the migration. Must be safe to call again after a partial run.
	 *
	 * @return bool True when the migration is complete, false to be called again later in a background job.
	 */
	public function run(): bool;
}
