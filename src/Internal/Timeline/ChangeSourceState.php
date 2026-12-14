<?php
/**
 * Request-scoped holder of the current change source.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Timeline;

/**
 * Holds the source of the status change in progress. Enums can't have state, so ChangeSource
 * keeps it here. Use ChangeSource::run() and ChangeSource::current(), not this class.
 *
 * @internal
 */
final class ChangeSourceState {

	/**
	 * Source of the change in progress, or null.
	 *
	 * @var ChangeSource|null
	 */
	private static ?ChangeSource $current = null;

	/**
	 * Returns the current source.
	 *
	 * @return ChangeSource|null
	 */
	public static function get(): ?ChangeSource {
		return self::$current;
	}

	/**
	 * Sets the current source.
	 *
	 * @param ChangeSource|null $source Source, or null for none.
	 * @return void
	 */
	public static function set( ?ChangeSource $source ): void {
		self::$current = $source;
	}
}
