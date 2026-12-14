<?php
/**
 * Analytics service provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Analytics;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;

/**
 * WooCommerce Analytics defaults for created and deleted statuses. Needed in every request,
 * because statuses are saved through the REST API, which isn't an admin request.
 */
final class AnalyticsServiceProvider implements ServiceProvider {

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
		return [ AnalyticsDefaults::class ];
	}
}
