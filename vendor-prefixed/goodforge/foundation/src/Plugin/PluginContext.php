<?php
/**
 * Plugin context value object.
 *
 * @package GoodForge\Foundation
 */

declare(strict_types=1);

namespace GoodForge\CustomOrderStatusEmails\Vendor\GoodForge\Foundation\Plugin;

use InvalidArgumentException;

/**
 * Immutable description of one plugin: identity, prefixes and locations.
 *
 * This is the only place where GoodForge prefixes are derived, so every option,
 * hook, handle and REST route of a plugin is named consistently (ADR 0004).
 */
final class PluginContext {

	/**
	 * Shared REST namespace for all GoodForge plugins.
	 */
	public const REST_NAMESPACE = 'goodforge/v1';

	/**
	 * Underscore prefix for options, hooks, transients and tables, for example `goodforge_cose_`.
	 *
	 * @var non-falsy-string
	 */
	public readonly string $prefix;

	/**
	 * Hyphenated prefix for script and style handles and CSS classes, for example `goodforge-cose-`.
	 *
	 * @var non-falsy-string
	 */
	public readonly string $handle_prefix;

	/**
	 * Creates the context.
	 *
	 * @param string $file           Absolute path of the main plugin file.
	 * @param string $version        Plugin version.
	 * @param string $slug           WordPress.org slug, also the text domain.
	 * @param string $short_code     Short code used in prefixes: 2-12 lowercase letters or digits.
	 * @param string $root_namespace Root PHP namespace of the plugin, without a trailing backslash.
	 * @param string $name           Human-readable plugin name (not translated).
	 *
	 * @throws InvalidArgumentException When the short code or namespace is malformed.
	 */
	public function __construct(
		public readonly string $file,
		public readonly string $version,
		public readonly string $slug,
		public readonly string $short_code,
		public readonly string $root_namespace,
		public readonly string $name,
	) {
		if ( 1 !== preg_match( '/^[a-z][a-z0-9]{1,11}$/', $short_code ) ) {
			throw new InvalidArgumentException( 'The short code must be 2-12 lowercase letters or digits, starting with a letter.' );
		}

		if ( ! str_starts_with( $root_namespace, 'GoodForge\\' ) || str_ends_with( $root_namespace, '\\' ) ) {
			throw new InvalidArgumentException( 'The root namespace must start with "GoodForge\\" and have no trailing backslash.' );
		}

		$this->prefix        = 'goodforge_' . $short_code . '_';
		$this->handle_prefix = 'goodforge-' . $short_code . '-';
	}

	/**
	 * Returns a prefixed name for an option, hook, transient or table suffix.
	 *
	 * @param string $name Unprefixed name, for example `settings`.
	 * @return non-falsy-string For example `goodforge_cose_settings`.
	 */
	public function prefixed( string $name ): string {
		return $this->prefix . $name;
	}

	/**
	 * Returns a prefixed script or style handle, or a CSS class.
	 *
	 * @param string $name Unprefixed name, for example `admin`.
	 * @return non-falsy-string For example `goodforge-cose-admin`.
	 */
	public function handle( string $name ): string {
		return $this->handle_prefix . $name;
	}

	/**
	 * Returns the Action Scheduler group of the plugin.
	 *
	 * @return non-falsy-string For example `goodforge-cose`.
	 */
	public function job_group(): string {
		return 'goodforge-' . $this->short_code;
	}

	/**
	 * Returns the plugin's REST route base for a resource.
	 *
	 * @param string $resource_name Resource name, for example `settings`.
	 * @return non-falsy-string For example `cose/settings`.
	 */
	public function rest_base( string $resource_name ): string {
		return $this->short_code . '/' . $resource_name;
	}

	/**
	 * Returns an absolute path inside the plugin directory.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string
	 */
	public function path( string $relative = '' ): string {
		return dirname( $this->file ) . '/' . ltrim( $relative, '/' );
	}

	/**
	 * Returns a URL inside the plugin directory.
	 *
	 * @param string $relative Path relative to the plugin root.
	 * @return string
	 */
	public function url( string $relative = '' ): string {
		return plugin_dir_url( $this->file ) . ltrim( $relative, '/' );
	}

	/**
	 * Returns the plugin basename, for example `custom-order-status-emails/custom-order-status-emails.php`.
	 *
	 * @return string
	 */
	public function basename(): string {
		return plugin_basename( $this->file );
	}
}
