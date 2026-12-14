<?php
/**
 * PHP error log sink.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support;

/**
 * Default sink: writes to the PHP error log, only when WP_DEBUG_LOG is on.
 */
final class ErrorLogSink implements LogSink {

	/**
	 * {@inheritDoc}
	 *
	 * @param string               $source  Log source.
	 * @param string               $level   Level.
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Extra context (not written to the error log).
	 * @return void
	 */
	public function write( string $source, string $level, string $message, array $context ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed -- Context is only used by richer sinks.
		if ( defined( 'WP_DEBUG_LOG' ) && constant( 'WP_DEBUG_LOG' ) ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- Debug-only fallback sink.
			error_log( '[' . $source . '] ' . strtoupper( $level ) . ': ' . $message );
		}
	}
}
