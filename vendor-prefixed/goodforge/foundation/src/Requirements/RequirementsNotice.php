<?php
/**
 * Requirements admin notice.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Explains why the plugin isn't running. The plugin stays active but inert (ADR 0001).
 */
final class RequirementsNotice implements Hookable {

	/**
	 * Creates the notice.
	 *
	 * @param PluginContext     $context  Plugin context.
	 * @param list<Requirement> $failures Unmet requirements.
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly array $failures,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'admin_notices', [ $this, 'render' ] );
	}

	/**
	 * Prints the notice for users who can manage plugins.
	 *
	 * @return void
	 */
	public function render(): void {
		if ( [] === $this->failures || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$items = '';
		foreach ( $this->failures as $failure ) {
			$items .= '<li>' . esc_html( $failure->message() ) . '</li>';
		}

		printf(
			'<div class="notice notice-error"><p><strong>%1$s</strong></p><ul class="ul-disc">%2$s</ul></div>',
			esc_html(
				sprintf(
					/* translators: %s: Plugin name. */
					__( '%s is not running because this site does not meet its requirements:', 'goodforge-custom-order-status-emails' ),
					$this->context->name
				)
			),
			$items // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each item is escaped above.
		);
	}
}
