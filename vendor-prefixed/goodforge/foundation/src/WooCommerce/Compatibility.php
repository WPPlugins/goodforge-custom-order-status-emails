<?php
/**
 * WooCommerce feature compatibility declarations.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce;

use Automattic\WooCommerce\Utilities\FeaturesUtil;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Declares HPOS and block-checkout compatibility (ADR 0014).
 */
final class Compatibility implements Hookable {

	/**
	 * WooCommerce features every GoodForge Woo plugin supports.
	 */
	public const FEATURES = [ 'custom_order_tables', 'cart_checkout_blocks' ];

	/**
	 * Creates the service.
	 *
	 * @param PluginContext $context Plugin context.
	 */
	public function __construct( private readonly PluginContext $context ) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'before_woocommerce_init', [ $this, 'declare_compatibility' ] );
	}

	/**
	 * Declares compatibility with each supported feature.
	 *
	 * @return void
	 */
	public function declare_compatibility(): void {
		if ( ! class_exists( FeaturesUtil::class ) ) {
			return;
		}

		foreach ( self::FEATURES as $feature ) {
			FeaturesUtil::declare_compatibility( $feature, $this->context->file, true );
		}
	}
}
