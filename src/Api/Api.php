<?php
/**
 * Public PHP API.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Api;

/**
 * Public API of the free plugin, passed to the `goodforge_cose_loaded` action (ADR 0012).
 *
 * The Pro add-on and third parties depend on this class and on Hooks. Nothing else in
 * the plugin is public. Methods are only added in minor API versions and removed in major ones.
 */
final class Api {

	/**
	 * Version of this API (SemVer), independent of the plugin version.
	 * 1.0.0 shipped with the free plugin's 1.0 release; from here, SemVer rules apply.
	 * 1.1.0: the `goodforge_cose_admin_enqueue` action and the `goodforge_cose_admin_tabs` JavaScript filter.
	 */
	public const VERSION = '1.1.0';

	/**
	 * Creates the API.
	 *
	 * @param string $plugin_version Version of the free plugin.
	 */
	public function __construct( private readonly string $plugin_version ) {
	}

	/**
	 * Returns the free plugin's version.
	 *
	 * @return string
	 */
	public function plugin_version(): string {
		return $this->plugin_version;
	}
}
