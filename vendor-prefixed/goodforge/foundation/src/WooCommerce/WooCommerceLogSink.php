<?php
/**
 * WooCommerce log sink.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\WooCommerce;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\ErrorLogSink;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support\LogSink;

/**
 * Writes to the WooCommerce logger (WooCommerce > Status > Logs), with the plugin's source (ADR 0014).
 * Falls back to ErrorLogSink if WooCommerce isn't loaded.
 */
final class WooCommerceLogSink implements LogSink {

	/**
	 * {@inheritDoc}
	 *
	 * @param string               $source  Log source.
	 * @param string               $level   Level.
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Extra context. The `source` key is always ours.
	 * @return void
	 */
	public function write( string $source, string $level, string $message, array $context ): void {
		if ( ! function_exists( 'wc_get_logger' ) ) {
			( new ErrorLogSink() )->write( $source, $level, $message, $context );
			return;
		}

		wc_get_logger()->log( $level, $message, [ 'source' => $source ] + $context );
	}
}
