<?php
/**
 * Requirement contract.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements;

/**
 * One runtime requirement of a plugin (ADR 0001).
 */
interface Requirement {

	/**
	 * Whether the requirement is met on this site.
	 *
	 * @return bool
	 */
	public function is_met(): bool;

	/**
	 * Translated, plain-text explanation of what is missing. Only called after `init`.
	 *
	 * @return string
	 */
	public function message(): string;
}
