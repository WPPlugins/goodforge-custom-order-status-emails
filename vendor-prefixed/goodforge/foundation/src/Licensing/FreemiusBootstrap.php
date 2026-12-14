<?php
/**
 * Freemius SDK bootstrap guard.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Licensing;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin\PluginContext;
use InvalidArgumentException;

/**
 * Initializes a Freemius product once per request and answers "is this site paying?" (ADR 0013).
 *
 * Contains no SDK code and doesn't require the SDK package. Only the Pro add-on, which
 * requires `freemius/wordpress-sdk`, constructs it. `fs_dynamic_init()` runs once per plugin
 * slug, even when the class is constructed more than once. After the first initialization,
 * the action `goodforge_<short>_freemius_loaded` fires with the Freemius instance.
 */
final class FreemiusBootstrap {

	/**
	 * Freemius instances by plugin slug.
	 *
	 * @var array<string, object>
	 */
	private static array $instances = [];

	/**
	 * Creates the bootstrap.
	 *
	 * @param PluginContext        $context        Plugin context.
	 * @param array<string, mixed> $config         Product config passed verbatim to `fs_dynamic_init()`. Needs `id` and `slug`.
	 * @param string               $sdk_start_file Absolute path of the SDK's `start.php`, loaded when the SDK isn't yet.
	 *
	 * @throws InvalidArgumentException When `id` or `slug` is missing from the config.
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly array $config,
		private readonly string $sdk_start_file = '',
	) {
		foreach ( [ 'id', 'slug' ] as $key ) {
			if ( ! isset( $config[ $key ] ) || '' === $config[ $key ] ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Developer error message, never rendered as HTML.
				throw new InvalidArgumentException( sprintf( 'The Freemius config needs "%s".', $key ) );
			}
		}
	}

	/**
	 * The Freemius instance, initialized on first call.
	 *
	 * @return object|null Null when the SDK can't be loaded.
	 */
	public function instance(): ?object {
		$key = $this->context->slug;

		if ( isset( self::$instances[ $key ] ) ) {
			return self::$instances[ $key ];
		}

		if ( ! function_exists( 'fs_dynamic_init' ) && '' !== $this->sdk_start_file && is_readable( $this->sdk_start_file ) && is_file( $this->sdk_start_file ) ) {
			require_once $this->sdk_start_file;
		}

		if ( ! function_exists( 'fs_dynamic_init' ) ) {
			return null;
		}

		$instance = fs_dynamic_init( $this->config );
		if ( ! is_object( $instance ) ) {
			return null;
		}

		self::$instances[ $key ] = $instance;

		do_action( $this->context->prefixed( 'freemius_loaded' ), $instance ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.DynamicHooknameFound -- Prefixed by PluginContext.

		return $instance;
	}

	/**
	 * Whether the site may use premium code: an active license or trial.
	 *
	 * @return bool
	 */
	public function is_paying(): bool {
		$instance = $this->instance();
		if ( null === $instance ) {
			return false;
		}

		$check = [ $instance, 'can_use_premium_code' ];

		return is_callable( $check ) && true === call_user_func( $check );
	}

	/**
	 * Forgets the cached instances.
	 *
	 * @internal For tests only.
	 *
	 * @return void
	 */
	public static function reset(): void {
		self::$instances = [];
	}
}
