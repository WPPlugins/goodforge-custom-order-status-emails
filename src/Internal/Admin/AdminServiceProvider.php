<?php
/**
 * Admin service provider.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Admin;

use GoodForge\CustomOrderStatusEmails\Internal\Settings\SettingsStore;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Admin\Notices;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Admin\ReviewRequest;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Rest\OptionStoreController;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Security\Nonce;

/**
 * Settings screen, its REST route, own-screen notices and the review request.
 *
 * The REST route isn't admin-only (REST requests don't run in wp-admin); the page is,
 * through SettingsPage::is_needed().
 */
final class AdminServiceProvider implements ServiceProvider {

	/**
	 * Where "Leave a review" goes.
	 */
	public const REVIEW_URL = 'https://wordpress.org/support/plugin/goodforge-custom-order-status-emails/reviews/#new-post';

	/**
	 * Installs from this version on can see the review request; earlier installs never do.
	 */
	public const REVIEW_SINCE = '1.0.0';

	/**
	 * {@inheritDoc}
	 *
	 * @param Container $container The plugin's container.
	 * @return void
	 */
	public function register( Container $container ): void {
		$container->set(
			OptionStoreController::class,
			static fn ( Container $c ): OptionStoreController => new OptionStoreController(
				$c->get( PluginContext::class ),
				$c->get( SettingsStore::class ),
				'settings',
				SettingsPage::CAPABILITY
			)
		);

		$container->set(
			ReviewRequest::class,
			static fn ( Container $c ): ReviewRequest => new ReviewRequest(
				$c->get( PluginContext::class ),
				$c->get( Notices::class ),
				$c->get( Nonce::class ),
				self::REVIEW_URL,
				$c->get( ReviewThreshold::class )->reached( ... ),
				self::REVIEW_SINCE,
				SettingsPage::CAPABILITY
			)
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function hookables(): array {
		return [
			Notices::class,
			SettingsPage::class,
			OptionStoreController::class,
			ReviewRequest::class,
		];
	}
}
