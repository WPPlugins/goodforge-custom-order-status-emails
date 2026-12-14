<?php
/**
 * WooCommerce requirement preset.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements\PluginRequirement;

/**
 * Builds the requirement "WooCommerce is active, at a minimum version" (ADR 0001, 0014).
 */
final class WooCommerceRequirement {

	/**
	 * Returns the requirement.
	 *
	 * @param string $minimum Minimum WooCommerce version, for example `10.0`.
	 * @return PluginRequirement
	 */
	public static function minimum( string $minimum ): PluginRequirement {
		return new PluginRequirement( 'WooCommerce', $minimum, 'WC_VERSION' );
	}
}
