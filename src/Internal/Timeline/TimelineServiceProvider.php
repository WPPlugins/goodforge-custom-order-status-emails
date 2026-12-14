<?php
/**
 * Timeline service provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Timeline;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;

/**
 * Order status timeline: the history recorder (every request, because statuses change in
 * checkout, REST and cron too) and the admin-only meta box.
 */
final class TimelineServiceProvider implements ServiceProvider {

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
			StatusHistory::class,
			TimelineMetaBox::class,
		];
	}
}
