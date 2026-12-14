<?php
/**
 * Conditional contract.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container;

/**
 * A provider or service that is only needed in some requests (for example admin-only).
 *
 * The check is static so the kernel can skip the class without constructing it.
 */
interface Conditional {

	/**
	 * Whether the class is needed in the current request.
	 *
	 * @return bool
	 */
	public static function is_needed(): bool;
}
