<?php
/**
 * Origin of a status change made by the plugin itself.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Timeline;

/**
 * Status changes the plugin makes on its own, so the timeline can say why an order moved.
 *
 * Code that changes a status runs the change inside ChangeSource::run(); the timeline reads
 * ChangeSource::current() when it records the change. Changes made outside run() have no
 * source and are attributed to the current user, or to "system or customer" when there is none.
 */
enum ChangeSource: string {

	case Automatic  = 'automatic';
	case Reassigned = 'reassigned';

	/**
	 * Runs a callback with this source as the current one, then restores the previous source.
	 *
	 * @template T
	 * @param callable(): T $callback Code that changes order statuses.
	 * @return T
	 */
	public function run( callable $callback ): mixed {
		$previous = ChangeSourceState::get();
		ChangeSourceState::set( $this );

		try {
			return $callback();
		} finally {
			ChangeSourceState::set( $previous );
		}
	}

	/**
	 * Source of the change in progress, or null outside run().
	 *
	 * @return ChangeSource|null
	 */
	public static function current(): ?ChangeSource {
		return ChangeSourceState::get();
	}
}
