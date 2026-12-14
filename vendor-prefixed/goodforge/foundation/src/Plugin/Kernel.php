<?php
/**
 * Plugin kernel.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin;

use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Conditional;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Container;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ContainerException;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\Hookable;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Container\ServiceProvider;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements\Requirement;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements\RequirementsChecker;
use GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Requirements\RequirementsNotice;

/**
 * Boots one plugin: requirement checks, container, providers, hooks (ADR 0001, 0002).
 *
 * Composition instead of a base class: the plugin hands over its context,
 * its providers and its requirements, and the kernel does the rest.
 */
final class Kernel {

	/**
	 * Priority on `plugins_loaded`. Late enough for WooCommerce to have defined `WC_VERSION`.
	 */
	public const BOOT_PRIORITY = 20;

	/**
	 * The plugin's container.
	 *
	 * @var Container
	 */
	private Container $container;

	/**
	 * Whether `boot()` ran and every requirement was met.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Callbacks to run once the plugin has booted.
	 *
	 * @var list<callable(Container): void>
	 */
	private array $on_booted = [];

	/**
	 * Creates the kernel.
	 *
	 * @param PluginContext                       $context      Plugin context.
	 * @param list<class-string<ServiceProvider>> $providers    Providers, in boot order.
	 * @param list<Requirement>                   $requirements Runtime requirements (PHP is checked by the main plugin file).
	 */
	public function __construct(
		private readonly PluginContext $context,
		private readonly array $providers,
		private readonly array $requirements = [],
	) {
		$this->container = new Container( [ $context->root_namespace ] );
		$this->container->set( PluginContext::class, $context );
	}

	/**
	 * Schedules the boot on `plugins_loaded`.
	 *
	 * @return void
	 */
	public function run(): void {
		add_action( 'plugins_loaded', [ $this, 'boot' ], self::BOOT_PRIORITY );
	}

	/**
	 * Registers a callback that runs right after a successful boot.
	 *
	 * @param callable(Container): void $callback Callback receiving the container.
	 * @return void
	 */
	public function on_booted( callable $callback ): void {
		$this->on_booted[] = $callback;
	}

	/**
	 * Checks requirements, then registers providers and hooks their services.
	 *
	 * @return void
	 *
	 * @throws ContainerException When a listed hookable doesn't implement Hookable.
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}

		$failures = ( new RequirementsChecker( $this->requirements ) )->failures();
		if ( [] !== $failures ) {
			( new RequirementsNotice( $this->context, $failures ) )->register_hooks();
			return;
		}

		$providers = [];
		foreach ( $this->providers as $provider_class ) {
			if ( ! self::is_needed( $provider_class ) ) {
				continue;
			}

			$provider = new $provider_class();
			$provider->register( $this->container );
			$providers[] = $provider;
		}

		foreach ( $providers as $provider ) {
			foreach ( $provider->hookables() as $hookable_class ) {
				if ( ! self::is_needed( $hookable_class ) ) {
					continue;
				}

				$service = $this->container->get( $hookable_class );
				if ( ! $service instanceof Hookable ) {
					// phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Class name only, never rendered as HTML.
					throw new ContainerException( sprintf( '"%s" is listed as a hookable but does not implement Hookable.', $hookable_class ) );
				}

				$service->register_hooks();
			}
		}

		$this->booted = true;

		foreach ( $this->on_booted as $callback ) {
			$callback( $this->container );
		}
	}

	/**
	 * Whether the plugin booted with all requirements met.
	 *
	 * @return bool
	 */
	public function is_booted(): bool {
		return $this->booted;
	}

	/**
	 * Whether a provider or service class is needed in this request.
	 *
	 * @param string $class_name Class name.
	 * @return bool
	 */
	private static function is_needed( string $class_name ): bool {
		if ( ! is_a( $class_name, Conditional::class, true ) ) {
			return true;
		}

		return $class_name::is_needed();
	}
}
