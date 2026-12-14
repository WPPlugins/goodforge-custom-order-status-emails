<?php
/**
 * WooCommerce system status report section.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce;

use Closure;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;

/**
 * Adds a plugin section to WooCommerce > Status > System status (ADR 0009, 0014).
 *
 * The table uses the markup of WooCommerce core's own sections, so "Get system report"
 * includes it in the text export. Built-in rows show the code version, the database and
 * first-installed versions stored by the lifecycle manager, and the last migration error.
 * Plugins add their own rows through the `$rows` closure.
 */
final class SystemStatus implements Hookable {

	/**
	 * Shown for a value that isn't stored.
	 */
	private const EMPTY_VALUE = '–';

	/**
	 * Creates the section.
	 *
	 * @param PluginContext $context Plugin context.
	 * @param Closure|null  $rows    Plugin rows, label => value: `fn(): array<string, string>`.
	 *                               Scalar values are cast to strings, other values are skipped.
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly ?Closure $rows = null,
	) {
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_hooks(): void {
		add_action( 'woocommerce_system_status_report', [ $this, 'render' ] );
	}

	/**
	 * Rows of the section: built-in rows, then the plugin's rows.
	 *
	 * @return array<string, string> Label => value.
	 */
	public function rows(): array {
		$rows = [
			__( 'Version', 'goodforge-custom-order-status-emails' ) => $this->context->version,
			__( 'Database version', 'goodforge-custom-order-status-emails' ) => $this->option_value( 'db_version' ),
			__( 'First installed version', 'goodforge-custom-order-status-emails' ) => $this->option_value( 'first_version' ),
		];

		$error = get_option( $this->context->prefixed( 'migration_error' ) );
		if ( is_string( $error ) && '' !== $error ) {
			$rows[ __( 'Migration error', 'goodforge-custom-order-status-emails' ) ] = $error;
		}

		if ( null === $this->rows ) {
			return $rows;
		}

		$extra = ( $this->rows )();
		if ( ! is_array( $extra ) ) {
			return $rows;
		}

		foreach ( $extra as $label => $value ) {
			$text = $this->to_text( $value );
			if ( null !== $text ) {
				$rows[ (string) $label ] = $text;
			}
		}

		return $rows;
	}

	/**
	 * Prints the section table.
	 *
	 * @return void
	 */
	public function render(): void {
		printf(
			'<table class="wc_status_table widefat" cellspacing="0"><thead><tr><th colspan="3" data-export-label="%1$s"><h2>%2$s</h2></th></tr></thead><tbody>',
			esc_attr( $this->context->name ),
			esc_html( $this->context->name )
		);

		foreach ( $this->rows() as $label => $value ) {
			printf(
				'<tr><td data-export-label="%1$s">%2$s:</td><td class="help">&nbsp;</td><td>%3$s</td></tr>',
				esc_attr( $label ),
				esc_html( $label ),
				esc_html( $value )
			);
		}

		echo '</tbody></table>';
	}

	/**
	 * A stored option as text, or a dash when it's missing.
	 *
	 * @param string $name Unprefixed option name.
	 * @return string
	 */
	private function option_value( string $name ): string {
		$value = get_option( $this->context->prefixed( $name ) );

		return is_string( $value ) && '' !== $value ? $value : self::EMPTY_VALUE;
	}

	/**
	 * Converts a plugin row value to text.
	 *
	 * @param mixed $value Row value.
	 * @return string|null Null for values that can't be shown.
	 */
	private function to_text( mixed $value ): ?string {
		if ( is_bool( $value ) ) {
			return $value ? __( 'Yes', 'goodforge-custom-order-status-emails' ) : __( 'No', 'goodforge-custom-order-status-emails' );
		}

		if ( is_string( $value ) || is_int( $value ) || is_float( $value ) ) {
			return (string) $value;
		}

		return null;
	}
}
