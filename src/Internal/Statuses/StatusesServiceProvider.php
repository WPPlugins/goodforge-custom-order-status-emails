<?php
/**
 * Statuses service provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Statuses;

use GoodForge\CustomOrderStatusEmails\Internal\Rest\StatusesController;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;

/**
 * Custom order statuses: registration with WooCommerce, the public change action, the REST routes
 * and the background job that moves orders before a status is deleted.
 * Needed in every request, because WooCommerce reads order statuses everywhere.
 */
final class StatusesServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 *
	 * @param Container $container The plugin's container.
	 * @return void
	 */
	public function register( Container $container ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Nothing to bind: every service is autowired.
	}

	/**
	 * {@inheritDoc}
	 */
	public function hookables(): array {
		return [
			StatusRegistrar::class,
			StatusChangeNotifier::class,
			StatusesController::class,
			ReassignOrdersJob::class,
		];
	}
}
