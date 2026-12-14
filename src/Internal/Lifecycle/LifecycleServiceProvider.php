<?php
/**
 * Lifecycle service provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Lifecycle;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Jobs\JobQueue;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Lifecycle\LifecycleManager;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\Logger;

/**
 * Version tracking and data migrations (ADR 0011).
 *
 * Migrations are listed here in release order, for example `new Migration_0_3_0()`.
 * A fresh install needs no setup yet: statuses start empty and settings use their defaults.
 */
final class LifecycleServiceProvider implements ServiceProvider {

	/**
	 * {@inheritDoc}
	 *
	 * @param Container $container The plugin's container.
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->set(
			LifecycleManager::class,
			static fn ( Container $c ): LifecycleManager => new LifecycleManager(
				$c->get( PluginContext::class ),
				$c->get( JobQueue::class ),
				$c->get( Logger::class ),
				[]
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function hookables(): array {
		return [ LifecycleManager::class ];
	}
}
