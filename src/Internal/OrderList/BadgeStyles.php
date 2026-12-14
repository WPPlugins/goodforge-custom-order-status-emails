<?php
/**
 * Status badge colors on the order screens.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\OrderList;

use GoodForge\CustomOrderStatusEmails\Internal\Statuses\Status;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusIcons;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Conditional;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce\OrderScreens;

/**
 * Colors the `mark.order-status.status-<slug>` badges WooCommerce renders in the order
 * list and the preview modal, and puts the status icon (a Dashicon) before the label.
 * WooCommerce has no markup filter for them, so this is CSS added inline to its admin
 * stylesheet.
 */
final class BadgeStyles implements Hookable, Conditional {

	/**
	 * WooCommerce's admin stylesheet handle.
	 */
	private const STYLE_HANDLE = 'woocommerce_admin_styles';

	/**
	 * Light text color, for dark badges.
	 */
	private const LIGHT_TEXT = '#ffffff';

	/**
	 * Dark text color, for light badges.
	 */
	private const DARK_TEXT = '#1e1e1e';

	/**
	 * Creates the service.
	 *
	 * @param StatusRegistry $registry Custom statuses.
	 * @param OrderScreens   $screens  Order screen ids.
	 */
	public function __construct(
		private readonly StatusRegistry $registry,
		private readonly OrderScreens $screens,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public static function is_needed(): bool {
		return is_admin();
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		// After WooCommerce registers its stylesheet (priority 10).
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ], 20 );
	}

	/**
	 * Adds the badge colors on the order list and edit screens.
	 *
	 * @return void
	 */
	public function enqueue(): void {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( null === $screen || ! $this->screens->is_order_screen( $screen->id ) ) {
			return;
		}

		$css = $this->css();
		if ( '' !== $css ) {
			wp_add_inline_style( self::STYLE_HANDLE, $css );
		}
	}

	/**
	 * Builds one rule per status, only from a valid slug and color.
	 *
	 * @return string
	 */
	public function css(): string {
		$rules = [];

		foreach ( $this->registry->all() as $status ) {
			$rule = $this->rule( $status );
			if ( null !== $rule ) {
				$rules[] = $rule;
			}
		}

		return implode( "\n", $rules );
	}

	/**
	 * Text color with the higher WCAG contrast against a background.
	 *
	 * @param string $background Background color, `#rrggbb`.
	 * @return string
	 */
	public static function text_color( string $background ): string {
		$background_luminance = self::luminance( $background );

		$light_contrast = ( self::luminance( self::LIGHT_TEXT ) + 0.05 ) / ( $background_luminance + 0.05 );
		$dark_contrast  = ( $background_luminance + 0.05 ) / ( self::luminance( self::DARK_TEXT ) + 0.05 );

		return $light_contrast >= $dark_contrast ? self::LIGHT_TEXT : self::DARK_TEXT;
	}

	/**
	 * CSS rules for one status, or null when its data isn't safe to print. The icon rule is
	 * added only for an icon from StatusIcons, so its code point is always a known constant.
	 *
	 * @param Status $status Status.
	 * @return string|null
	 */
	private function rule( Status $status ): ?string {
		$color = strtolower( $status->color );
		$class = sanitize_html_class( $status->slug );

		if ( 1 !== preg_match( '/^#[0-9a-f]{6}$/', $color ) || '' === $class || $class !== $status->slug ) {
			return null;
		}

		$rule = sprintf(
			'mark.order-status.status-%1$s{background:%2$s;color:%3$s}',
			$class,
			$color,
			self::text_color( $color )
		);

		$code_point = StatusIcons::code_point( $status->icon );
		if ( null !== $code_point ) {
			$rule .= sprintf(
				'mark.order-status.status-%1$s>span::before{content:"\\%2$s";font-family:dashicons;font-size:16px;line-height:1;vertical-align:text-bottom;margin-right:4px}',
				$class,
				$code_point
			);
		}

		return $rule;
	}

	/**
	 * WCAG 2 relative luminance of a `#rrggbb` color.
	 *
	 * @param string $hex Color.
	 * @return float
	 */
	private static function luminance( string $hex ): float {
		$channels = array_map(
			static function ( string $pair ): float {
				$value = hexdec( $pair ) / 255;

				return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
			},
			str_split( ltrim( $hex, '#' ), 2 )
		);

		return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
	}
}
