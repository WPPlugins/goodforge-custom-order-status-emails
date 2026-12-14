<?php
/**
 * Hookable contract.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container;

/**
 * A service that registers its own WordPress actions and filters.
 */
interface Hookable {

	/**
	 * Registers the service's actions and filters.
	 *
	 * @return void
	 */
	public function register_hooks(): void;
}
