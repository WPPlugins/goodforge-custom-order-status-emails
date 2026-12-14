<?php
/**
 * Automatic transitions service provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Transitions;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;

/**
 * Time-based automatic status transitions (F3). Needed in every request: status changes and
 * Action Scheduler actions happen on the front end, in the admin and in cron alike.
 */
final class TransitionsServiceProvider implements ServiceProvider {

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
			RuleWatcher::class,
			TransitionScheduler::class,
			TransitionRunner::class,
			ExistingOrdersJob::class,
		];
	}
}
