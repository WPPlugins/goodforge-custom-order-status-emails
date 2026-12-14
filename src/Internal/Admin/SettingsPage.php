<?php
/**
 * Settings page.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Admin;

use GoodForge\CustomOrderStatusEmails\Api\Hooks;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\OrderStatuses;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusIcons;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Admin\AdminPage;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Conditional;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * WooCommerce > Order Statuses: the plugin's React settings screen (ADR 0008).
 */
final class SettingsPage extends AdminPage implements Conditional {

	public const CAPABILITY = 'manage_woocommerce';

	/**
	 * Pro product page. Empty until https://plugins.aj-ua.com/custom-order-status-emails/ is live (owner tasks B2, B8, ADR 0022): the Pro tab then shows no link.
	 */
	private const PRO_URL = '';

	/**
	 * {@inheritDoc}
	 */
	public static function is_needed(): bool {
		return is_admin();
	}

	/**
	 * {@inheritDoc}
	 */
	protected function parent_slug(): string {
		return 'woocommerce';
	}

	/**
	 * {@inheritDoc}
	 */
	protected function page_title(): string {
		return __( 'Order Statuses', 'goodforge-custom-order-status-emails' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function menu_title(): string {
		return __( 'Order Statuses', 'goodforge-custom-order-status-emails' );
	}

	/**
	 * {@inheritDoc}
	 */
	protected function capability(): string {
		return self::CAPABILITY;
	}

	/**
	 * Enqueues the app on this page only, then lets add-ons enqueue their scripts for it.
	 *
	 * The app mounts on DOM ready, so add-on scripts that filter its tabs run first,
	 * whatever their place in the page.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_assets( string $hook_suffix ): void {
		parent::enqueue_assets( $hook_suffix );

		if ( '' === $this->screen_id() || $hook_suffix !== $this->screen_id() ) {
			return;
		}

		do_action( Hooks::ADMIN_ENQUEUE ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed constant from Api\Hooks.
	}

	/**
	 * {@inheritDoc}
	 */
	protected function config(): array {
		return [
			'restPath'           => '/' . PluginContext::REST_NAMESPACE . '/' . $this->context->rest_base( 'settings' ),
			'statusesPath'       => '/' . PluginContext::REST_NAMESPACE . '/' . $this->context->rest_base( 'statuses' ),
			'icons'              => StatusIcons::names(),
			'orderStatuses'      => (object) OrderStatuses::labels(),
			'testEmailRecipient' => wp_get_current_user()->user_email,
			'emailSettingsUrl'   => admin_url( 'admin.php?page=wc-settings&tab=email&section=' ),
			'emailIdPrefix'      => $this->context->prefixed( '' ),
			'isProActive'        => (bool) apply_filters( Hooks::PRO_ACTIVE, false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed constant from Api\Hooks.
			'proUrl'             => self::PRO_URL,
		];
	}
}
