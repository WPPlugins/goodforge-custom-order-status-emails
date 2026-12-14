<?php
/**
 * Plugin rows of the WooCommerce system status report.
 *
 * @package GoodForge\CustomOrderStatusEmails
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Internal\WooCommerce;

use GoodForge\CustomOrderStatusEmails\Internal\Settings\SettingsStore;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\Status;
use GoodForge\CustomOrderStatusEmails\Internal\Statuses\StatusRegistry;

/**
 * Builds the rows the foundation `SystemStatus` table shows after its built-in rows (ADR 0014).
 */
final class SystemStatusRows {

	/**
	 * Creates the row builder.
	 *
	 * @param StatusRegistry $registry Status registry.
	 * @param SettingsStore  $settings Plugin settings.
	 */
	public function __construct(
		private readonly StatusRegistry $registry,
		private readonly SettingsStore $settings,
	) {
	}

	/**
	 * Report rows, label => value.
	 *
	 * @return array<string, string|int|bool>
	 */
	public function rows(): array {
		$statuses = $this->registry->all();
		$settings = $this->settings->get();

		return [
			__( 'Custom statuses', 'goodforge-custom-order-status-emails' ) => count( $statuses ),
			__( 'Custom status slugs', 'goodforge-custom-order-status-emails' ) => implode( ', ', array_map( static fn ( Status $status ): string => $status->slug, $statuses ) ),
			__( 'Auto transition rules', 'goodforge-custom-order-status-emails' ) => count( array_filter( $statuses, static fn ( Status $status ): bool => $status->has_rule() ) ),
			__( 'Statuses being deleted', 'goodforge-custom-order-status-emails' ) => count( array_filter( $statuses, static fn ( Status $status ): bool => $status->is_deleting() ) ),
			__( 'Keep data on uninstall', 'goodforge-custom-order-status-emails' ) => ! empty( $settings['keep_data_on_uninstall'] ),
		];
	}
}
