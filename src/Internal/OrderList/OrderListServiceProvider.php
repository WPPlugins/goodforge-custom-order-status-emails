<?php
/**
 * Order list service provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\OrderList;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Conditional;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;

/**
 * Custom status badges and bulk actions on the order screens (HPOS and legacy). Admin only.
 */
final class OrderListServiceProvider implements ServiceProvider, Conditional {

	/**
	 * {@inheritDoc}
	 */
	public static function is_needed(): bool {
		return is_admin();
	}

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
			BadgeStyles::class,
			BulkActions::class,
		];
	}
}
