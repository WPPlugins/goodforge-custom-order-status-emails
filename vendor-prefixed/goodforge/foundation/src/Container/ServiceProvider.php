<?php
/**
 * Service provider contract.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container;

/**
 * Groups the bindings and hooked services of one feature area (a module, ADR 0003).
 *
 * Providers are constructed without arguments. Implement Conditional to skip the
 * whole provider in requests where it isn't needed.
 */
interface ServiceProvider {

	/**
	 * Adds bindings that can't be autowired (factories, interface bindings).
	 *
	 * @param Container $container The plugin's container.
	 * @return void
	 */
	public function register( Container $container ): void;

	/**
	 * Lists the services whose hooks must be registered on boot.
	 *
	 * @return list<class-string<Hookable>>
	 */
	public function hookables(): array;
}
