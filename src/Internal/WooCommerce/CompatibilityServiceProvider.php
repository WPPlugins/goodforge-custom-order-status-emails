<?php
/**
 * WooCommerce compatibility provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\WooCommerce;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\LogSink;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce\Compatibility;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce\SystemStatus;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce\WooCommerceLogSink;

/**
 * WooCommerce integration: HPOS and block-checkout compatibility, logging into WooCommerce and the
 * system status report section (ADR 0014).
 */
final class CompatibilityServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 *
	 * @param Container $container The plugin's container.
	 * @return void
	 */
	public function register( Container $container ): void {
		// Plugin logs go to WooCommerce > Status > Logs (ADR 0014).
		$container->set( LogSink::class, new WooCommerceLogSink() );

		// Plugin section of WooCommerce > Status > System status (ADR 0009, 0014).
		$container->set(
			SystemStatus::class,
			static fn ( Container $c ): SystemStatus => new SystemStatus(
				$c->get( PluginContext::class ),
				$c->get( SystemStatusRows::class )->rows( ... )
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function hookables(): array {
		return [ Compatibility::class, SystemStatus::class ];
	}
}
