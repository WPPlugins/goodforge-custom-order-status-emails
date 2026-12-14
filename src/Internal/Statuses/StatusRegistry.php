<?php
/**
 * Read access to custom order statuses.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

/**
 * Read-only view of the custom statuses. Writes go through StatusStore.
 */
final class StatusRegistry {

	/**
	 * Creates the registry.
	 *
	 * @param StatusStore $store Status store.
	 */
	public function __construct( private readonly StatusStore $store ) {
	}

	/**
	 * Every custom status, in stored order.
	 *
	 * @return list<Status>
	 */
	public function all(): array {
		return $this->store->statuses();
	}

	/**
	 * One custom status by its unprefixed slug.
	 *
	 * @param string $slug Unprefixed slug, for example `in-production`.
	 * @return Status|null
	 */
	public function get( string $slug ): ?Status {
		foreach ( $this->all() as $status ) {
			if ( $status->slug === $slug ) {
				return $status;
			}
		}

		return null;
	}

	/**
	 * Unprefixed slugs of every custom status.
	 *
	 * @return list<string>
	 */
	public function slugs(): array {
		return array_map( static fn ( Status $status ): string => $status->slug, $this->all() );
	}

	/**
	 * Unprefixed slugs of the custom statuses that count as paid.
	 *
	 * @return list<string>
	 */
	public function paid_slugs(): array {
		$paid = array_filter( $this->all(), static fn ( Status $status ): bool => $status->is_paid );

		return array_values( array_map( static fn ( Status $status ): string => $status->slug, $paid ) );
	}
}
