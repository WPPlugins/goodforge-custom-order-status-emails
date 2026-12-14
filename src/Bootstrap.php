<?php
/**
 * Plugin bootstrap.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails;

use GoodForge\CustomOrderStatusEmails\Api\Api;
use GoodForge\CustomOrderStatusEmails\Api\Hooks;
use GoodForge\CustomOrderStatusEmails\Internal\Admin\AdminServiceProvider;
use GoodForge\CustomOrderStatusEmails\Internal\Analytics\AnalyticsServiceProvider;
use GoodForge\CustomOrderStatusEmails\Internal\Emails\EmailsServiceProvider;
use GoodForge\CustomOrderStatusEmails\Internal\Lifecycle\LifecycleServiceProvider;
use GoodForge\CustomOrderStatusEmails\Internal\OrderList\OrderListServiceProvider;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusesServiceProvider;
use GoodForge\CustomOrderStatusEmails\Internal\Timeline\TimelineServiceProvider;
use GoodForge\CustomOrderStatusEmails\Internal\WooCommerce\CompatibilityServiceProvider;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\Kernel;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements\WordPressRequirement;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce\WooCommerceRequirement;

/**
 * Wires the plugin. Every provider the plugin runs is listed here, in boot order (ADR 0003).
 */
final class Bootstrap {

	public const SLUG            = 'goodforge-custom-order-status-emails';
	public const SHORT_CODE      = 'cose';
	public const MIN_WORDPRESS   = '7.0';
	public const MIN_WOOCOMMERCE = '10.0';
	private const PLUGIN_NAME    = 'GoodForge Custom Order Status and Emails for WooCommerce';
	private const PROVIDERS      = [
		CompatibilityServiceProvider::class,
		LifecycleServiceProvider::class,
		StatusesServiceProvider::class,
		Internal\Transitions\TransitionsServiceProvider::class,
		EmailsServiceProvider::class,
		OrderListServiceProvider::class,
		TimelineServiceProvider::class,
		AnalyticsServiceProvider::class,
		AdminServiceProvider::class,
	];

	/**
	 * Builds the plugin context. Also used by uninstall.php, which runs without the kernel.
	 *
	 * @param string $file    Main plugin file.
	 * @param string $version Plugin version.
	 * @return PluginContext
	 */
	public static function context( string $file, string $version ): PluginContext {
		return new PluginContext(
			file: $file,
			version: $version,
			slug: self::SLUG,
			short_code: self::SHORT_CODE,
			root_namespace: __NAMESPACE__,
			name: self::PLUGIN_NAME,
		);
	}

	/**
	 * Boots the plugin on `plugins_loaded`.
	 *
	 * @param string $file    Main plugin file.
	 * @param string $version Plugin version.
	 * @return void
	 */
	public static function run( string $file, string $version ): void {
		$context = self::context( $file, $version );

		$kernel = new Kernel(
			$context,
			self::PROVIDERS,
			[
				new WordPressRequirement( self::MIN_WORDPRESS ),
				WooCommerceRequirement::minimum( self::MIN_WOOCOMMERCE ),
			]
		);

		$kernel->on_booted(
			static function () use ( $version ): void {
				/**
				 * Fires once the free plugin has booted. The Pro add-on starts here.
				 *
				 * @param Api $api Public API of the free plugin.
				 */
				do_action( Hooks::LOADED, new Api( $version ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed constant from Api\Hooks.
			}
		);

		$kernel->run();
	}
}
