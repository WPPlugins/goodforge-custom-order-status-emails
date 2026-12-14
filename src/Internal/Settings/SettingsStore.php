<?php
/**
 * Plugin settings store.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\Settings;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Settings\OptionStore;

/**
 * General settings, stored in `goodforge_cose_settings` (ADR 0007). Admin-only, so not autoloaded.
 */
final class SettingsStore extends OptionStore {

	/**
	 * {@inheritDoc}
	 */
	protected function key(): string {
		return 'settings';
	}

	/**
	 * {@inheritDoc}
	 */
	public function schema(): array {
		return [
			'type'       => 'object',
			'properties' => [
				'keep_data_on_uninstall' => [
					'description' => __( 'Keep the plugin\'s data when the plugin is deleted.', 'goodforge-custom-order-status-emails' ),
					'type'        => 'boolean',
					'default'     => false,
				],
			],
		];
	}
}
