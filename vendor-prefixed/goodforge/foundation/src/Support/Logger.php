<?php
/**
 * Plugin logger.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Support;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use InvalidArgumentException;

/**
 * Validates levels and passes entries, with the source `goodforge-<short>`, to a LogSink (ADR 0014).
 *
 * WooCommerce plugins bind LogSink to WooCommerce\WooCommerceLogSink (WooCommerce > Status > Logs).
 * Without a binding, ErrorLogSink writes to `error_log()`, and only when `WP_DEBUG_LOG` is on.
 */
final class Logger {

	/**
	 * Accepted levels: the PSR-3 / RFC 5424 set.
	 *
	 * @var list<string>
	 */
	private const LEVELS = [ 'debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency' ];

	/**
	 * Where entries are written.
	 *
	 * @var LogSink
	 */
	private LogSink $sink;

	/**
	 * Creates the logger.
	 *
	 * @param PluginContext $context Plugin context.
	 * @param LogSink|null  $sink    Sink. WooCommerce plugins bind LogSink to WooCommerceLogSink; defaults to ErrorLogSink.
	 */
	public function __construct( private readonly PluginContext $context, ?LogSink $sink = null ) {
		$this->sink = $sink ?? new ErrorLogSink();
	}

	/**
	 * Logs a debug message.
	 *
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Extra context for the sink.
	 * @return void
	 */
	public function debug( string $message, array $context = [] ): void {
		$this->log( 'debug', $message, $context );
	}

	/**
	 * Logs an informational message.
	 *
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Extra context for the sink.
	 * @return void
	 */
	public function info( string $message, array $context = [] ): void {
		$this->log( 'info', $message, $context );
	}

	/**
	 * Logs a warning.
	 *
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Extra context for the sink.
	 * @return void
	 */
	public function warning( string $message, array $context = [] ): void {
		$this->log( 'warning', $message, $context );
	}

	/**
	 * Logs an error.
	 *
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Extra context for the sink.
	 * @return void
	 */
	public function error( string $message, array $context = [] ): void {
		$this->log( 'error', $message, $context );
	}

	/**
	 * Logs a message at any level.
	 *
	 * @param string               $level   One of debug, info, notice, warning, error, critical, alert, emergency.
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Extra context for the sink. The `source` key is always ours.
	 * @return void
	 *
	 * @throws InvalidArgumentException When the level is unknown.
	 */
	public function log( string $level, string $message, array $context = [] ): void {
		if ( ! in_array( $level, self::LEVELS, true ) ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer error message, never rendered as HTML.
			throw new InvalidArgumentException( sprintf( 'Unknown log level "%s".', $level ) );
		}

		$this->sink->write( 'goodforge-' . $this->context->short_code, $level, $message, $context );
	}
}
