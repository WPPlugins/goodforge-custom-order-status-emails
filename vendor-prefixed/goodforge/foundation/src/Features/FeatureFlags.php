<?php
/**
 * Feature flags.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Features;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Dark-launch flags for unfinished features (ADR 0003).
 *
 * Resolution order: the `GOODFORGE_<SHORT>_FEATURES` constant (an array, for local and CI),
 * then the `goodforge_<short>_feature_enabled` filter, then the registered default.
 * Unknown features are always off. Flags have no admin UI and are removed once a feature ships.
 */
final class FeatureFlags {

	/**
	 * Creates the registry.
	 *
	 * @param PluginContext       $context  Plugin context.
	 * @param array<string, bool> $defaults Default state by feature id.
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly array $defaults = [],
	) {
	}

	/**
	 * Whether a feature is enabled.
	 *
	 * @param string $feature Feature id.
	 * @return bool
	 */
	public function is_enabled( string $feature ): bool {
		if ( ! array_key_exists( $feature, $this->defaults ) ) {
			return false;
		}

		$overrides = $this->constant_overrides();
		if ( array_key_exists( $feature, $overrides ) ) {
			return (bool) $overrides[ $feature ];
		}

		return (bool) apply_filters( $this->context->prefixed( 'feature_enabled' ), $this->defaults[ $feature ], $feature ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed by PluginContext.
	}

	/**
	 * Returns the overrides from the plugin's features constant.
	 *
	 * @return array<mixed>
	 */
	private function constant_overrides(): array {
		$constant = 'GOODFORGE_' . strtoupper( $this->context->short_code ) . '_FEATURES';

		if ( ! defined( $constant ) ) {
			return [];
		}

		$value = constant( $constant );

		return is_array( $value ) ? $value : [];
	}
}
