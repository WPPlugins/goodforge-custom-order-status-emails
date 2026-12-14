<?php
/**
 * Requirements checker.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements;

/**
 * Runs a list of requirements and collects the unmet ones.
 */
final class RequirementsChecker {

	/**
	 * Creates the checker.
	 *
	 * @param list<Requirement> $requirements Requirements to check.
	 */
	public function __construct( private readonly array $requirements ) {
	}

	/**
	 * Returns the requirements that aren't met.
	 *
	 * @return list<Requirement>
	 */
	public function failures(): array {
		return array_values(
			array_filter(
				$this->requirements,
				static fn ( Requirement $requirement ): bool => ! $requirement->is_met()
			)
		);
	}
}
