<?php
/**
 * Required plugin requirement.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements;

/**
 * Requires another plugin to be active, at a minimum version read from one of its constants.
 */
final class PluginRequirement implements Requirement {

	/**
	 * Creates the requirement.
	 *
	 * @param string $plugin_name      Display name of the required plugin, for example `WooCommerce`.
	 * @param string $minimum          Minimum version, for example `10.0`.
	 * @param string $version_constant Constant that holds the plugin's version once loaded, for example `WC_VERSION`.
	 */
	public function __construct(
		private readonly string $plugin_name,
		private readonly string $minimum,
		private readonly string $version_constant,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_met(): bool {
		$current = $this->current();

		return null !== $current && version_compare( $current, $this->minimum, '>=' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function message(): string {
		$current = $this->current();

		if ( null === $current ) {
			return sprintf(
				/* translators: 1: Plugin name, 2: Required plugin version. */
				__( '%1$s %2$s or later must be installed and active.', 'goodforge-custom-order-status-emails' ),
				$this->plugin_name,
				$this->minimum
			);
		}

		return sprintf(
			/* translators: 1: Plugin name, 2: Required plugin version, 3: Installed plugin version. */
			__( '%1$s %2$s or later is required. This site runs %1$s %3$s.', 'goodforge-custom-order-status-emails' ),
			$this->plugin_name,
			$this->minimum,
			$current
		);
	}

	/**
	 * Returns the loaded version of the plugin, or null when it isn't loaded.
	 *
	 * @return string|null
	 */
	private function current(): ?string {
		if ( ! defined( $this->version_constant ) ) {
			return null;
		}

		$version = constant( $this->version_constant );

		return is_string( $version ) ? $version : null;
	}
}
