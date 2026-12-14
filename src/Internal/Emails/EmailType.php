<?php
/**
 * Status email type.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Emails;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Who a status email goes to. Each custom status has one email of each type.
 *
 * Kept free of WooCommerce classes, so uninstall.php can build email ids while WooCommerce is inactive.
 */
enum EmailType: string {

	case Customer = 'customer';
	case Admin    = 'admin';

	/**
	 * Returns the WooCommerce email id for a status, for example `goodforge_cose_customer_in_production`.
	 *
	 * WooCommerce stores the email's settings in `woocommerce_<id>_settings`.
	 *
	 * @param PluginContext $context Plugin context.
	 * @param string        $slug    Unprefixed status slug, for example `in-production`.
	 * @return non-falsy-string
	 */
	public function email_id( PluginContext $context, string $slug ): string {
		return $context->prefixed( $this->value . '_' . str_replace( '-', '_', $slug ) );
	}
}
