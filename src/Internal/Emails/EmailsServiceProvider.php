<?php
/**
 * Emails service provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Emails;

use GoodForge\CustomOrderStatusEmails\Internal\Rest\TestEmailController;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;

/**
 * Status emails: one customer and one admin WooCommerce email per custom status, and the test email route.
 * Needed in every request, because order status changes (and so emails) can happen anywhere.
 */
final class EmailsServiceProvider implements ServiceProvider {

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
			EmailRegistrar::class,
			EmailPreviewSelector::class,
			TestEmailController::class,
		];
	}
}
