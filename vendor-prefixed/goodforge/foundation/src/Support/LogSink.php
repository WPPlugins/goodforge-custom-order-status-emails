<?php
/**
 * Log sink contract.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support;

/**
 * Where Logger writes to. Keeps the logger free of WooCommerce (ADR 0014): WooCommerce plugins
 * bind this interface to WooCommerce\WooCommerceLogSink, everything else gets ErrorLogSink.
 */
interface LogSink {

	/**
	 * Writes one log entry.
	 *
	 * @param string               $source  Log source, for example `goodforge-cose`.
	 * @param string               $level   PSR-3 level, already validated by Logger.
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Extra context.
	 * @return void
	 */
	public function write( string $source, string $level, string $message, array $context ): void;
}
